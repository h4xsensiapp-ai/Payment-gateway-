<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';
$u = require_login();
expire_orders();
$uid = (int)$u['id'];
$total = (float)q("SELECT COALESCE(SUM(amount),0) FROM orders WHERE user_id=? AND status='success'", [$uid])->fetchColumn();
$today = (float)q("SELECT COALESCE(SUM(amount),0) FROM orders WHERE user_id=? AND status='success' AND paid_at>=?", [$uid, strtotime('today')])->fetchColumn();
$cnt = ['success' => 0, 'pending' => 0, 'failed' => 0];
foreach (q('SELECT status,COUNT(*) c FROM orders WHERE user_id=? GROUP BY status', [$uid])->fetchAll() as $r) {
    $k = $r['status'] === 'expired' ? 'failed' : $r['status'];
    $cnt[$k] = ($cnt[$k] ?? 0) + (int)$r['c'];
}
$all = array_sum($cnt);
$todayReq = (int)q('SELECT COUNT(*) FROM orders WHERE user_id=? AND created_at>=?', [$uid, strtotime('today')])->fetchColumn();
$rate = $all ? (int)round($cnt['success'] * 100 / $all) : 0;
$start = strtotime('today -89 days');
$days = [];
for ($i = 0; $i < 90; $i++) $days[date('Y-m-d', strtotime("+$i day", $start))] = ['a' => 0.0, 'c' => 0];
foreach (q("SELECT paid_at,amount FROM orders WHERE user_id=? AND status='success' AND paid_at>=?", [$uid, $start])->fetchAll() as $r) {
    $d = date('Y-m-d', (int)$r['paid_at']);
    if (isset($days[$d])) { $days[$d]['a'] += (float)$r['amount']; $days[$d]['c']++; }
}
$series = [];
foreach ($days as $d => $v) $series[] = ['d' => $d, 'a' => round($v['a'], 2), 'c' => $v['c']];
$last7 = array_slice($series, -7);
$sum7 = array_sum(array_column($last7, 'a'));
$max7 = max(1, max(array_column($last7, 'a')));
$h = (int)date('G');
$greet = $h < 12 ? 'Good morning' : ($h < 17 ? 'Good afternoon' : 'Good evening');
$video = setting('guide_video');
page_start($u, 'Dashboard', 'home');
?>
<div><h1><?= e($greet) ?>, <span style="color:var(--red)"><?= e($u['username']) ?></span></h1><p class="mut" style="margin-top:8px">Here's what's happening with your API today.</p></div>
<?php if (!is_premium($u)): ?><div class="alert warn"><?= icon('crown') ?><div>You're on the free plan. <a href="<?= e(url('premium.php')) ?>"><b>Go Premium</b></a> to connect an app and take payments.</div></div><?php endif; ?>

<section class="hero">
  <div class="row between wrap"><span class="lbl"><span class="tile"><?= icon('receipt', 22) ?></span>Total revenue</span><span class="pill" style="color:#6ff0b6">+<?= e(money($today)) ?> today</span></div>
  <div class="big" style="margin-top:14px" data-count="<?= (float)$total ?>" data-money="1"><?= e(money($total)) ?></div>
  <p style="opacity:.8;margin-top:4px">Last 7 days · <b><?= e(money($sum7)) ?></b></p>
  <div class="bars" aria-hidden="true">
    <?php foreach ($last7 as $s): $hh = $s['a'] > 0 ? max(6, (int)round($s['a'] / $max7 * 80)) : 3; ?>
      <div><i style="height:<?= $hh ?>%;<?= $s['a'] > 0 ? '' : 'opacity:.35' ?>"></i><span><?= e(date('D', strtotime($s['d']))) ?></span></div>
    <?php endforeach; ?>
  </div>
</section>

<section class="hero green">
  <div class="row">
    <div class="ring" style="--p:<?= $rate ?>"><b><?= $rate ?>%</b></div>
    <div><span class="lbl">Total requests</span><div class="big"><?= $all ?></div><p style="opacity:.8"><?= $todayReq ?> today · success rate</p></div>
  </div>
  <div class="grid3" style="margin-top:18px;font-weight:600;font-size:13px">
    <span><span style="color:#2ad28c">●</span> Success <?= $cnt['success'] ?></span><span><span style="color:#f5b73a">●</span> Pending <?= $cnt['pending'] ?></span><span><span style="color:#ff5468">●</span> Failed <?= $cnt['failed'] ?></span>
  </div>
  <div class="col" style="margin-top:14px">
    <div class="mini"><span class="tile g"><?= icon('check', 24) ?></span><div style="flex:1;margin-left:14px"><b>Successful</b><div class="sm" style="opacity:.75"><?= $rate ?>% success rate</div></div><b style="font-size:26px;color:#2ad28c"><?= $cnt['success'] ?></b></div>
    <div class="mini"><span class="tile o"><?= icon('alert', 24) ?></span><div style="flex:1;margin-left:14px"><b>Failed / Pending</b><div class="sm" style="opacity:.75"><?= $cnt['pending'] ?> pending · <?= $cnt['failed'] ?> failed</div></div><b style="font-size:26px;color:#ffa24a"><?= $cnt['pending'] + $cnt['failed'] ?></b></div>
  </div>
</section>

<?php if ($video !== ''): ?>
<section class="card" id="guide"><div class="row between"><div><h2>Quick setup guide</h2><p class="mut sm" style="margin-top:4px">Step-by-step video for setting up your gateway.</p></div><button class="iconbtn bx" data-dismiss="#guide" aria-label="Hide"><?= icon('x') ?></button></div>
<a class="btn block" style="margin-top:14px" href="<?= e($video) ?>" target="_blank" rel="noopener">Watch on YouTube</a></section>
<?php endif; ?>

<section class="card">
  <div class="col">
    <div><span class="cap">Payment analytics</span><h2 style="margin-top:4px">Received amount</h2></div>
    <div class="row wrap">
      <div class="tabs red" data-tabs="#analytics"><button class="on" data-tab="a">Amount</button><button data-tab="c">Count</button></div>
      <div class="tabs red" data-tabs="#analytics2"><button data-tab="7">7D</button><button class="on" data-tab="30">30D</button><button data-tab="90">90D</button></div>
    </div>
    <div class="kpi"><div class="t" id="tl">TOTAL · 30 DAYS</div><div class="n" id="tv">₹0</div><div class="sm mut" id="tc"></div></div>
    <div class="grid2"><div class="kpi"><div class="t">Daily average</div><div class="n" id="av">₹0</div></div><div class="kpi"><div class="t">Best day</div><div class="n" id="bd">—</div><div class="sm mut" id="bs">No payments yet</div></div></div>
    <div class="chartwrap"><svg class="chart" id="chart"></svg><div id="nopay" class="nopay" hidden>No successful payments in this period yet</div><div id="tip" class="tip" hidden></div></div>
    <div id="analytics" hidden></div><div id="analytics2" hidden></div>
  </div>
</section>
<?php
$js = '<script>(function(){var S=' . json_encode($series) . ';var m="a",r=30;
function fm(n){return "₹"+(Math.round(n*100)/100).toLocaleString("en-IN")}
var cur=null,G=null;
function nice(v){if(v<=0)return 4;var p=Math.pow(10,Math.floor(Math.log10(v))),n=v/p,s=n<=1?1:n<=2?2:n<=5?5:10;return s*p}
function fv(n){return m==="a"?fm(n):(n%1?n.toFixed(1):String(n))}
function dl(s){return new Date(s+"T00:00:00").toLocaleDateString("en-IN",{day:"numeric",month:"short"})}
function draw(){if(!cur)return;var d=cur.d,key=cur.key,el=document.getElementById("chart"),W=el.clientWidth||340,H=220,pl=46,pr=12,pt=12,pb=28,iw=W-pl-pr,ih=H-pt-pb,top=nice(cur.mx),n=d.length,out="",i,px=[],py=[];
el.setAttribute("viewBox","0 0 "+W+" "+H);el.setAttribute("height",H);
out+="<defs><linearGradient id=ga x1=0 y1=0 x2=0 y2=1 ><stop offset=0 stop-color=#ff3b55 stop-opacity=0.45 ></stop><stop offset=1 stop-color=#ff3b55 stop-opacity=0 ></stop></linearGradient></defs>";
for(i=0;i<=4;i++){var y=pt+ih-ih*i/4;out+="<line class=grid x1="+pl+" x2="+(W-pr)+" y1="+y+" y2="+y+" ></line><text x="+(pl-8)+" y="+(y+4)+" text-anchor=end>"+(m==="a"?"₹":"")+(Math.round(top*i/4*10)/10)+"</text>"}
for(i=0;i<n;i++){px.push(pl+(n>1?i*iw/(n-1):iw/2));py.push(pt+ih-(d[i][key]/top)*ih)}
var p="M"+px[0]+" "+py[0];for(i=1;i<n;i++){var mx2=(px[i-1]+px[i])/2;p+=" C"+mx2+" "+py[i-1]+" "+mx2+" "+py[i]+" "+px[i]+" "+py[i]}
out+="<path d=\""+p+" L"+px[n-1]+" "+(pt+ih)+" L"+px[0]+" "+(pt+ih)+" Z\" fill=url(#ga) class=ca ></path>";
out+="<path d=\""+p+"\" class=cl pathLength=1 ></path>";
var st=Math.ceil(n/5);for(i=0;i<n;i+=st){out+="<text x="+px[i]+" y="+(H-8)+" text-anchor="+(i===0?"start":"middle")+">"+dl(d[i].d)+"</text>"}
out+="<line id=cx class=cx y1="+pt+" y2="+(pt+ih)+" x1=0 x2=0 style=display:none ></line><circle id=cd class=cd r=5 cx=0 cy=0 style=display:none ></circle>";
el.innerHTML=out;G={px:px,py:py,W:W,pt:pt,ih:ih};
document.getElementById("nopay").hidden=cur.mx>0;document.getElementById("tip").hidden=true}
function pick(ev){if(!cur||!G)return;var el=document.getElementById("chart"),r=el.getBoundingClientRect(),x=ev.clientX-r.left,b=0,bd=1e9,i;
for(i=0;i<G.px.length;i++){var dd=Math.abs(G.px[i]-x);if(dd<bd){bd=dd;b=i}}
var cx=document.getElementById("cx"),cd=document.getElementById("cd"),tp=document.getElementById("tip"),v=cur.d[b];
cx.setAttribute("x1",G.px[b]);cx.setAttribute("x2",G.px[b]);cx.style.display="";cd.setAttribute("cx",G.px[b]);cd.setAttribute("cy",G.py[b]);cd.style.display="";
tp.hidden=false;tp.textContent=dl(v.d)+" · "+fv(v[cur.key]);var tw=tp.offsetWidth,lx=Math.min(Math.max(G.px[b]-tw/2,0),G.W-tw);tp.style.left=lx+"px";tp.style.top=Math.max(G.py[b]-44,0)+"px"}
(function(){var el=document.getElementById("chart");el.addEventListener("pointerdown",pick);el.addEventListener("pointermove",pick);window.addEventListener("resize",draw)})();
function render(){var d=S.slice(-r),prev=S.length>=2*r?S.slice(-2*r,-r):null;
var key=m,tot=d.reduce(function(a,x){return a+x[key]},0);
document.getElementById("tl").textContent="TOTAL · "+r+" DAYS";
document.getElementById("tv").textContent=m==="a"?fm(tot):tot+" payments";
var tc=document.getElementById("tc");
if(prev){var p=prev.reduce(function(a,x){return a+x[key]},0);var ch=p?((tot-p)/p*100):(tot?100:0);tc.className="sm up";tc.textContent=(ch>=0?"▲ ":"▼ ")+Math.abs(ch).toFixed(1)+"% vs previous "+r+" days"}else{tc.textContent=""}
var avg=tot/r;document.getElementById("av").textContent=m==="a"?fm(avg):(Math.round(avg*10)/10)+"";
var b=d.reduce(function(a,x){return x[key]>a[key]?x:a},d[0]);
if(b[key]>0){document.getElementById("bd").textContent=m==="a"?fm(b.a):b.c+"";document.getElementById("bs").textContent=new Date(b.d+"T00:00:00").toLocaleDateString("en-IN",{day:"numeric",month:"short"})}else{document.getElementById("bd").textContent="—";document.getElementById("bs").textContent="No payments yet"}
var mx=Math.max.apply(null,d.map(function(x){return x[key]}))||0;cur={d:d,key:key,mx:mx};draw()}
document.querySelectorAll("[data-tabs=\"#analytics\"] [data-tab]").forEach(function(b){b.addEventListener("click",function(){m=b.dataset.tab;render()})});
document.querySelectorAll("[data-tabs=\"#analytics2\"] [data-tab]").forEach(function(b){b.addEventListener("click",function(){r=+b.dataset.tab;render()})});
render()})();</script>';
page_end($js);
