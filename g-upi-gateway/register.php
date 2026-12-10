<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';
if (current_user()) redirect('index.php');
$err = '';
if (is_post()) {
    csrf_check();
    $un = trim((string)($_POST['username'] ?? ''));
    $em = strtolower(trim((string)($_POST['email'] ?? '')));
    $pw = (string)($_POST['password'] ?? '');
    $pw2 = (string)($_POST['password2'] ?? '');
    if (!preg_match('/^[A-Za-z0-9 ._-]{3,30}$/', $un)) $err = 'Username must be 3-30 characters: letters, numbers, space, dot, dash or underscore.';
    elseif (!filter_var($em, FILTER_VALIDATE_EMAIL)) $err = 'Enter a valid email address.';
    elseif (strlen($pw) < 6) $err = 'Password must be at least 6 characters.';
    elseif ($pw !== $pw2) $err = 'Passwords do not match.';
    elseif (q('SELECT 1 FROM users WHERE username=? OR email=?', [$un, $em])->fetch()) $err = 'That username or email is already registered.';
    else {
        q('INSERT INTO users(username,email,password,api_key,brand_name,created_at) VALUES(?,?,?,?,?,?)', [$un, $em, password_hash($pw, PASSWORD_DEFAULT), bin2hex(random_bytes(16)), $un, time()]);
        session_regenerate_id(true);
        $_SESSION['uid'] = (int)db()->lastInsertId();
        redirect('dashboard.php');
    }
}
auth_start('Create account');
?>
<p class="sub">Create your merchant account</p>
<?php if ($err): ?><div class="alert err" style="margin-bottom:14px"><?= e($err) ?></div><?php endif; ?>
<form method="post" class="col">
  <?= csrf_field() ?>
  <div><label for="u">Username</label><input class="inp" id="u" name="username" required maxlength="30" placeholder="Your name / shop name" value="<?= e($_POST['username'] ?? '') ?>"></div>
  <div><label for="e">Email</label><input class="inp" id="e" type="email" name="email" required placeholder="you@gmail.com" value="<?= e($_POST['email'] ?? '') ?>"></div>
  <div><label for="p">Password</label><div class="pw"><input class="inp" id="p" type="password" name="password" required minlength="6" autocomplete="new-password" placeholder="Create a password"><button type="button" class="iconbtn" data-reveal="#p" aria-label="Show password"><?= icon('eye') ?></button></div></div>
  <div><label for="p2">Confirm password</label><div class="pw"><input class="inp" id="p2" type="password" name="password2" required minlength="6" autocomplete="new-password" placeholder="Repeat password"><button type="button" class="iconbtn" data-reveal="#p2" aria-label="Show password"><?= icon('eye') ?></button></div></div>
  <button class="btn block" type="submit">Create account</button>
</form>
<p class="sub" style="margin:18px 0 0">Already registered? <a href="<?= e(url('login.php')) ?>"><b>Sign in</b></a></p>
<?php auth_end();
