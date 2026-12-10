<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';
$u = require_login();
$uid = (int)$u['id'];
$premium = is_premium($u);
$names = ['FamPay', 'PhonePe', 'Google Pay', 'Paytm', 'BHIM', 'Other'];
if (is_post() && $premium) {
    csrf_check();
    $a = $_POST['action'] ?? '';
    if ($a === 'add') {
        $app = $_POST['app_name'] ?? '';
        $upi = trim((string)($_POST['upi_id'] ?? ''));
        $pn = trim((string)($_POST['payee_name'] ?? ''));
        if (!in_array($app, $names, true)) flash('Choose an app from the list.', 'err');
        elseif (!preg_match('/^[A-Za-z0-9._-]{2,64}@[A-Za-z][A-Za-z0-9.-]{1,30}$/', $upi)) flash('Enter a valid UPI ID, like name@bank.', 'err');
        elseif ($pn === '' || mb_strlen($pn) > 60) flash('Enter the name shown on your UPI account (max 60 characters).', 'err');
        elseif ((int)q('SELECT COUNT(*) FROM apps WHERE user_id=?', [$uid])->fetchColumn() >= 5) flash('You can connect up to 5 apps. Remove one first.', 'err');
        else { q('INSERT INTO apps(user_id,app_name,upi_id,payee_name,created_at) VALUES(?,?,?,?,?)', [$uid, $app, $upi, $pn, time()]); flash($app . ' connected.'); }
    } elseif ($a === 'delete') {
        q('DELETE FROM apps WHERE id=? AND user_id=?', [(int)$_POST['id'], $uid]); flash('App removed.');
    } elseif ($a === 'toggle') {
        q('UPDATE apps SET active=1-active WHERE id=? AND user_id=?', [(int)$_POST['id'], $uid]); flash('App updated.');
    }
    redirect('connect-apps.php');
}
$apps = q('SELECT * FROM apps WHERE user_id=? ORDER BY id', [$uid])->fetchAll();
page_start($u, 'Connect apps', 'apps');
?>
<div><?= eyebrow('Connect apps', 'plug') ?><h1>Connect apps</h1><p class="mut" style="margin-top:8px">Add the UPI ID where you receive money. New orders use the first active app.</p></div>
<?php if (!$premium): premium_gate('Connecting a payment app needs an active Premium plan.'); else: ?>
<div class="card">
  <h2>Add an app</h2>
  <form method="post" class="col" style="margin-top:14px"><?= csrf_field() ?><input type="hidden" name="action" value="add">
    <div><label>App</label><select class="inp" name="app_name"><?php foreach ($names as $n) echo '<option>' . e($n) . '</option>'; ?></select></div>
    <div><label>UPI ID</label><input class="inp" name="upi_id" required placeholder="name@bank" autocapitalize="none" autocomplete="off"></div>
    <div><label>Name on the account</label><input class="inp" name="payee_name" required maxlength="60" value="<?= e($u['brand_name'] ?: $u['username']) ?>"></div>
    <button class="btn block" type="submit">Connect app</button>
  </form>
</div>
<div class="card">
  <h2>Connected apps</h2>
  <?php if (!$apps): ?><p class="mut" style="margin-top:10px">Nothing connected yet.</p><?php else: ?>
  <div class="list" style="margin-top:8px">
    <?php foreach ($apps as $a): ?>
    <div class="row between wrap"><div><b><?= e($a['app_name']) ?></b> <span class="tag <?= $a['active'] ? 'active' : '' ?>"><?= $a['active'] ? 'Active' : 'Paused' ?></span><div class="mono sm mut"><?= e($a['upi_id']) ?> · <?= e($a['payee_name']) ?></div></div>
      <div class="row" style="gap:8px">
        <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int)$a['id'] ?>"><button class="btn ghost sm"><?= $a['active'] ? 'Pause' : 'Resume' ?></button></form>
        <form method="post" data-confirm="Remove this app?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$a['id'] ?>"><button class="btn dng sm">Remove</button></form>
      </div></div>
    <?php endforeach; ?>
  </div><?php endif; ?>
</div>
<div class="alert warn"><?= icon('alert') ?><div>Payments are verified when your phone/server reports them to <span class="mono">record-payment.php</span> (see API docs), or when you mark an order as paid yourself.</div></div>
<?php endif; page_end();
