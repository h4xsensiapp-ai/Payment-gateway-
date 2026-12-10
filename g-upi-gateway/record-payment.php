<?php
require __DIR__ . '/inc/api.php';
$u = api_user('POST');
api_ready($u);
$amount = round((float)($_POST['amount'] ?? 0), 2);
$app = mb_substr(trim((string)($_POST['app'] ?? '')), 0, 30);
$txn = trim((string)($_POST['txn_id'] ?? ''));
if ($amount <= 0 || $amount > 1000000 || !preg_match('/^[A-Za-z0-9_-]{6,40}$/', $txn)) json_out(['status' => false, 'message' => 'Invalid amount or txn_id'], 422);
if (q('SELECT 1 FROM payments WHERE user_id=? AND txn_id=?', [$u['id'], $txn])->fetch()) json_out(['status' => false, 'message' => 'Duplicate txn_id already recorded'], 409);
expire_orders();
$o = q("SELECT * FROM orders WHERE user_id=? AND status='pending' AND amount=? AND expires_at>=? ORDER BY id LIMIT 1", [$u['id'], $amount, time()])->fetch();
q('INSERT INTO payments(user_id,order_id,amount,app,txn_id,created_at) VALUES(?,?,?,?,?,?)', [$u['id'], $o['order_id'] ?? null, $amount, $app ?: null, $txn, time()]);
if ($o) finish_order($o, 'success', $txn, $app ?: null);
json_out(['status' => true, 'matched' => (bool)$o, 'order_id' => $o['order_id'] ?? null, 'message' => $o ? 'Order marked as paid' : 'Payment recorded (no pending order with this amount)']);
