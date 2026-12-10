<?php
require __DIR__ . '/inc/api.php';
$u = api_user('POST');
api_ready($u);
$amount = (float)($_POST['amount'] ?? 0);
$redirect = trim((string)($_POST['redirect_url'] ?? ''));
if ($amount < 1 || $amount > 100000 || !is_finite($amount)) json_out(['status' => false, 'message' => 'Invalid amount (₹1 to ₹1,00,000)'], 422);
if ($redirect !== '' && !preg_match('#^https?://#i', $redirect)) json_out(['status' => false, 'message' => 'Invalid redirect_url'], 422);
$o = create_order($u, $amount, (string)($_POST['note'] ?? ''), $redirect, (int)($_POST['expiry'] ?? 0));
json_out(['status' => true, 'order_id' => $o['order_id'], 'amount' => (float)$o['amount'], 'pay_url' => abs_url('pay.php?o=' . $o['order_id']),
    'qr_url' => abs_url('pay.php?o=' . $o['order_id'] . '&embed=1'), 'expires_at' => date('c', (int)$o['expires_at'])]);
