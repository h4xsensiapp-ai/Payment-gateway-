<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';
$u = require_login();
$uid = (int)$u['id'];
$premium = is_premium($u);
expire_orders();
$hasApp = (int)q('SELECT COUNT(*) FROM apps WHERE user_id=? AND active=1', [$uid])->fetchColumn() > 0;
if (is_post() && $premium) {
    csrf_check();
    $a = $_POST['action'] ?? '';
    if ($a === 'create') {
        $amt = round((float)($_POST['amount'] ?? 0), 2);
        $red = trim((string)($_POST['redirect_url'] ?? ''));
        if (!$hasApp) flash('Connect an app first.', 'err');
        elseif ($amt < 1 || $amt > 100000) flash('Amount must be between ₹1 and ₹1,00,000.', 'err');
        elseif ($red !== '' && !preg_match('#^https?://#i', $red)) flash('Redirect URL must start with http:// or https://', 'err');
        else {
            $o = create_order($u, $amt, trim((string)($_POST['note'] ?? '')), $red, (int)($_POST['expiry'] ?? 5));
            $_SESSION['new_order'] = $o['order_id'];
            flash('Payment link created.');
        }
    } else {
        $o = q('SELECT * FROM orders WHERE order_id=? AND user_id=?', [(string)($_POST['order_id'] ?? ''), $uid])->fetch();
        if ($o && $o['status'] === 'pending') {
            if ($a === 'paid') {
                $txn = 'MANUAL' . strtoupper(bin2hex(random_bytes(4)));
                if (finish_order($o, 'success', $txn, 'Manual')) {
                    q('INSERT OR IGNORE INTO payments(user_id,order_id,amount,app,txn_id,created_at) VALUES(?,?,?,?,?,?)', [$uid, $o['order_id'], $o['amount'], 'Manual', $txn, time()]);
                    flash('Order marked as paid.');
                }
            } elseif ($a === 'cancel') { finish_order($o, 'failed'); flash('Order cancelled.'); }
        }
    }
    redirect('payment-links.php');
}
$new = $_SESSION['new_order'] ?? null; unset($_SESSION['new_order']);
$orders = $premium ? q('SELECT * FROM orders WHERE user_id=? ORDER BY id DESC LIMIT 40', [$uid])->fetchAll() : [];
page_start($u, 'Payment links', 'links');
?>
<div><?= eyebrow('Payment page', 'link', true) ?><h1>Payment links & QR</h1><p class="mut" style="margin-top:8px">Create an order and share the link or QR with your customer.</p></div>
<?php if (!$premium) { premium_gate('Payment links and QR codes need an active Premium plan.'); page_end(); exit; }
if (!$hasApp) need_app_notice(); ?>
<?php if ($new): $link = abs_url('pay.php?o=' . $new); ?>
<div class="card col" style="border-color:var(--ok)"><h2><?= icon('check') ?> Order <?= e($new) ?> is ready</h2>
  <div class="copyrow"><code id="nl"><?= e($link) ?></code><button class="btn sm" data-copy="#nl">Copy</button></div>
  <a class="btn ghost" href="<?= e($link) ?>" target="_blank" rel="noopener">Open payment page</a></div>
<?php endif; ?>
<div class="card"><h2>New payment link</h2>
  <form method="post" class="col" style="margin-top:14px"><?= csrf_field() ?><input type="hidden" name="action" value="create">
    <div><label>Amount (₹)</label><input class="inp" type="number" name="amount" min="1" max="100000" step="0.01" inputmode="decimal" required placeholder="499"></div>
    <div><label>Note (optional)</label><input class="inp" name="note" maxlength="120" placeholder="Order for Ravi"></div>
    <div><label>Redirect after payment (optional)</label><input class="inp" type="url" name="redirect_url" placeholder="https://yourshop.com/thanks"></div>
    <div><label>Link valid for</label><select class="inp" name="expiry"><option value="5">5 minutes</option><option value="15">15 minutes</option><option value="60">1 hour</option><option value="1440">24 hours</option></select></div>
    <button class="btn block" <?= $hasApp ? '' : 'disabled' ?>>Create link</button>
  </form></div>
<div class="card"><h2>Recent orders</h2>
<?php if (!$orders): ?><p class="mut" style="margin-top:10px">No orders yet.</p><?php else: ?>
<div class="list" style="margin-top:6px">
<?php foreach ($orders as $o): ?>
  <div><div class="row between"><div><b class="mono"><?= e($o['order_id']) ?></b> <span class="tag <?= e($o['status']) ?>"><?= e(ucfirst($o['status'])) ?></span><div class="sm mut"><?= e(date('d M, h:i A', (int)$o['created_at'])) ?><?= $o['note'] ? ' · ' . e($o['note']) : '' ?></div></div><b style="font-size:18px"><?= e(money($o['amount'])) ?></b></div>
  <?php if ($o['status'] === 'pending'): ?>
    <div class="row wrap" style="margin-top:10px;gap:8px"><a class="btn ghost sm" href="<?= e(url('pay.php?o=' . $o['order_id'])) ?>" target="_blank" rel="noopener">Open</a>
      <form method="post" data-confirm="Mark this order as paid?"><?= csrf_field() ?><input type="hidden" name="action" value="paid"><input type="hidden" name="order_id" value="<?= e($o['order_id']) ?>"><button class="btn ok sm">Mark paid</button></form>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="cancel"><input type="hidden" name="order_id" value="<?= e($o['order_id']) ?>"><button class="btn dng sm">Cancel</button></form></div>
  <?php elseif ($o['txn_id']): ?><div class="mono sm mut" style="margin-top:4px">UTR <?= e($o['txn_id']) ?></div><?php endif; ?></div>
<?php endforeach; ?></div><?php endif; ?></div>
<?php page_end();
