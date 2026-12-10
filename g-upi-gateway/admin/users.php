<?php
require dirname(__DIR__) . '/inc/bootstrap.php';
require dirname(__DIR__) . '/inc/layout.php';
$me = require_admin();
if (is_post()) {
    csrf_check();
    $id = (int)($_POST['id'] ?? 0);
    $t = q('SELECT * FROM users WHERE id=?', [$id])->fetch();
    $a = $_POST['action'] ?? '';
    if (!$t) flash('User not found.', 'err');
    elseif ($t['role'] === 'admin' && $a !== 'grant') flash('Admin accounts cannot be changed here.', 'err');
    elseif ($a === 'grant') {
        $days = max(1, min(3650, (int)($_POST['days'] ?? 30)));
        $from = max(time(), (int)$t['premium_until']);
        q('UPDATE users SET premium_until=? WHERE id=?', [$from + $days * 86400, $id]); flash("Added $days days of Premium to {$t['username']}.");
    } elseif ($a === 'revoke') { q('UPDATE users SET premium_until=0 WHERE id=?', [$id]); flash('Premium removed.'); }
    elseif ($a === 'ban') { q("UPDATE users SET status=CASE status WHEN 'active' THEN 'banned' ELSE 'active' END WHERE id=?", [$id]); flash('Account status changed.'); }
    elseif ($a === 'reset') {
        $pw = substr(bin2hex(random_bytes(5)), 0, 10);
        q('UPDATE users SET password=? WHERE id=?', [password_hash($pw, PASSWORD_DEFAULT), $id]);
        flash("New password for {$t['username']}: $pw (copy it now, it is not shown again)", 'warn');
    } elseif ($a === 'delete') {
        foreach (['apps', 'orders', 'payments', 'webhooks', 'webhook_logs', 'premium_requests'] as $tb) q("DELETE FROM $tb WHERE user_id=?", [$id]);
        if ($t['logo'] && is_file(UPLOADS . '/' . $t['logo'])) @unlink(UPLOADS . '/' . $t['logo']);
        q('DELETE FROM users WHERE id=?', [$id]); flash('User deleted.');
    }
    redirect('admin/users.php' . (isset($_POST['s']) && $_POST['s'] !== '' ? '?s=' . urlencode((string)$_POST['s']) : ''));
}
$s = trim((string)($_GET['s'] ?? ''));
$rows = $s !== '' ? q("SELECT * FROM users WHERE username LIKE ? OR email LIKE ? ORDER BY id DESC LIMIT 100", ["%$s%", "%$s%"])->fetchAll() : q('SELECT * FROM users ORDER BY id DESC LIMIT 100')->fetchAll();
page_start($me, 'Users', 'a_users', 'admin');
?>
<div><h1>Users</h1></div>
<form class="row"><input class="inp" name="s" placeholder="Search name or email" value="<?= e($s) ?>"><button class="btn">Search</button></form>
<?php foreach ($rows as $r): $pr = (int)$r['premium_until'] > time(); ?>
<div class="card col"><div class="row between"><div><b><?= e($r['username']) ?></b> <?= $r['role'] === 'admin' ? '<span class="tag active">Admin</span>' : '' ?><div class="sm mut"><?= e($r['email']) ?></div>
  <div class="sm mut">Joined <?= e(date('d M Y', (int)$r['created_at'])) ?> · <?= $pr ? 'Premium till ' . e(date('d M Y', (int)$r['premium_until'])) : 'Free' ?></div></div><span class="tag <?= e($r['status']) ?>"><?= e(ucfirst($r['status'])) ?></span></div>
  <form method="post" class="row wrap" style="gap:8px"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="s" value="<?= e($s) ?>">
    <input class="inp" style="width:90px;padding:9px" type="number" name="days" value="30" min="1" max="3650" aria-label="Days"><button class="btn ok sm" name="action" value="grant">Add days</button>
    <?php if ($r['role'] !== 'admin'): ?><button class="btn ghost sm" name="action" value="revoke">Remove Premium</button><button class="btn ghost sm" name="action" value="ban"><?= $r['status'] === 'active' ? 'Block' : 'Unblock' ?></button>
    <button class="btn ghost sm" name="action" value="reset" onclick="return confirm('Reset this user\'s password?')">Reset password</button>
    <button class="btn dng sm" name="action" value="delete" onclick="return confirm('Delete this user and all their data?')">Delete</button><?php endif; ?></form></div>
<?php endforeach; if (!$rows) echo '<div class="card mut">No users found.</div>'; ?>
<?php page_end();
