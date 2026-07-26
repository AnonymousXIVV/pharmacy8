<?php
declare(strict_types=1);

/**
 * GET /api/admin/pharmacy/orders
 *
 * Returns all pharmacy orders with client info and line items.
 * Query params: page (default 1), limit (default 50), search, status
 *
 * 200: { orders: [...], total: int }
 */

use CIQ\Db;
use CIQ\Middleware\AuthGuard;

AuthGuard::requireAdmin();

$pdo = Db::pdo();

$page   = max(1, (int)($_GET['page']   ?? 1));
$limit  = min(200, max(1, (int)($_GET['limit'] ?? 50)));
$offset = ($page - 1) * $limit;
$search = trim((string)($_GET['search'] ?? ''));
$status = trim((string)($_GET['status'] ?? ''));

$where  = [];
$params = [];

if ($search !== '') {
    $where[]           = "(u.name LIKE :search COLLATE NOCASE OR u.email LIKE :search COLLATE NOCASE OR CAST(o.id AS TEXT) LIKE :search)";
    $params[':search'] = '%' . $search . '%';
}
if ($status !== '') {
    $where[]           = 'o.status = :status';
    $params[':status'] = $status;
}

$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// Total count
$countStmt = $pdo->prepare(
    "SELECT COUNT(*) FROM rx_orders o
       JOIN rx_users u ON u.id = o.user_id
     $whereSql"
);
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();

// Orders
$stmt = $pdo->prepare(
    "SELECT o.id          AS order_id,
            o.status,
            o.total_pence,
            o.created_at,
            u.id          AS client_id,
            u.name        AS client_name,
            u.email       AS client_email
       FROM rx_orders o
       JOIN rx_users u ON u.id = o.user_id
     $whereSql
      ORDER BY o.created_at DESC
      LIMIT :limit OFFSET :offset"
);
$params[':limit']  = $limit;
$params[':offset'] = $offset;
$stmt->execute($params);
$orderRows = $stmt->fetchAll();

if (empty($orderRows)) {
    ciq_json(['orders' => [], 'total' => $total]);
    return;
}

// Fetch line items for all returned orders in one query
$orderIds    = array_column($orderRows, 'order_id');
$placeholders = implode(',', array_fill(0, count($orderIds), '?'));
$itemStmt = $pdo->prepare(
    "SELECT oi.order_id, oi.product_id, oi.name, oi.price_pence, oi.qty
       FROM rx_order_items oi
      WHERE oi.order_id IN ($placeholders)
      ORDER BY oi.id ASC"
);
$itemStmt->execute($orderIds);
$itemRows = $itemStmt->fetchAll();

// Group items by order_id
$itemsByOrder = [];
foreach ($itemRows as $item) {
    $itemsByOrder[$item['order_id']][] = [
        'product_id'  => (int)$item['product_id'],
        'name'        => $item['name'],
        'price_pence' => (int)$item['price_pence'],
        'qty'         => (int)$item['qty'],
    ];
}

$orders = array_map(static function (array $row) use ($itemsByOrder): array {
    return [
        'order_id'     => (int)$row['order_id'],
        'client_id'    => (int)$row['client_id'],
        'client_name'  => $row['client_name'],
        'client_email' => $row['client_email'],
        'status'       => $row['status'],
        'total_pence'  => (int)$row['total_pence'],
        'created_at'   => $row['created_at'],
        'products'     => $itemsByOrder[$row['order_id']] ?? [],
    ];
}, $orderRows);

ciq_json(['orders' => $orders, 'total' => $total]);
