<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';
expire_orders();
$o = q('SELECT * FROM orders WHERE order_id=?', [(string)($_GET['o'] ?? '')])->fetch();
if (!$o) { http_response_code(404); html_head('Not found'); echo '<body><div class="pay"><div class="paybox"><h2>Payment link not found</h2><p class="mut" style="margin-top:8px">Check the link and try again.</p></div></div></body></html>'; exit; }
$m = q('SELECT * FROM users WHERE id=?', [$o['user_id']])->fetch();
$app = q('SELECT * FROM apps WHERE id=?', [$o['app_id']])->fetch();
$embed = isset($_GET['embed']);
$color = preg_match('/^#[0-9a-fA-F]{6}$/', (string)$m['brand_color']) ? $m['brand_color'] : '#d7263d';
$brand = $m['brand_name'] ?: $m['username'];
$logo = $m['logo'] ? url('uploads/' . $m['logo']) : asset('logo.png');
$upi = $app ? upi_uri($app['upi_id'], $app['payee_name'], (float)$o['amount'], $o['note'] ?: ('Order ' . $o['order_id']), $o['order_id']) : '';
html_head('Pay ' . money($o['amount']), '<style>body{--bc:' . e($color) . '}.timer{background:#111}.btn{background:' . e($color) . '}</style>');
?>
<body><div class="pay" id="app" data-o="<?= e($o['order_id']) ?>" data-left="<?= max(0, (int)$o['expires_at'] - time()) ?>" data-status="<?= e($o['status']) ?>" data-redirect="<?= e($o['status'] === 'success' ? (string)$o['redirect_url'] : '') ?>">
<div class="paybox">
  <?php if (!$embed): ?><img class="logo-c" src="<?= e($logo) ?>" alt="" style="--bc:<?= e($color) ?>"><h2 style="margin-top:10px"><?= e($brand) ?></h2><p class="mut sm"><?= e($m['tagline'] ?? '') ?></p><?php endif; ?>
  <div class="big" style="margin:14px 0 2px"><?= e(money($o['amount'], false)) ?></div>
  <p class="mut sm mono"><?= e($o['order_id']) ?><?= $o['note'] ? ' · ' . e($o['note']) : '' ?></p>

  <div id="st-pending" hidden>
    <div class="qrwrap" style="--bc:<?= e($color) ?>"><i></i><span class="timer"><span class="tring"></span><small>EXPIRES IN</small><span id="t">--:--</span></span><div class="qrbox"><div id="qr"></div><span class="mid"><img src="<?= e($logo) ?>" alt=""></span></div></div>
    <p class="mut sm" style="margin-top:12px">Scan with any UPI app, or tap below on your phone.</p>
    <a class="btn block" style="margin-top:12px" href="<?= e($upi) ?>">Pay with UPI app</a>
    <p class="mut sm" style="margin-top:10px">Waiting for payment… this page updates by itself.</p>
  </div>
  <div id="st-success" class="state" hidden><div class="big-ic" style="background:var(--ok)"><?= icon('check', 44) ?></div><h2>Payment received</h2><p class="mut" style="margin-top:6px">Thank you, <?= e($brand) ?> has been paid.</p></div>
  <div id="st-dead" class="state" hidden><div class="big-ic" style="background:#b3121f"><?= icon('x', 44) ?></div><h2 id="deadmsg">Link expired</h2><p class="mut" style="margin-top:6px">Please ask <?= e($brand) ?> for a new payment link. If you already paid, keep your UTR and contact them.</p></div>
</div>
<?php if (!$embed): ?><p class="mut sm" style="text-align:center;margin-top:14px">Secured by <?= e(setting('site_name')) ?></p><?php endif; ?>
</div>
<script src="<?= e(asset('qr.js')) ?>"></script>
<script>
(function(){
var A=document.getElementById('app'),oid=A.dataset.o,left=+A.dataset.left,st=A.dataset.status,upi=<?= json_encode($upi) ?>,done=false;
function show(k){['pending','success','dead'].forEach(function(x){document.getElementById('st-'+x).hidden=(x!==k)})}
function apply(s,redir){
  if(s==='pending'){show('pending')}
  else if(s==='success'){done=true;show('success');var r=redir||A.dataset.redirect;if(r){setTimeout(function(){location.href=r},2500)}}
  else{done=true;document.getElementById('deadmsg').textContent=s==='failed'?'Payment cancelled':'Link expired';show('dead')}
}
apply(st);
if(st==='pending'&&upi){try{new QRCode(document.getElementById('qr'),{text:upi,width:240,height:240,colorDark:'#111111',colorLight:'#ffffff',correctLevel:QRCode.CorrectLevel.H})}catch(e){document.getElementById('qr').textContent='QR unavailable'}}
function tick(){if(done)return;var m=Math.floor(left/60),s=left%60;document.getElementById('t').textContent=(m<10?'0':'')+m+':'+(s<10?'0':'')+s;if(left<=0){poll();return}left--}
function poll(){if(done)return;fetch('<?= e(url('status.php')) ?>?o='+encodeURIComponent(oid),{cache:'no-store'}).then(function(r){return r.json()}).then(function(d){if(d.status){if(d.status!=='pending'){apply(d.status,d.redirect)}else{left=d.left}}}).catch(function(){})}
if(st==='pending'){tick();setInterval(tick,1000);setInterval(poll,4000)}
})();
</script></body></html>
