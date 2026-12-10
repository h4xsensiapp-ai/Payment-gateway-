<?php
require __DIR__ . '/inc/api.php';
$u = api_user('GET');
api_ready($u);
expire_orders();
$id = (string)($_POST['order_id'] ?? $_GET['order_id'] ?? '');
$o = q('SELECT * FROM orders WHERE order_id=? AND user_id=?', [$id, $u['id']])->fetch();
if (!$o) json_out(['status' => false, 'message' => 'Order not found'], 404);
json_out(['status' => true, 'order' => order_payload($o)]);
