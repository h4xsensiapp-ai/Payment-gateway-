<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';
$u = require_login();
$uid = (int)$u['id'];
$f = (string)($_GET['f'] ?? 'all');
$since = ['all' => 0, 'today' => strtotime('today'), '7d' => strtotime('today -6 days'), 'month' => strtotime(date('Y-m-01'))][$f] ?? 0;
if (!in_array($f, ['all', 'today', '7d', 'month'], true)) $f = 'all';
$st = q('SELECT COALESCE(SUM(amount),0) s, COUNT(*) c FROM payments WHERE user_id=? AND created_at>=?', [$uid, $since])->fetch();
$rows = q('SELECT * FROM payments WHERE user_id=? AND created_at>=? ORDER BY id DESC LIMIT 200', [$uid, $since])->fetchAll();
page_start($u, 'Transactions', 'tx');
?>
<div><h1>Transactions</h1><p class="mut" style="margin-top:8px">All your verified UPI payments</p></div>
<div class="card col">
  <div class="grid2">
    <?php foreach (['all' => 'All', 'today' => 'Today', '7d' => 'Last 7 days', 'month' => 'This month'] as $k => $l): ?>
      <a class="btn <?= $f === $k ? '' : 'ghost' ?>" href="?f=<?= $k ?>"><?= e($l) ?></a>
    <?php endforeach; ?>
  </div>
  <div class="stat-dark">
    <div class="lbl">Total amount</div><div class="big"><?= e(money($st['s'])) ?></div><div class="bar"></div>
    <div class="two"><div><div class="lbl">Transactions</div><b><?= (int)$st['c'] ?></b></div><div><div class="lbl">Average</div><b><?= e(money($st['c'] ? $st['s'] / $st['c'] : 0)) ?></b></div></div>
  </div>
  <?php if (!$rows): ?>
    <div class="right" style="text-align:center;padding:30px 0" ><?= icon('receipt', 56) ?><p class="mut" style="margin-top:8px"><b>No transactions yet</b><br>Verified payments will show up here.</p></div>
  <?php else: ?>
    <div class="scroll"><table><thead><tr><th>Date</th><th>Order</th><th>App</th><th>UTR</th><th class="right">Amount</th></tr></thead><tbody>
    <?php foreach ($rows as $r): ?>
      <tr><td class="sm"><?= e(date('d M, h:i A', (int)$r['created_at'])) ?></td><td class="mono sm"><?= e($r['order_id'] ?: '—') ?></td><td><?= e($r['app'] ?: '—') ?></td><td class="mono sm"><?= e($r['txn_id']) ?></td><td class="right"><b><?= e(money($r['amount'])) ?></b></td></tr>
    <?php endforeach; ?></tbody></table></div>
  <?php endif; ?>
</div>
<?php page_end();
