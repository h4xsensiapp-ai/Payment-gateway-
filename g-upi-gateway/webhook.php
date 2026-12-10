<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';
$u = require_login();
$uid = (int)$u['id'];
q('INSERT OR IGNORE INTO webhooks(user_id) VALUES(?)', [$uid]);
if (is_post()) {
    csrf_check();
    $a = $_POST['action'] ?? 'save';
    $w = q('SELECT * FROM webhooks WHERE user_id=?', [$uid])->fetch();
    if ($a === 'save') {
        $url = trim((string)($_POST['url'] ?? ''));
        if ($url !== '' && !safe_url($url)) flash('Enter a public http(s) URL, like https://yourdomain.com/payment-hook', 'err');
        else {
            q('UPDATE webhooks SET url=?, enabled=?, ev_success=?, ev_pending=?, ev_failed=? WHERE user_id=?',
                [$url, isset($_POST['enabled']) ? 1 : 0, isset($_POST['ev_success']) ? 1 : 0, isset($_POST['ev_pending']) ? 1 : 0, isset($_POST['ev_failed']) ? 1 : 0, $uid]);
            flash('Webhook saved.');
        }
    } elseif ($a === 'test') {
        if ($w['url'] === '' || !safe_url($w['url'])) flash('Save a valid webhook URL first.', 'err');
        else {
            $fake = ['order_id' => 'GUPITEST1', 'amount' => 1, 'status' => 'success', 'txn_id' => 'TESTUTR000001', 'note' => 'Test event', 'created_at' => time(), 'paid_at' => time()];
            $code = send_webhook($uid, 'payment.test', $fake, 'Test', true);
            flash($code >= 200 && $code < 300 ? 'Test event delivered (HTTP ' . $code . ').' : 'Your server answered with HTTP ' . $code . '. It must return 2xx.', $code >= 200 && $code < 300 ? 'ok' : 'err');
        }
    }
    redirect('webhook.php');
}
$w = q('SELECT * FROM webhooks WHERE user_id=?', [$uid])->fetch();
$sent = (int)q('SELECT COUNT(*) FROM webhook_logs WHERE user_id=?', [$uid])->fetchColumn();
$okc = (int)q('SELECT COUNT(*) FROM webhook_logs WHERE user_id=? AND ok=1', [$uid])->fetchColumn();
$rate = $sent ? (int)round($okc * 100 / $sent) : null;
$logs = q('SELECT * FROM webhook_logs WHERE user_id=? ORDER BY id DESC LIMIT 20', [$uid])->fetchAll();
$on = $w['url'] !== '' && $w['enabled'];
page_start($u, 'Webhook', 'hook');
?>
<section class="hero"><div class="row between"><div><h1 style="color:#fff">Webhook</h1><p style="opacity:.8;margin-top:6px">Real-time payment alerts to your server</p></div><span class="pill"><?= $on ? '<span style="color:#2ad28c">●</span> On' : '● Off' ?></span></div>
  <div class="mini" style="margin-top:16px"><span class="mono sm"><?= $w['url'] !== '' ? e($w['url']) : 'No endpoint connected yet' ?></span></div>
  <div class="row" style="margin-top:16px"><div class="ring" style="--p:<?= (int)$rate ?>"><b><?= $rate === null ? '--' : $rate . '%' ?></b></div><div><b>Delivery rate</b><p style="opacity:.8"><?= $sent ? $okc . ' of ' . $sent . ' delivered' : 'Your first payment event will show here' ?></p></div></div></section>
<div class="grid3"><div class="kpi"><div class="n"><?= $sent ?></div><div class="t">SENT</div></div><div class="kpi"><div class="n" style="color:var(--ok)"><?= $okc ?></div><div class="t">DELIVERED</div></div><div class="kpi"><div class="n" style="color:var(--red)"><?= $sent - $okc ?></div><div class="t">FAILED</div></div></div>
<details class="acc" open><summary>Endpoint</summary><div>
  <p class="mut">We send a signed JSON POST to this URL every time a payment is recorded through your API or paid on a QR / payment link.</p>
  <form method="post" class="col" style="margin-top:12px"><?= csrf_field() ?><input type="hidden" name="action" value="save">
    <div><label>Webhook URL</label><input class="inp" type="url" name="url" placeholder="https://yourdomain.com/payment-hook" value="<?= e($w['url']) ?>"></div>
    <div><label>Events to receive</label><div class="row wrap" style="gap:14px">
      <label style="text-transform:none;letter-spacing:0;font-size:15px;color:var(--ink)"><input type="checkbox" name="ev_success" <?= $w['ev_success'] ? 'checked' : '' ?>> Payment success</label>
      <label style="text-transform:none;letter-spacing:0;font-size:15px;color:var(--ink)"><input type="checkbox" name="ev_pending" <?= $w['ev_pending'] ? 'checked' : '' ?>> Payment pending</label>
      <label style="text-transform:none;letter-spacing:0;font-size:15px;color:var(--ink)"><input type="checkbox" name="ev_failed" <?= $w['ev_failed'] ? 'checked' : '' ?>> Payment failed</label></div></div>
    <label style="text-transform:none;letter-spacing:0;font-size:15px;color:var(--ink)"><input type="checkbox" name="enabled" <?= $w['enabled'] ? 'checked' : '' ?>> Send events (turn off to pause without deleting the URL)</label>
    <button class="btn block">Save webhook</button></form>
  <form method="post" style="margin-top:10px"><?= csrf_field() ?><input type="hidden" name="action" value="test"><button class="btn ghost block">Send a test event</button></form></div></details>
<details class="acc"><summary>Recent deliveries <span class="mut"><?= count($logs) ?></span></summary><div>
<?php if (!$logs): ?><p class="mut">Nothing sent yet.</p><?php else: ?><div class="list"><?php foreach ($logs as $l): ?>
  <div class="row between"><div><b class="mono sm"><?= e($l['event']) ?></b><div class="sm mut"><?= e($l['order_id']) ?> · <?= e(date('d M, h:i A', (int)$l['created_at'])) ?></div></div><span class="tag <?= $l['ok'] ? 'success' : 'failed' ?>">HTTP <?= (int)$l['http_code'] ?></span></div>
<?php endforeach; ?></div><?php endif; ?></div></details>
<details class="acc"><summary>Payload & verify</summary><div class="col">
  <p class="mut sm">Headers: <span class="mono">X-GUPI-Event</span>, <span class="mono">X-GUPI-Signature</span> = HMAC-SHA256 of the raw body, using your secret key. Return any 2xx status.</p>
<pre class="code">{
  "event": "payment.success",
  "data": {
    "order_id": "GUPI7854Y",
    "amount": 499,
    "status": "success",
    "txn_id": "UTR123456789",
    "app": "FamPay",
    "paid_at": "2026-12-10T14:20:00+05:30"
  }
}</pre>
<pre class="code">// PHP
$body = file_get_contents('php://input');
$sig  = $_SERVER['HTTP_X_GUPI_SIGNATURE'] ?? '';
if (!hash_equals(hash_hmac('sha256', $body, YOUR_SECRET_KEY), $sig)) {
    http_response_code(401); exit;
}
$event = json_decode($body, true);
http_response_code(200);</pre></div></details>
<?php page_end();
