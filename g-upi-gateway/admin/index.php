<?php
require dirname(__DIR__) . '/inc/bootstrap.php';
require dirname(__DIR__) . '/inc/layout.php';
$u = require_admin();
expire_orders();
$n = fn(string $sql, array $p = []) => q($sql, $p)->fetchColumn();
$users = (int)$n("SELECT COUNT(*) FROM users WHERE role='user'");
$prem = (int)$n("SELECT COUNT(*) FROM users WHERE role='user' AND premium_until>?", [time()]);
$orders = (int)$n('SELECT COUNT(*) FROM orders');
$vol = (float)$n("SELECT COALESCE(SUM(amount),0) FROM orders WHERE status='success'");
$reqs = (int)$n("SELECT COUNT(*) FROM premium_requests WHERE status='pending'");
$rev = (float)$n("SELECT COALESCE(SUM(amount),0) FROM premium_requests WHERE status='approved'");
$new = q("SELECT * FROM users WHERE role='user' ORDER BY id DESC LIMIT 5")->fetchAll();
page_start($u, 'Admin overview', 'a_home', 'admin');
?>
<div><h1>Admin overview</h1><p class="mut" style="margin-top:8px">Everything happening on your gateway.</p></div>
<?php if (setting('default_admin_pw') === '1'): ?><div class="alert err"><?= icon('alert') ?><div>You are still using the default admin password. <a href="<?= e(url('profile.php')) ?>"><b>Change it now</b></a>.</div></div><?php endif; ?>
<?php if (setting('admin_upi') === ''): ?><div class="alert warn"><?= icon('alert') ?><div>Set your UPI ID in <a href="<?= e(url('admin/settings.php')) ?>"><b>Site settings</b></a> so users can pay for Premium.</div></div><?php endif; ?>
<div class="grid2">
  <div class="kpi"><div class="n"><?= $users ?></div><div class="t">MERCHANTS</div></div><div class="kpi"><div class="n"><?= $prem ?></div><div class="t">PREMIUM ACTIVE</div></div>
  <div class="kpi"><div class="n"><?= $orders ?></div><div class="t">ORDERS</div></div><div class="kpi"><div class="n"><?= e(money($vol, false)) ?></div><div class="t">PAID VOLUME</div></div>
  <div class="kpi"><div class="n"><?= $reqs ?></div><div class="t">PENDING REQUESTS</div></div><div class="kpi"><div class="n"><?= e(money($rev, false)) ?></div><div class="t">PREMIUM SALES</div></div>
</div>
<?php if ($reqs): ?><a class="btn block" href="<?= e(url('admin/requests.php')) ?>">Review <?= $reqs ?> premium request<?= $reqs > 1 ? 's' : '' ?></a><?php endif; ?>
<div class="card"><h2>Newest merchants</h2><?php if (!$new): ?><p class="mut" style="margin-top:8px">No merchants yet.</p><?php else: ?><div class="list" style="margin-top:6px"><?php foreach ($new as $r): ?>
  <div class="row between"><div><b><?= e($r['username']) ?></b><div class="sm mut"><?= e($r['email']) ?></div></div><span class="sm mut"><?= e(date('d M', (int)$r['created_at'])) ?></span></div><?php endforeach; ?></div><?php endif; ?></div>
<?php page_end();
