<?php
require dirname(__DIR__) . '/inc/bootstrap.php';
require dirname(__DIR__) . '/inc/layout.php';
$me = require_admin();
if (is_post()) {
    csrf_check();
    $r = q("SELECT * FROM premium_requests WHERE id=? AND status='pending'", [(int)($_POST['id'] ?? 0)])->fetch();
    if ($r) {
        if (($_POST['action'] ?? '') === 'approve') {
            $p = q('SELECT * FROM plans WHERE id=?', [$r['plan_id']])->fetch();
            $t = q('SELECT premium_until FROM users WHERE id=?', [$r['user_id']])->fetch();
            if ($p && $t) {
                q('UPDATE users SET premium_until=? WHERE id=?', [max(time(), (int)$t['premium_until']) + (int)$p['days'] * 86400, $r['user_id']]);
                q("UPDATE premium_requests SET status='approved' WHERE id=?", [$r['id']]); flash('Approved. Premium is now active for the user.');
            }
        } else { q("UPDATE premium_requests SET status='rejected' WHERE id=?", [$r['id']]); flash('Request rejected.'); }
    }
    redirect('admin/requests.php');
}
$rows = q("SELECT r.*, u.username, u.email, p.name pname, p.days FROM premium_requests r JOIN users u ON u.id=r.user_id JOIN plans p ON p.id=r.plan_id ORDER BY (r.status='pending') DESC, r.id DESC LIMIT 100")->fetchAll();
page_start($me, 'Premium requests', 'a_req', 'admin');
?>
<div><h1>Premium requests</h1><p class="mut" style="margin-top:8px">Match each UTR with your bank / UPI app before approving.</p></div>
<?php foreach ($rows as $r): ?>
<div class="card col"><div class="row between"><div><b><?= e($r['username']) ?></b><div class="sm mut"><?= e($r['email']) ?></div></div><span class="tag <?= $r['status'] === 'approved' ? 'success' : ($r['status'] === 'rejected' ? 'failed' : 'pending') ?>"><?= e(ucfirst($r['status'])) ?></span></div>
  <div><b><?= e($r['pname']) ?></b> · <?= e(money($r['amount'], false)) ?> · <?= (int)$r['days'] ?> days</div><div class="mono">UTR <?= e($r['utr']) ?></div><div class="sm mut"><?= e(date('d M Y, h:i A', (int)$r['created_at'])) ?></div>
  <?php if ($r['status'] === 'pending'): ?><form method="post" class="row" style="gap:8px"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn ok sm" name="action" value="approve">Approve</button><button class="btn dng sm" name="action" value="reject">Reject</button></form><?php endif; ?></div>
<?php endforeach; if (!$rows) echo '<div class="card mut">No requests yet.</div>'; ?>
<?php page_end();
