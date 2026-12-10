<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';
$u = require_login();
$uid = (int)$u['id'];
if (is_post()) {
    csrf_check();
    $plan = q('SELECT * FROM plans WHERE id=? AND active=1', [(int)($_POST['plan_id'] ?? 0)])->fetch();
    $utr = strtoupper(trim((string)($_POST['utr'] ?? '')));
    if (!$plan) flash('Plan not found.', 'err');
    elseif (!preg_match('/^[A-Z0-9]{8,30}$/', $utr)) flash('Enter the UTR / transaction ID from your payment (8-30 letters and numbers).', 'err');
    elseif (q('SELECT 1 FROM premium_requests WHERE utr=?', [$utr])->fetch()) flash('This UTR was already submitted.', 'err');
    else {
        q('INSERT INTO premium_requests(user_id,plan_id,amount,utr,created_at) VALUES(?,?,?,?,?)', [$uid, $plan['id'], $plan['price'], $utr, time()]);
        flash('Request sent. Premium turns on as soon as the admin verifies your payment.');
    }
    redirect('premium.php');
}
$plans = q('SELECT * FROM plans WHERE active=1 ORDER BY price')->fetchAll();
$buy = isset($_GET['plan']) ? q('SELECT * FROM plans WHERE id=? AND active=1', [(int)$_GET['plan']])->fetch() : false;
$pending = q("SELECT r.*, p.name pname FROM premium_requests r JOIN plans p ON p.id=r.plan_id WHERE r.user_id=? ORDER BY r.id DESC LIMIT 5", [$uid])->fetchAll();
$aupi = setting('admin_upi');
page_start($u, 'Premium', 'premium');
?>
<div><?= eyebrow('Premium', 'crown', true) ?><h1>Go Premium</h1><p class="mut" style="margin-top:8px">Connect your payment app, create payment links and use the API.</p></div>
<div class="card row between"><div class="row"><?= icon('crown', 28) ?><div><b><?= is_premium($u) ? ($u['role'] === 'admin' ? 'Admin account' : 'Premium active') : 'Free plan' ?></b><div class="mut sm"><?= $u['role'] === 'admin' ? 'All features unlocked.' : (is_premium($u) ? 'Valid until ' . e(date('d M Y, h:i A', (int)$u['premium_until'])) : 'Buy a plan to connect apps and create payment links.') ?></div></div></div>
  <span class="tag <?= is_premium($u) ? 'active' : '' ?>"><?= is_premium($u) ? 'Active' : 'Not active' ?></span></div>
<?php if ($buy): ?>
<div class="card col" style="text-align:center"><h2 style="justify-content:center"><?= e($buy['name']) ?> · <?= e(money($buy['price'], false)) ?></h2>
<?php if ($aupi === ''): ?><div class="alert warn">Payments are not set up yet. Please contact support.</div>
<?php else: $link = upi_uri($aupi, setting('admin_payee') ?: setting('site_name'), (float)$buy['price'], 'Premium ' . $buy['name']); ?>
  <p class="mut">Pay exactly <b><?= e(money($buy['price'], false)) ?></b>, then enter the UTR below.</p>
  <div class="qrwrap" style="margin:6px auto"><i></i><div class="qrbox"><div id="qr"></div></div></div>
  <a class="btn or block" href="<?= e($link) ?>">Pay with UPI app</a>
  <div class="copyrow" style="text-align:left"><code id="au"><?= e($aupi) ?></code><button class="btn sm" data-copy="#au">Copy</button></div>
  <form method="post" class="col" style="text-align:left"><?= csrf_field() ?><input type="hidden" name="plan_id" value="<?= (int)$buy['id'] ?>">
    <div><label>UTR / transaction ID</label><input class="inp" name="utr" required placeholder="e.g. 412345678901" autocapitalize="characters" autocomplete="off"></div>
    <button class="btn block">Submit payment</button></form>
<?php endif; ?></div>
<?php else: ?>
<div class="grid2" style="grid-template-columns:1fr 1fr"><?php foreach (['Connect apps', 'Payment links & QR', 'Payment API', 'Auto verification'] as $f): ?><div class="card sm row" style="padding:14px;font-weight:700"><?= icon('check') ?><?= e($f) ?></div><?php endforeach; ?></div>
<?php foreach ($plans as $p): ?>
<div class="card col"><h2><?= icon('crown') ?><?= e($p['name']) ?></h2>
  <div><span class="big"><?= e(money($p['price'], false)) ?></span> <span class="mut">/ <?= (int)$p['days'] ?> days</span></div>
  <div class="col" style="gap:6px"><?php foreach (array_filter(array_map('trim', explode("\n", (string)$p['features']))) as $f): ?><div class="row" style="gap:8px;color:var(--ok)"><?= icon('check', 18) ?><span style="color:var(--ink)"><?= e($f) ?></span></div><?php endforeach; ?></div>
  <a class="btn or block" href="?plan=<?= (int)$p['id'] ?>">Buy now</a></div>
<?php endforeach; endif; ?>
<?php if ($pending): ?><div class="card"><h2>Your requests</h2><div class="list" style="margin-top:6px"><?php foreach ($pending as $r): ?>
  <div class="row between"><div><b><?= e($r['pname']) ?> · <?= e(money($r['amount'], false)) ?></b><div class="mono sm mut"><?= e($r['utr']) ?> · <?= e(date('d M', (int)$r['created_at'])) ?></div></div><span class="tag <?= $r['status'] === 'approved' ? 'success' : ($r['status'] === 'rejected' ? 'failed' : 'pending') ?>"><?= e(ucfirst($r['status'])) ?></span></div>
<?php endforeach; ?></div></div><?php endif; ?>
<?php
$js = ($buy && $aupi !== '') ? '<script src="' . e(asset('qr.js')) . '"></script><script>try{new QRCode(document.getElementById("qr"),{text:' . json_encode($link) . ',width:220,height:220,colorDark:"#111111",colorLight:"#ffffff",correctLevel:QRCode.CorrectLevel.M})}catch(e){}</script>' : '';
page_end($js);
