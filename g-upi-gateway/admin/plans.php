<?php
require dirname(__DIR__) . '/inc/bootstrap.php';
require dirname(__DIR__) . '/inc/layout.php';
$me = require_admin();
if (is_post()) {
    csrf_check();
    $a = $_POST['action'] ?? '';
    $name = trim((string)($_POST['name'] ?? '')); $price = (float)($_POST['price'] ?? 0); $days = (int)($_POST['days'] ?? 0); $feat = trim((string)($_POST['features'] ?? ''));
    if ($a === 'delete') { q('DELETE FROM plans WHERE id=?', [(int)$_POST['id']]); flash('Plan deleted.'); }
    elseif ($name === '' || $price <= 0 || $days < 1) flash('Enter a name, a price above 0 and at least 1 day.', 'err');
    elseif ($a === 'add') { q('INSERT INTO plans(name,price,days,features) VALUES(?,?,?,?)', [$name, $price, $days, $feat]); flash('Plan added.'); }
    elseif ($a === 'save') { q('UPDATE plans SET name=?,price=?,days=?,features=?,active=? WHERE id=?', [$name, $price, $days, $feat, isset($_POST['active']) ? 1 : 0, (int)$_POST['id']]); flash('Plan saved.'); }
    redirect('admin/plans.php');
}
$plans = q('SELECT * FROM plans ORDER BY price')->fetchAll();
page_start($me, 'Plans', 'a_plans', 'admin');
?>
<div><h1>Plans</h1><p class="mut" style="margin-top:8px">Features: one per line.</p></div>
<?php foreach ($plans as $p): ?>
<form method="post" class="card col"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
  <div class="grid2"><div><label>Name</label><input class="inp" name="name" value="<?= e($p['name']) ?>"></div><div><label>Price (₹)</label><input class="inp" type="number" step="0.01" name="price" value="<?= e($p['price']) ?>"></div></div>
  <div><label>Days</label><input class="inp" type="number" name="days" value="<?= (int)$p['days'] ?>"></div>
  <div><label>Features</label><textarea class="inp" name="features" rows="4"><?= e($p['features']) ?></textarea></div>
  <label style="text-transform:none;letter-spacing:0;font-size:15px;color:var(--ink)"><input type="checkbox" name="active" <?= $p['active'] ? 'checked' : '' ?>> Visible to users</label>
  <div class="row"><button class="btn" name="action" value="save">Save</button><button class="btn dng" name="action" value="delete" onclick="return confirm('Delete this plan?')">Delete</button></div></form>
<?php endforeach; ?>
<form method="post" class="card col"><?= csrf_field() ?><input type="hidden" name="action" value="add"><h2>Add a plan</h2>
  <div class="grid2"><div><label>Name</label><input class="inp" name="name" required></div><div><label>Price (₹)</label><input class="inp" type="number" step="0.01" name="price" required></div></div>
  <div><label>Days</label><input class="inp" type="number" name="days" value="30" required></div>
  <div><label>Features</label><textarea class="inp" name="features" rows="3"></textarea></div><button class="btn">Add plan</button></form>
<?php page_end();
