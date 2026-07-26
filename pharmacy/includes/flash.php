<?php
declare(strict_types=1);

function rx_flash_set(string $type, string $message): void {
    $_SESSION['rx_flash'] = ['type' => $type, 'message' => $message];
}

function rx_flash_get(): ?array {
    $flash = $_SESSION['rx_flash'] ?? null;
    unset($_SESSION['rx_flash']);
    return $flash;
}

function rx_flash_html(): string {
    $flash = rx_flash_get();
    if (!$flash) return '';
    $type = $flash['type'];
    $msg  = htmlspecialchars($flash['message']);
    [$bg, $border, $color, $icon] = match($type) {
        'success' => ['rgba(52,211,153,0.08)', '#34D399', '#34D399', '✓'],
        'error'   => ['rgba(248,113,113,0.08)', '#F87171', '#F87171', '✕'],
        'info'    => ['rgba(77,130,240,0.08)',  '#4D82F0', '#4D82F0', 'ℹ'],
        default   => ['rgba(255,255,255,0.05)', '#1E2538', '#6B7A99', '·'],
    };
    return "<div style=\"background:$bg;border:1px solid $border;color:$color;border-radius:12px;padding:12px 16px;margin-bottom:16px;font-size:14px;display:flex;align-items:center;gap:10px;\">
                <span style=\"font-size:16px;font-weight:700;\">$icon</span>
                <span style=\"color:#DDE4F0;\">$msg</span>
            </div>";
}
