<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';
$u = require_login();
if (is_post()) {
    csrf_check();
    $cur = (string)($_POST['current'] ?? ''); $new = (string)($_POST['new'] ?? ''); $cf = (string)($_POST['confirm'] ?? '');
    if (!password_verify($cur, $u['password'])) flash('Current password is wrong.', 'err');
    elseif (strlen($new) < 6) flash('New password must be at least 6 characters.', 'err');
    elseif ($new !== $cf) flash('New passwords do not match.', 'err');
    else {
        q('UPDATE users SET password=? WHERE id=?', [password_hash($new, PASSWORD_DEFAULT), $u['id']]);
        if ($u['role'] === 'admin') set_setting('default_admin_pw', '0');
        flash('Password updated.');
    }
    redirect('profile.php');
}
page_start($u, 'My profile', 'profile');
?>
<section class="hero" style="text-align:center"><div class="ring" style="--p:100;margin:0 auto 12px"><b style="font-size:34px"><?= e(strtoupper(mb_substr($u['username'], 0, 1))) ?></b></div>
<h1 style="color:#fff"><?= e($u['username']) ?></h1><p style="opacity:.85"><?= e($u['email']) ?></p><span class="pill" style="margin-top:10px"><?= icon('shield', 16) ?> <?= $u['role'] === 'admin' ? 'Administrator' : 'Verified merchant account' ?></span></section>
<div class="card col"><h2><?= icon('user') ?> Account</h2>
  <div class="kpi"><div class="t">USERNAME</div><b><?= e($u['username']) ?></b></div><div class="kpi"><div class="t">EMAIL</div><b><?= e($u['email']) ?></b></div></div>
<div class="card"><h2><?= icon('key') ?> Change password</h2>
<form method="post" class="col" style="margin-top:14px"><?= csrf_field() ?>
  <div><label>Current password</label><input class="inp" type="password" name="current" required autocomplete="current-password"></div>
  <div><label>New password</label><input class="inp" type="password" name="new" required minlength="6" autocomplete="new-password"></div>
  <div><label>Confirm new password</label><input class="inp" type="password" name="confirm" required minlength="6" autocomplete="new-password"></div>
  <button class="btn block">Update password</button></form></div>
<?php page_end();
