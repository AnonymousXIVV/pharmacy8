<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/cart.php';
require_once __DIR__ . '/includes/flash.php';

$user = rx_require_auth('/login');

// URL: /payment/{orderId}
$parts   = explode('/', trim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/'));
$orderId = (int)end($parts);

$order = rx_one('SELECT * FROM rx_orders WHERE id = ? AND user_id = ?', [$orderId, $user['id']]);
if (!$order) { header('Location: /account'); exit; }

// If already paid, redirect to order page
if ($order['paid_at'] || in_array($order['status'], ['confirmed','processing','dispatched','delivered'], true)) {
    rx_flash_set('info', 'This order has already been processed.');
    header('Location: /account/orders/' . $orderId);
    exit;
}

// Handle "I've paid" confirmation
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $asset   = trim($_POST['asset']   ?? '');
    $network = trim($_POST['network'] ?? '');
    $address = trim($_POST['address'] ?? '');

    if ($asset && $address) {
        rx_exec(
            "UPDATE rx_orders SET payment_method='crypto', payment_asset=?, payment_network=?, payment_address=?, paid_at=datetime('now'), updated_at=datetime('now') WHERE id=?",
            [$asset, $network ?: null, $address, $orderId]
        );
        rx_flash_set('success', 'Payment submitted! Your order #' . $orderId . ' is awaiting confirmation.');
        header('Location: /account/orders/' . $orderId);
        exit;
    }
}

$cryptoOptions = rx_crypto_options();
$orderItems    = rx_query('SELECT * FROM rx_order_items WHERE order_id = ?', [$orderId]);

// Crypto icons/labels
$cryptoMeta = [
    'BTC'  => ['Bitcoin',  '₿', '#F7931A'],
    'ETH'  => ['Ethereum', 'Ξ', '#627EEA'],
    'USDT' => ['Tether',   '₮', '#26A17B'],
    'USDC' => ['USD Coin', '$', '#2775CA'],
    'BNB'  => ['BNB',      'B', '#F0B90B'],
    'XRP'  => ['XRP',      '✕', '#346AA9'],
    'SOL'  => ['Solana',   'S', '#9945FF'],
    'LTC'  => ['Litecoin', 'Ł', '#BFBBBB'],
];

$pageTitle = 'Complete Payment — Order #' . $orderId;
require __DIR__ . '/includes/header.php';
?>

<div class="w-full max-w-[1500px] mx-auto px-4 sm:px-6 lg:px-10 py-8">
  <!-- Step indicator -->
  <div class="flex items-center gap-3 mb-8">
    <div class="flex items-center gap-2 text-sm" style="color:#34D399;">
      <span class="w-6 h-6 rounded-full flex items-center justify-center text-xs font-bold" style="background:#34D399;color:#0A0C10;">✓</span>
      <span class="font-medium">Delivery</span>
    </div>
    <div class="h-px flex-1" style="background:#1E2538;"></div>
    <div class="flex items-center gap-2 text-sm" style="color:#4D82F0;">
      <span class="w-6 h-6 rounded-full flex items-center justify-center text-xs font-bold" style="background:#4D82F0;color:#fff;">2</span>
      <span class="font-semibold">Payment</span>
    </div>
    <div class="h-px flex-1" style="background:#1E2538;"></div>
    <div class="flex items-center gap-2 text-sm" style="color:#3D4A65;">
      <span class="w-6 h-6 rounded-full flex items-center justify-center text-xs font-bold" style="background:#1E2538;color:#3D4A65;">3</span>
      <span>Confirmation</span>
    </div>
  </div>

  <div class="flex flex-col lg:flex-row gap-6">

    <!-- Payment panel -->
    <div class="flex-1">
      <?php if (empty($cryptoOptions)): ?>
        <div class="rx-card p-10 text-center">
          <p class="text-4xl mb-4">⏳</p>
          <h2 class="text-lg font-bold mb-2" style="color:#DDE4F0;">Payment methods loading</h2>
          <p class="text-sm mb-4" style="color:#6B7A99;">Our team is setting up payment addresses. Your order has been placed and we'll contact you shortly.</p>
          <a href="/account/orders/<?= $orderId ?>" class="rx-btn rx-btn-primary inline-flex">View My Order</a>
        </div>
      <?php else: ?>
        <div class="rx-card p-6 mb-5">
          <h2 class="font-bold mb-1" style="color:#DDE4F0;">Pay with Cryptocurrency</h2>
          <p class="text-sm mb-5" style="color:#6B7A99;">Select your preferred cryptocurrency, then send the exact amount to the address shown.</p>

          <!-- Crypto selector -->
          <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 mb-6" id="cryptoGrid">
            <?php foreach ($cryptoOptions as $i => $opt):
              $meta   = $cryptoMeta[$opt['asset']] ?? [$opt['name'], '●', '#4D82F0'];
              $netLabel = $opt['network'] ? ' (' . $opt['network'] . ')' : '';
            ?>
              <button type="button" onclick="selectCrypto(<?= $i ?>)"
                id="btn-<?= $i ?>"
                class="crypto-btn flex flex-col items-start p-4 rounded-xl transition-all text-left"
                style="background:#181D2E;border:1px solid #1E2538;"
                data-index="<?= $i ?>"
                data-asset="<?= htmlspecialchars($opt['asset']) ?>"
                data-name="<?= htmlspecialchars($meta[0]) ?>"
                data-network="<?= htmlspecialchars($opt['network'] ?? '') ?>"
                data-address="<?= htmlspecialchars($opt['address']) ?>"
                data-color="<?= htmlspecialchars($meta[2]) ?>">
                <span class="text-xl font-bold mb-1" style="color:<?= $meta[2] ?>;"><?= $meta[1] ?></span>
                <span class="text-sm font-semibold" style="color:#DDE4F0;"><?= htmlspecialchars($opt['asset']) ?></span>
                <span class="text-xs" style="color:#3D4A65;"><?= htmlspecialchars($meta[0] . $netLabel) ?></span>
              </button>
            <?php endforeach; ?>
          </div>

          <!-- Address display (shown after selecting) -->
          <div id="addressPanel" class="hidden">
            <div class="rounded-xl p-5 mb-4" style="background:#0D0F15;border:1px solid #1E2538;">
              <div class="flex flex-col md:flex-row gap-6 items-center">
                <!-- QR Code -->
                <div class="shrink-0">
                  <div class="w-44 h-44 rounded-xl overflow-hidden p-2" style="background:#fff;">
                    <img id="qrImg" src="" alt="QR Code" class="w-full h-full object-contain"/>
                  </div>
                </div>
                <!-- Address info -->
                <div class="flex-1 min-w-0">
                  <p class="text-xs font-semibold uppercase tracking-widest mb-1" style="color:#3D4A65;">Send exactly</p>
                  <p class="text-2xl font-extrabold mb-1" style="color:#DDE4F0;" id="sendAmount"><?= rx_price($order['total_pence']) ?></p>
                  <p class="text-sm mb-4" id="assetLabel" style="color:#6B7A99;">worth of <span id="assetName">—</span></p>

                  <p class="text-xs font-semibold uppercase tracking-widest mb-2" style="color:#3D4A65;">To this address</p>
                  <div class="flex items-center gap-2">
                    <code id="addressText" class="text-sm break-all flex-1 font-mono" style="color:#DDE4F0;">—</code>
                    <button onclick="copyAddress()" class="shrink-0 px-3 py-2 rounded-lg text-xs font-semibold transition-all"
                      style="background:#1E2538;color:#4D82F0;" id="copyBtn"
                      onmouseover="this.style.background='rgba(77,130,240,0.15)'" onmouseout="this.style.background='#1E2538'">Copy</button>
                  </div>
                  <p id="networkLabel" class="text-xs mt-3 px-3 py-2 rounded-lg" style="background:rgba(245,158,11,0.08);border:1px solid rgba(245,158,11,0.2);color:#F59E0B;display:none;"></p>
                </div>
              </div>
            </div>

            <div class="rounded-xl p-4 mb-5" style="background:rgba(77,130,240,0.07);border:1px solid rgba(77,130,240,0.15);">
              <p class="text-sm" style="color:#6B7A99;">
                ⚠️ Send <strong style="color:#DDE4F0;">only the selected cryptocurrency</strong> to this address. Sending a different coin may result in permanent loss. Once sent, click the button below.
              </p>
            </div>

            <!-- Confirm form -->
            <form method="post">
              <input type="hidden" name="asset"    id="fAsset"   value=""/>
              <input type="hidden" name="network"  id="fNetwork" value=""/>
              <input type="hidden" name="address"  id="fAddress" value=""/>
              <button type="submit" class="rx-btn rx-btn-green w-full justify-center text-base py-3.5">
                ✓ I've sent the payment
              </button>
            </form>
          </div>

          <div id="selectPrompt" class="text-center py-6" style="color:#3D4A65;">
            <p class="text-sm">↑ Select a cryptocurrency above to see the payment address</p>
          </div>
        </div>
      <?php endif; ?>
    </div>

    <!-- Order summary sidebar -->
    <div class="lg:w-80 shrink-0">
      <div class="rx-card p-5 sticky top-28">
        <p class="text-xs font-semibold uppercase tracking-widest mb-4" style="color:#3D4A65;">Order #<?= $orderId ?></p>
        <div class="space-y-3 mb-4">
          <?php foreach ($orderItems as $item): ?>
            <div class="flex justify-between gap-2 text-sm">
              <span class="truncate" style="color:#6B7A99;"><?= htmlspecialchars($item['name']) ?> ×<?= $item['qty'] ?></span>
              <span class="shrink-0 font-medium" style="color:#DDE4F0;"><?= rx_price($item['price_pence'] * $item['qty']) ?></span>
            </div>
          <?php endforeach; ?>
        </div>
        <div class="pt-3 space-y-2 text-sm" style="border-top:1px solid #1E2538;">
          <?php
          $itemsTotal = array_sum(array_map(fn($i) => $i['price_pence'] * $i['qty'], $orderItems));
          $shippingCost = $order['total_pence'] - $itemsTotal;
          ?>
          <div class="flex justify-between" style="color:#6B7A99;"><span>Items</span><span><?= rx_price($itemsTotal) ?></span></div>
          <div class="flex justify-between" style="color:#6B7A99;"><span>Delivery</span><span><?= $shippingCost <= 0 ? '<span style="color:#34D399;">Free</span>' : rx_price($shippingCost) ?></span></div>
          <div class="flex justify-between font-bold text-base pt-2" style="color:#DDE4F0;border-top:1px solid #1E2538;">
            <span>Total Due</span><span><?= rx_price($order['total_pence']) ?></span>
          </div>
        </div>

        <div class="mt-4 pt-4 text-xs" style="border-top:1px solid #1E2538;color:#3D4A65;">
          <p style="color:#DDE4F0;font-weight:600;"><?= htmlspecialchars($user['name']) ?></p>
          <p><?= htmlspecialchars($order['address_line1']) ?></p>
          <?php if ($order['address_line2']): ?><p><?= htmlspecialchars($order['address_line2']) ?></p><?php endif; ?>
          <p><?= htmlspecialchars($order['city']) ?>, <?= htmlspecialchars($order['postcode']) ?></p>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
const options = <?= json_encode($cryptoOptions, JSON_UNESCAPED_SLASHES) ?>;

function selectCrypto(idx) {
  // Reset all buttons
  document.querySelectorAll('.crypto-btn').forEach(b => {
    b.style.background = '#181D2E';
    b.style.borderColor = '#1E2538';
    b.style.boxShadow = 'none';
  });

  const btn = document.getElementById('btn-' + idx);
  const opt = options[idx];
  const color = btn.dataset.color;

  // Highlight selected
  btn.style.background = 'rgba(' + hexToRgb(color) + ',0.1)';
  btn.style.borderColor = color;
  btn.style.boxShadow = '0 0 0 1px ' + color + '40';

  // Update form fields
  document.getElementById('fAsset').value   = opt.asset;
  document.getElementById('fNetwork').value = opt.network || '';
  document.getElementById('fAddress').value = opt.address;

  // Update display
  document.getElementById('addressText').textContent = opt.address;
  document.getElementById('assetName').textContent   = btn.dataset.name;

  // Network warning
  const netEl = document.getElementById('networkLabel');
  if (opt.network) {
    netEl.textContent = '⚠ Send via ' + opt.network + ' network only';
    netEl.style.display = 'block';
  } else {
    netEl.style.display = 'none';
  }

  // QR code via qrserver.com
  document.getElementById('qrImg').src = 'https://api.qrserver.com/v1/create-qr-code/?size=160x160&format=png&margin=0&data=' + encodeURIComponent(opt.address);

  document.getElementById('addressPanel').classList.remove('hidden');
  document.getElementById('selectPrompt').style.display = 'none';
}

function copyAddress() {
  const addr = document.getElementById('addressText').textContent;
  navigator.clipboard.writeText(addr).then(() => {
    const btn = document.getElementById('copyBtn');
    btn.textContent = 'Copied!';
    btn.style.color = '#34D399';
    setTimeout(() => { btn.textContent = 'Copy'; btn.style.color = '#4D82F0'; }, 2000);
  });
}

function hexToRgb(hex) {
  const r = parseInt(hex.slice(1,3),16);
  const g = parseInt(hex.slice(3,5),16);
  const b = parseInt(hex.slice(5,7),16);
  return r + ',' + g + ',' + b;
}

// Auto-select first if only one option
<?php if (count($cryptoOptions) === 1): ?>
selectCrypto(0);
<?php endif; ?>
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
