<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';
if (current_user()) redirect('index.php');
$err = '';
if (is_post()) {
    csrf_check();
    if (($_SESSION['lock_until'] ?? 0) > time()) {
        $err = 'Too many wrong attempts. Try again in 5 minutes.';
    } else {
        $id = trim((string)($_POST['username'] ?? ''));
        $pw = (string)($_POST['password'] ?? '');
        $u = q('SELECT * FROM users WHERE username=? OR email=?', [$id, $id])->fetch();
        if ($u && password_verify($pw, $u['password'])) {
            if ($u['status'] !== 'active') {
                $err = 'This account is blocked. Contact support.';
            } else {
                session_regenerate_id(true);
                $_SESSION['uid'] = (int)$u['id'];
                unset($_SESSION['fails'], $_SESSION['lock_until']);
                redirect('index.php');
            }
        } else {
            $_SESSION['fails'] = ($_SESSION['fails'] ?? 0) + 1;
            if ($_SESSION['fails'] >= 5) { $_SESSION['lock_until'] = time() + 300; $_SESSION['fails'] = 0; }
            $err = 'Wrong username or password.';
        }
    }
}
auth_start('Login');
?>
<p class="sub" style="font-size:20px">Log in to your merchant dashboard</p>
<?php foreach (flashes() as $f): ?><div class="alert err" style="margin-bottom:14px"><?= e($f[1]) ?></div><?php endforeach; ?>
<?php if ($err): ?><div class="alert err" style="margin-bottom:14px"><?= e($err) ?></div><?php endif; ?>
<a class="gbtn" id="gbtn" href="<?= e(url('google-login.php')) ?>" style="text-decoration:none"><svg width="26" height="26" viewBox="0 0 48 48"><path fill="#EA4335" d="M24 9.5c3.5 0 6.6 1.2 9.1 3.6l6.8-6.8C35.8 2.4 30.3 0 24 0 14.6 0 6.5 5.4 2.6 13.2l7.9 6.1C12.4 13.6 17.7 9.5 24 9.5z"/><path fill="#4285F4" d="M46.1 24.5c0-1.6-.1-3.1-.4-4.5H24v9h12.4c-.5 2.9-2.2 5.3-4.6 6.9l7.1 5.5c4.3-4 6.8-9.8 6.8-16.9z"/><path fill="#FBBC05" d="M10.5 28.7a14.5 14.5 0 0 1 0-9.4l-7.9-6.1a24 24 0 0 0 0 21.6z"/><path fill="#34A853" d="M24 48c6.5 0 11.9-2.1 15.9-5.8l-7.1-5.5c-2 1.4-4.6 2.3-8.8 2.3-6.3 0-11.6-4.1-13.5-9.8l-7.9 6.1C6.5 42.6 14.6 48 24 48z"/></svg>Continue with Google</a>

<div class="or-line">or sign in with email</div>
<form method="post" class="col" autocomplete="on">
  <?= csrf_field() ?>
  <div><label for="u">Username or email</label><input class="inp" id="u" name="username" required autocomplete="username" placeholder="Your name / shop name" value="<?= e($_POST['username'] ?? '') ?>"></div>
  <div><label for="p">Password</label><div class="pw"><input class="inp" id="p" type="password" name="password" required autocomplete="current-password" placeholder="Enter your password"><button type="button" class="iconbtn" data-reveal="#p" aria-label="Show password"><?= icon('eye') ?></button></div></div>
  <button class="btn block" type="submit">Sign In &rarr;</button>
</form>
<p class="sub" style="margin:18px 0 0">Don't have an account? <a href="<?= e(url('register.php')) ?>"><b>Create one free</b></a></p>
<script>document.querySelectorAll("[data-reveal]").forEach(function(){});</script>
<?php auth_end();
