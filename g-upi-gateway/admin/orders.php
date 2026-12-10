<?php
require dirname(__DIR__) . '/inc/bootstrap.php';
require dirname(__DIR__) . '/inc/layout.php';
$me = require_admin();
expire_orders();
$rows = q('SELECT o.*, u.username FROM orders o JOIN users u ON u.id=o.user_id ORDER BY o.id DESC LIMIT 150')->fetchAll();
page_start($me, 'All orders', 'a_orders', 'admin');
?>
<div><h1>All orders</h1><p class="mut" style="margin-top:8px">Latest 150 orders across every merchant.</p></div>
<div class="card scroll"><table><thead><tr><th>Order</th><th>Merchant</th><th>Status</th><th class="right">Amount</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td class="mono sm"><?= e($r['order_id']) ?><div class="mut"><?= e(date('d M, h:i A', (int)$r['created_at'])) ?></div></td><td><?= e($r['username']) ?></td><td><span class="tag <?= e($r['status']) ?>"><?= e(ucfirst($r['status'])) ?></span></td><td class="right"><b><?= e(money($r['amount'])) ?></b></td></tr><?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="4" class="mut">No orders yet.</td></tr><?php endif; ?></tbody></table></div>
<?php page_end();
