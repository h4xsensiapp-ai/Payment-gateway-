<?php
function icon(string $n, int $s = 20): string {
    static $p = [
        'home' => '<path d="M3 10.5 12 3l9 7.5V21H3z"/><path d="M9 21v-7h6v7"/>',
        'list' => '<path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>',
        'link' => '<path d="M10 13a5 5 0 0 0 7 0l3-3a5 5 0 0 0-7-7l-1 1"/><path d="M14 11a5 5 0 0 0-7 0l-3 3a5 5 0 0 0 7 7l1-1"/>',
        'plug' => '<path d="M9 2v6M15 2v6M6 8h12v4a6 6 0 0 1-12 0zM12 18v4"/>',
        'palette' => '<circle cx="12" cy="12" r="9"/><circle cx="8" cy="10" r="1"/><circle cx="12" cy="7" r="1"/><circle cx="16" cy="10" r="1"/>',
        'key' => '<circle cx="8" cy="15" r="4"/><path d="M11 12l9-9M16 7l3 3"/>',
        'webhook' => '<path d="M3 12h5l2-7 4 14 2-7h5"/>',
        'book' => '<path d="M4 4h12a4 4 0 0 1 4 4v12H8a4 4 0 0 1-4-4z"/><path d="M4 16a4 4 0 0 1 4-4h12"/>',
        'crown' => '<path d="M3 8l4 4 5-7 5 7 4-4-2 11H5z"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
        'users' => '<circle cx="9" cy="8" r="3.5"/><path d="M2 20a7 7 0 0 1 14 0M17 5a3.5 3.5 0 0 1 0 7M22 20a7 7 0 0 0-4-6"/>',
        'shield' => '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/><path d="M9 12l2 2 4-4"/>',
        'logout' => '<path d="M9 4H5v16h4M16 8l4 4-4 4M20 12H9"/>',
        'menu' => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'moon' => '<path d="M20 14.5A8 8 0 0 1 9.5 4 8 8 0 1 0 20 14.5z"/>',
        'sliders' => '<path d="M4 6h8M18 6h2M4 12h2M12 12h8M4 18h10M20 18h0"/><circle cx="15" cy="6" r="2"/><circle cx="9" cy="12" r="2"/><circle cx="17" cy="18" r="2"/>',
        'check' => '<path d="M5 12l5 5L20 7"/>', 'x' => '<path d="M6 6l12 12M18 6L6 18"/>',
        'send' => '<path d="M21 3L3 11l7 3 3 7z"/><path d="M10 14l11-11"/>', 'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'inbox' => '<path d="M3 13l3-8h12l3 8v6H3z"/><path d="M3 13h5l1 3h6l1-3h5"/>', 'download' => '<path d="M12 3v12M7 10l5 5 5-5M4 20h16"/>',
        'tg' => '<path d="M21.5 4.5 2.8 11.7c-.8.3-.8 1.4 0 1.7l4.6 1.5 1.8 5.5c.2.6 1 .8 1.4.3l2.6-2.5 4.9 3.6c.6.4 1.3.1 1.5-.6L23 5.6c.2-.8-.6-1.4-1.5-1.1z" fill="currentColor" stroke="none"/>',
        'eye' => '<path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
        'bell' => '<path d="M6 9a6 6 0 0 1 12 0c0 6 2 7 2 7H4s2-1 2-7"/><path d="M10 20a2 2 0 0 0 4 0"/>',
        'alert' => '<path d="M12 3l10 18H2z"/><path d="M12 10v5M12 18h.01"/>', 'receipt' => '<path d="M6 3h12v18l-3-2-3 2-3-2-3 2z"/><path d="M9 8h6M9 12h6"/>',
    ];
    return '<svg class="ic" width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($p[$n] ?? '') . '</svg>';
}
function eyebrow(string $t, string $ic, bool $gold = false): string { return '<span class="eyebrow' . ($gold ? ' gold' : '') . '">' . icon($ic, 18) . e($t) . '</span>'; }
function asset(string $f): string { $m = @filemtime(ROOT . '/assets/' . $f) ?: 1; return url('assets/' . $f) . '?v=' . $m; }
function html_head(string $title, string $extra = ''): void {
    $site = setting('site_name', SITE_DEFAULT);
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#d7263d">';
    echo '<title>' . e($title) . ' - ' . e($site) . '</title>';
    echo '<link rel="icon" href="' . e(asset('favicon.png')) . '"><link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>';
    echo '<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">';
    echo '<link rel="stylesheet" href="' . e(asset('style.css')) . '">';
    echo '<script>try{var t=localStorage.getItem("theme");if(t)document.documentElement.setAttribute("data-theme",t)}catch(e){}</script>' . $extra . '</head>';
}
function page_start(array $u, string $title, string $active = '', string $area = 'user'): void {
    $site = setting('site_name', SITE_DEFAULT);
    $user_nav = [['home', 'Dashboard', 'dashboard.php', 'home'], ['tx', 'Transactions', 'transactions.php', 'list'], ['links', 'Payment links & QR', 'payment-links.php', 'link'],
        ['apps', 'Connect apps', 'connect-apps.php', 'plug'], ['brand', 'QR branding', 'branding.php', 'palette'], ['keys', 'API keys', 'api-keys.php', 'key'],
        ['hook', 'Webhook', 'webhook.php', 'webhook'], ['docs', 'API docs', 'api-docs.php', 'book'], ['premium', 'Premium', 'premium.php', 'crown'], ['profile', 'My profile', 'profile.php', 'user']];
    $admin_nav = [['a_home', 'Overview', 'admin/index.php', 'shield'], ['a_users', 'Users', 'admin/users.php', 'users'], ['a_req', 'Premium requests', 'admin/requests.php', 'crown'],
        ['a_orders', 'All orders', 'admin/orders.php', 'list'], ['a_plans', 'Plans', 'admin/plans.php', 'sliders'], ['a_set', 'Site settings', 'admin/settings.php', 'sliders']];
    html_head($title);
    echo '<body><div class="bgfx"><i></i><i></i></div><header class="hdr"><a class="brand" href="' . e(url($area === 'admin' ? 'admin/index.php' : 'dashboard.php')) . '"><img src="' . e(asset('logo.png')) . '" alt=""><span>' . e($site) . ($area === 'admin' ? ' · Admin' : '') . '</span></a>';
    $nt = q('SELECT amount,app,created_at FROM payments WHERE user_id=? ORDER BY id DESC LIMIT 5', [(int)$u['id']])->fetchAll();
    echo '<div class="bellw"><button class="iconbtn" data-bell aria-label="Notifications">' . icon('bell') . ($nt ? '<span class="bdot"></span>' : '') . '</button><div class="notif" id="notif"><b>Notifications</b>';
    if (!$nt) echo '<p class="mut sm" style="margin-top:8px">No new notifications.</p>';
    foreach ($nt as $n) echo '<div class="nrow"><span class="tile g" style="width:34px;height:34px;border-radius:11px">' . icon('check', 18) . '</span><div><b>' . e(money($n['amount'])) . ' received</b><div class="mut sm">' . e($n['app'] ?: 'UPI') . ' · ' . e(date('d M, h:i A', (int)$n['created_at'])) . '</div></div></div>';
    echo '</div></div>';
    echo '<button class="iconbtn" data-theme-toggle aria-label="Toggle dark mode">' . icon('moon') . '</button>';
    echo '<button class="iconbtn bx" data-menu aria-label="Menu">' . icon('menu') . '</button></header>';
    echo '<div class="drawer" id="drawer"><div class="bd" data-menu></div><nav><div class="who"><b>' . e($u['username']) . '</b><div class="mut sm">' . e($u['email']) . '</div><div style="margin-top:8px">' .
        ($u['role'] === 'admin' ? '<span class="tag active">Admin</span>' : (is_premium($u) ? '<span class="tag active">Premium until ' . date('d M Y', (int)$u['premium_until']) . '</span>' : '<span class="tag">Free plan</span>')) . '</div></div>';
    foreach (($area === 'admin' ? $admin_nav : $user_nav) as $n) {
        echo '<a href="' . e(url($n[2])) . '" class="' . ($active === $n[0] ? 'on' : '') . '">' . icon($n[3]) . e($n[1]) . '</a>';
    }
    echo '<div class="sep"></div>';
    if ($u['role'] === 'admin') echo $area === 'admin' ? '<a href="' . e(url('dashboard.php')) . '">' . icon('home') . 'Merchant view</a>' : '<a href="' . e(url('admin/index.php')) . '">' . icon('shield') . 'Admin panel</a>';
    echo '<a href="' . e(url('logout.php')) . '">' . icon('logout') . 'Log out</a></nav></div><main>';
    foreach (flashes() as $f) echo '<div class="alert ' . ($f[0] === 'ok' ? 'ok' : ($f[0] === 'warn' ? 'warn' : 'err')) . '">' . e($f[1]) . '</div>';
}
function page_end(string $scripts = ''): void {
    $site = setting('site_name', SITE_DEFAULT);
    echo '</main><footer class="foot"><div class="in"><a class="brand" href="' . e(url()) . '"><img src="' . e(asset('logo.png')) . '" alt="" style="width:34px;height:34px"><span>' . e($site) . '</span></a>';
    echo '<p class="mut mono sm" style="margin-top:10px">' . e(setting('site_tagline')) . '</p><div class="soc">';
    $svg = [
        'support_telegram' => '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="12" fill="#229ed9"/><path d="M17.6 7.2 5.8 11.8c-.5.2-.5.6 0 .8l3 .9 1.1 3.4c.1.4.6.5.9.2l1.7-1.5 3.1 2.3c.4.3.9.1 1-.4l2-9.8c.1-.5-.3-.8-.8-.6z" fill="#fff"/></svg>',
        'social_youtube' => '<svg viewBox="0 0 24 24"><rect x="1" y="5" width="22" height="14" rx="4" fill="#ff0000"/><path d="M10 9l5 3-5 3z" fill="#fff"/></svg>',
        'social_instagram' => '<svg viewBox="0 0 24 24"><defs><linearGradient id="ig" x1="0" y1="1" x2="1" y2="0"><stop offset="0" stop-color="#fdc468"/><stop offset=".5" stop-color="#df4996"/><stop offset="1" stop-color="#4f5bd5"/></linearGradient></defs><rect x="2" y="2" width="20" height="20" rx="6" fill="none" stroke="url(#ig)" stroke-width="2"/><circle cx="12" cy="12" r="4.5" fill="none" stroke="url(#ig)" stroke-width="2"/><circle cx="17.5" cy="6.5" r="1.3" fill="#df4996"/></svg>',
        'social_whatsapp' => '<svg viewBox="0 0 24 24"><path d="M12 2a10 10 0 0 0-8.6 15L2 22l5.1-1.3A10 10 0 1 0 12 2z" fill="none" stroke="#25d366" stroke-width="2"/><path d="M8.5 7.5c-.5 1-.3 2.5 1 4.2 1.3 1.7 2.8 2.7 4.3 3 .8.1 1.6-.5 1.8-1.2l-1.8-1-.8.7c-1-.4-2-1.3-2.5-2.3l.7-.8-1-1.8c-.7 0-1.4.5-1.7 1.2z" fill="#25d366"/></svg>'];
    foreach (['support_telegram' => 'Telegram', 'social_youtube' => 'YouTube', 'social_instagram' => 'Instagram', 'social_whatsapp' => 'WhatsApp'] as $k => $l) {
        $v = setting($k); if ($v !== '') echo '<a href="' . e($v) . '" target="_blank" rel="noopener" aria-label="' . $l . '">' . $svg[$k] . '</a>';
    }
    echo '</div></div></footer>';
    $tg = setting('support_telegram');
    if ($tg !== '') echo '<a class="fab" href="' . e($tg) . '" target="_blank" rel="noopener" aria-label="Support on Telegram">' . icon('tg', 32) . '</a>';
    echo '<script src="' . e(asset('app.js')) . '"></script>' . $scripts . '</body></html>';
}
function auth_start(string $title): void {
    html_head($title);
    echo '<body><div class="auth"><i class="orb o1"></i><i class="orb o2"></i><i class="orb o3"></i><div class="box"><img class="logo" src="' . e(asset('logo.png')) . '" alt=""><h1>' . e(setting('site_name', SITE_DEFAULT)) . '</h1>';
}
function auth_end(): void { echo '</div></div><script src="' . e(asset('app.js')) . '"></script></body></html>'; }
function premium_gate(string $text): void {
    echo '<div class="premium-gate"><div class="row" style="align-items:flex-start;gap:18px"><span class="gt">' . icon('crown', 32) . '</span><div><h2>Premium Required. Buy Premium Now - ' . e(setting('site_name', SITE_DEFAULT)) . ' (menu &gt; Premium).</h2><p style="margin-top:8px">' . e($text) .
        ' This page opens again as soon as your Premium is active. Nothing you saved is deleted.</p></div></div><a class="btn or block" style="margin-top:18px" href="' . e(url('premium.php')) . '">Buy Premium Now</a></div>';
}
function need_app_notice(): void {
    echo '<div class="alert warn">' . icon('alert') . '<div>No app is connected yet. <a href="' . e(url('connect-apps.php')) . '"><b>Connect an app</b></a> first.</div></div>';
}
