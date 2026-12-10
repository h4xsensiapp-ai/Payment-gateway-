<?php
require __DIR__ . '/inc/bootstrap.php';
header('Cache-Control: no-store');
expire_orders();
$o = q('SELECT status,redirect_url,expires_at FROM orders WHERE order_id=?', [(string)($_GET['o'] ?? '')])->fetch();
if (!$o) json_out(['status' => 'notfound'], 404);
json_out(['status' => $o['status'], 'redirect' => $o['status'] === 'success' ? $o['redirect_url'] : null, 'left' => max(0, (int)$o['expires_at'] - time())]);
