<?php
require __DIR__ . '/bootstrap.php';
header('Cache-Control: no-store');
function api_user(string $method = 'POST'): array {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== $method && !($method === 'GET' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST')) {
        json_out(['status' => false, 'message' => 'Wrong HTTP method. Use ' . $method], 405);
    }
    $key = (string)($_POST['key'] ?? $_GET['key'] ?? $_SERVER['HTTP_X_API_KEY'] ?? '');
    $u = $key !== '' ? q('SELECT * FROM users WHERE api_key=?', [$key])->fetch() : false;
    if (!$u || $u['status'] !== 'active') json_out(['status' => false, 'message' => 'Invalid API key'], 401);
    return $u;
}
function api_ready(array $u): void {
    if (!is_premium($u)) json_out(['status' => false, 'message' => 'Premium is not active'], 403);
    if (!(int)q('SELECT COUNT(*) FROM apps WHERE user_id=? AND active=1', [$u['id']])->fetchColumn()) json_out(['status' => false, 'message' => 'Connect an app first'], 403);
}
