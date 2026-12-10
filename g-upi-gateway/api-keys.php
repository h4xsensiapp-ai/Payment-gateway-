<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';
$u = require_login();
$premium = is_premium($u);
if (is_post() && $premium) {
    csrf_check();
    if (($_POST['action'] ?? '') === 'regen') {
        q('UPDATE users SET api_key=? WHERE id=?', [bin2hex(random_bytes(16)), $u['id']]);
        flash('New secret key generated. The old key stopped working.');
    }
    redirect('api-keys.php');
}
page_start($u, 'API keys', 'keys');
?>
<div><?= eyebrow('Your API keys', 'key', true) ?><h1>API keys</h1><p class="mut" style="margin-top:8px">Use your secret key to create orders from your own server.</p></div>
<?php if (!$premium) { premium_gate('Your API key and the payment API need an active Premium plan.'); page_end(); exit; } ?>
<div class="card col">
  <div><label>Base URL</label><div class="copyrow"><code id="bu"><?= e(rtrim(abs_url(''), '/')) ?></code><button class="btn sm" data-copy="#bu">Copy</button></div></div>
  <div><label>Your secret key</label><div class="copyrow"><code id="sk" data-full="<?= e($u['api_key']) ?>"><?= str_repeat('•', 32) ?></code><button class="btn ghost sm" data-reveal="#sk">Show</button><button class="btn sm" data-copy="#sk">Copy</button></div></div>
  <div class="alert warn"><?= icon('alert') ?><div>Never put this key in front-end JavaScript or share it. Create orders only from your server.</div></div>
  <form method="post" data-confirm="Generate a new key? Your old key will stop working immediately."><?= csrf_field() ?><input type="hidden" name="action" value="regen"><button class="btn dng block">Generate new key</button></form>
  <a class="btn ghost" href="<?= e(url('api-docs.php')) ?>">Open API docs</a>
</div>
<?php page_end();
