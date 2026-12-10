<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';
$u = require_login();
$base = rtrim(abs_url(''), '/');
$key = is_premium($u) ? $u['api_key'] : 'YOUR_SECRET_KEY';
$hasApp = (int)q('SELECT COUNT(*) FROM apps WHERE user_id=? AND active=1', [$u['id']])->fetchColumn() > 0;

function snip(string $lang, string $url, array $f): string {
    switch ($lang) {
        case 'curl':
            $o = 'curl -X POST "' . $url . '"';
            foreach ($f as $k => $v) $o .= " \\\n  -d \"$k=$v\"";
            return $o;
        case 'php':
            $a = '';
            foreach ($f as $k => $v) $a .= "    '$k' => '$v',\n";
            return "\$ch = curl_init('$url');\ncurl_setopt_array(\$ch, [\n  CURLOPT_POST => true,\n  CURLOPT_RETURNTRANSFER => true,\n  CURLOPT_POSTFIELDS => http_build_query([\n$a  ]),\n]);\n\$res = json_decode(curl_exec(\$ch), true);\ncurl_close(\$ch);\nprint_r(\$res);";
        case 'python':
            $a = '';
            foreach ($f as $k => $v) $a .= "    \"$k\": \"$v\",\n";
            return "import requests\n\nres = requests.post(\"$url\", data={\n$a}).json()\nprint(res)";
        default:
            $a = '';
            foreach ($f as $k => $v) $a .= "    $k: \"$v\",\n";
            return "const res = await fetch(\"$url\", {\n  method: \"POST\",\n  body: new URLSearchParams({\n$a  }),\n}).then(r => r.json());\nconsole.log(res);";
    }
}
$eps = [
    ['POST', 'Create payment link', '/create-link.php', "Creates an order and returns the pay page link. Every order gets an Order ID like GUPI7854Y and the same branded QR page. Send your customer to pay_url, or show the QR inside your own page with qr_url (iframe).", ['key' => $key, 'amount' => '499', 'note' => 'Order 1001', 'redirect_url' => 'https://yourshop.com/thanks']],
    ['POST', 'Check order status', '/order-status.php', "Returns the order with status pending, success, failed or expired. You can also use the webhook instead of polling.", ['key' => $key, 'order_id' => 'GUPI7854Y']],
    ['POST', 'Record a payment', '/record-payment.php', "Report a received payment (for example from a bank SMS / notification forwarder on your phone). It marks the oldest pending order with the same amount as paid. Each txn_id (UTR) can be recorded only once.", ['key' => $key, 'amount' => '499', 'app' => 'FamPay', 'txn_id' => 'UTR123456789']],
];
page_start($u, 'API docs', 'docs');
?>
<div><?= eyebrow('Developers', 'book') ?><h1>API Docs</h1><p class="mut" style="margin-top:8px">Create payment links, check orders and get paid. Examples use your real URL and key.</p></div>
<div class="card col">
  <div><label>Base URL</label><div class="copyrow"><code id="bu"><?= e($base) ?></code><button class="btn sm" data-copy="#bu">Copy</button></div></div>
  <div><label>Your secret key</label><div class="copyrow"><code id="sk" data-full="<?= e($key) ?>"><?= str_repeat('•', 32) ?></code><button class="btn ghost sm" data-reveal="#sk">Show</button><button class="btn sm" data-copy="#sk">Copy</button></div></div>
  <?php if (!is_premium($u)): ?><div class="alert warn"><?= icon('crown') ?><div>Your key appears after you <a href="<?= e(url('premium.php')) ?>"><b>go Premium</b></a>.</div></div>
  <?php elseif (!$hasApp): ?><div class="alert warn"><?= icon('alert') ?><div>No app is connected yet, so create-link will say "Connect an app first". <a href="<?= e(url('connect-apps.php')) ?>"><b>Go to Connect apps</b></a>.</div></div><?php endif; ?>
  <div class="grid3"><div class="kpi sm"><b>1</b><br>Call create-link.php</div><div class="kpi sm"><b>2</b><br>Send customer to pay_url</div><div class="kpi sm"><b>3</b><br>Get webhook or poll order-status.php</div></div>
</div>
<div class="tabs" data-tabs="#snips"><button class="on" data-tab="curl">cURL</button><button data-tab="php">PHP</button><button data-tab="python">Python</button><button data-tab="node">Node.js</button></div>
<div id="snips" class="col">
<?php foreach ($eps as $ep): ?>
  <div class="card col"><div class="row"><span class="tag success">POST</span><h2><?= e($ep[1]) ?></h2></div>
    <div class="copyrow"><code><?= e($base . $ep[2]) ?></code></div><p class="mut"><?= e($ep[3]) ?></p>
    <?php foreach (['curl', 'php', 'python', 'node'] as $i => $l): ?><div data-pane="<?= $l ?>" <?= $i ? 'hidden' : '' ?>><pre class="code"><?= e(snip($l, $base . $ep[2], $ep[4])) ?></pre></div><?php endforeach; ?>
  </div>
<?php endforeach; ?>
</div>
<div class="alert warn"><?= icon('alert') ?><div>Use https on your live site. Do not put your secret key in front-end JavaScript. Create orders only from your server.</div></div>
<div class="card"><h2>Status codes</h2><div class="scroll"><table><tbody>
<?php foreach ([[200, 'Success'], [401, 'Invalid API key'], [403, 'No app connected yet, or Premium is not active'], [404, 'Order not found'], [405, 'Wrong HTTP method'], [409, 'Duplicate (txn_id already recorded)'], [422, 'Invalid amount or field']] as $c): ?>
<tr><td class="mono"><?= $c[0] ?></td><td><?= e($c[1]) ?></td></tr><?php endforeach; ?></tbody></table></div></div>
<?php page_end();
