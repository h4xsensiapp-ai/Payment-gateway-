<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';
$u = require_login();
$uid = (int)$u['id'];
$colors = ['#d7263d', '#ff6a00', '#f5b400', '#12a36a', '#2563eb', '#7c3aed', '#e11d9a', '#111111'];
if (is_post()) {
    csrf_check();
    $name = trim((string)($_POST['brand_name'] ?? ''));
    $tag = trim((string)($_POST['tagline'] ?? ''));
    $col = (string)($_POST['brand_color'] ?? '');
    $logo = $u['logo'];
    $err = '';
    if ($name === '' || mb_strlen($name) > 40) $err = 'Business name is required (max 40 characters).';
    elseif (mb_strlen($tag) > 60) $err = 'Tagline can be at most 60 characters.';
    elseif (!preg_match('/^#[0-9a-fA-F]{6}$/', $col)) $err = 'Pick a valid brand colour.';
    if (!$err && !empty($_FILES['logo']['name'])) {
        $f = $_FILES['logo'];
        $ok = $f['error'] === UPLOAD_ERR_OK && is_uploaded_file($f['tmp_name']);
        $info = $ok ? @getimagesize($f['tmp_name']) : false;
        $ext = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp', 'image/gif' => 'gif'][$info['mime'] ?? ''] ?? null;
        if (!$ok || !$info || !$ext) $err = 'Upload a PNG, JPG, WEBP or GIF image.';
        elseif ($f['size'] > 10 * 1024 * 1024) $err = 'Logo must be 10 MB or smaller.';
        else {
            $new = 'logo_' . $uid . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            if (move_uploaded_file($f['tmp_name'], UPLOADS . '/' . $new)) {
                if ($logo && is_file(UPLOADS . '/' . $logo)) @unlink(UPLOADS . '/' . $logo);
                $logo = $new;
            } else $err = 'Could not save the image. Check that the uploads folder is writable.';
        }
    }
    if ($err) flash($err, 'err');
    else { q('UPDATE users SET brand_name=?, tagline=?, brand_color=?, logo=? WHERE id=?', [$name, $tag, $col, $logo, $uid]); flash('Branding saved.'); }
    redirect('branding.php');
}
$app = q('SELECT * FROM apps WHERE user_id=? AND active=1 ORDER BY id LIMIT 1', [$uid])->fetch();
$sample = upi_uri($app['upi_id'] ?? 'sample@upi', $app['payee_name'] ?? ($u['brand_name'] ?: $u['username']), 1, 'Sample QR');
$logo = $u['logo'] ? url('uploads/' . $u['logo']) : asset('logo.png');
$col = $u['brand_color'] ?: '#d7263d';
page_start($u, 'QR branding', 'brand');
?>
<div><?= eyebrow('Branding', 'palette') ?><h1>QR Branding</h1><p class="mut" style="margin-top:8px">Put your own logo in the centre of your payment QR and make it look like your brand.</p></div>
<div class="card deco" style="text-align:center"><h2 style="justify-content:flex-start"><span class="tile-h"><?= icon('eye', 22) ?></span>Live preview</h2>
  <div class="qrwrap" id="pv" style="--bc:<?= e($col) ?>"><i></i><span class="timer"><span class="tring"></span><small>EXPIRES IN</small><span id="bt5">05:00</span></span><div class="qrbox"><div id="qr"></div><span class="mid"><img id="pvlogo" src="<?= e($logo) ?>" alt=""></span></div></div>
  <h2 id="pvn"><?= e($u['brand_name'] ?: $u['username']) ?></h2><p class="mut" id="pvt"><?= e($u['tagline']) ?></p>
  <p class="mut sm" style="margin-top:6px"><?= $app ? 'Preview uses your connected UPI ID.' : 'Sample QR. Connect an app to use your real UPI.' ?></p></div>
<form class="col" method="post" enctype="multipart/form-data"><?= csrf_field() ?>
  <div class="card col deco"><h2><span class="tile-h"><?= icon('user', 22) ?></span>QR logo</h2><p class="mut sm">Sits in the centre of every payment QR. PNG, JPG, WEBP or GIF, up to 10 MB. It is cropped to a circle.</p>
    <input class="inp" type="file" name="logo" id="lg" accept="image/png,image/jpeg,image/webp,image/gif"></div>
  <div class="card col deco"><h2><span class="tile-h"><?= icon('book', 22) ?></span>Brand details</h2>
    <div><label>Business name</label><input class="inp" id="bn" name="brand_name" maxlength="40" required value="<?= e($u['brand_name'] ?: $u['username']) ?>"></div>
    <div><label>Tagline (optional)</label><input class="inp" id="bt" name="tagline" maxlength="60" value="<?= e($u['tagline']) ?>"></div>
    <div><label>Brand colour (QR corners)</label><div class="swatches">
      <?php foreach ($colors as $c): ?><label><input type="radio" name="brand_color" value="<?= $c ?>" <?= strcasecmp($col, $c) === 0 ? 'checked' : '' ?>><span style="background:<?= $c ?>"></span></label><?php endforeach; ?>
      <?php if (!in_array(strtolower($col), $colors, true)): ?><label><input type="radio" name="brand_color" value="<?= e($col) ?>" checked><span style="background:<?= e($col) ?>"></span></label><?php endif; ?>
    </div></div>
    <button class="btn or block">Save branding</button></div>
</form>
<?php
$js = '<script src="' . e(asset('qr.js')) . '"></script><script>(function(){
try{new QRCode(document.getElementById("qr"),{text:' . json_encode($sample) . ',width:240,height:240,colorDark:"#111111",colorLight:"#ffffff",correctLevel:QRCode.CorrectLevel.H})}catch(e){}
var pv=document.getElementById("pv");
document.querySelectorAll("[name=brand_color]").forEach(function(r){r.addEventListener("change",function(){pv.style.setProperty("--bc",r.value)})});
document.getElementById("bn").addEventListener("input",function(e){document.getElementById("pvn").textContent=e.target.value});
document.getElementById("bt").addEventListener("input",function(e){document.getElementById("pvt").textContent=e.target.value});
document.getElementById("lg").addEventListener("change",function(e){var f=e.target.files[0];if(f){document.getElementById("pvlogo").src=URL.createObjectURL(f)}});
var c=300;setInterval(function(){c=c<=0?300:c-1;var m=Math.floor(c/60),s=c%60;document.getElementById("bt5").textContent="0"+m+":"+(s<10?"0":"")+s},1000);
})();</script>';
page_end($js);
