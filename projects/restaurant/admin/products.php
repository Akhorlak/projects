<?php
require_once __DIR__ . '/../includes/admin-layout.php';
$cats = db()->query('SELECT id,name FROM categories ORDER BY sort_order')->fetchAll();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $act = $_POST['action'] ?? '';
    if ($act === 'toggle') { db()->prepare('UPDATE products SET is_active = 1 - is_active WHERE id=?')->execute([(int) $_POST['id']]); flash('success', 'Product updated.'); redirect('admin/products.php'); }
    $id = (int) ($_POST['id'] ?? 0); $name = trim($_POST['name'] ?? ''); $price = $_POST['price'] ?? '';
    $err = null; $d = ['category_id' => (int) ($_POST['category_id'] ?? 0), 'short' => trim($_POST['short_description'] ?? ''), 'desc' => trim($_POST['description'] ?? ''), 'ing' => trim($_POST['ingredients'] ?? ''), 'nut' => trim($_POST['nutrition'] ?? ''), 'feat' => empty($_POST['is_featured']) ? 0 : 1];
    if ($name === '' || $d['short'] === '' || !in_array($d['category_id'], array_column($cats, 'id'))) $err = 'Name, short description and category are required.';
    elseif (!preg_match('/^\d{1,8}(\.\d{1,2})?$/', $price) || (float) $price <= 0) $err = 'Enter a valid price greater than 0.';
    $img = $err ? null : save_upload($_FILES['image'] ?? [], $err);
    if ($err) { flash('error', $err); redirect('admin/products.php' . ($id ? '?edit=' . $id : '?edit=0')); }
    if ($id) {
        db()->prepare('UPDATE products SET category_id=?,name=?,short_description=?,description=?,ingredients=?,nutrition=?,price=?,is_featured=?' . ($img ? ',image=?' : '') . ' WHERE id=?')
            ->execute(array_merge([$d['category_id'], $name, $d['short'], $d['desc'], $d['ing'], $d['nut'], $price, $d['feat']], $img ? [$img] : [], [$id]));
    } else {
        $slug = slugify($name); $n = 0; $chk = db()->prepare('SELECT 1 FROM products WHERE slug=?');
        do { $try = $n ? "$slug-$n" : $slug; $chk->execute([$try]); $n++; } while ($chk->fetch());
        db()->prepare('INSERT INTO products (category_id,name,slug,short_description,description,ingredients,nutrition,price,image,is_featured) VALUES (?,?,?,?,?,?,?,?,?,?)')
            ->execute([$d['category_id'], $name, $try, $d['short'], $d['desc'], $d['ing'], $d['nut'], $price, $img ?: 'hero-food.jpg', $d['feat']]);
    }
    flash('success', 'Product saved.'); redirect('admin/products.php');
}
adm_head('Products');
if (isset($_GET['edit'])) {
    $p = db()->prepare('SELECT * FROM products WHERE id=?'); $p->execute([(int) $_GET['edit']]); $p = $p->fetch() ?: ['id' => 0, 'category_id' => 0, 'name' => '', 'short_description' => '', 'description' => '', 'ingredients' => '', 'nutrition' => '', 'price' => '', 'is_featured' => 0];
    echo '<form method="post" enctype="multipart/form-data" class="co-card">' . csrf_field() . '<input type="hidden" name="id" value="' . (int) $p['id'] . '">'
        . '<label>Name<input name="name" required value="' . e($p['name']) . '"></label><label>Category<select name="category_id">';
    foreach ($cats as $c) echo '<option value="' . $c['id'] . '" ' . ($c['id'] == $p['category_id'] ? 'selected' : '') . '>' . e($c['name']) . '</option>';
    echo '</select></label><label>Short description<input name="short_description" maxlength="255" required value="' . e($p['short_description']) . '"></label><label>Description<textarea name="description" rows="4">' . e($p['description']) . '</textarea></label>'
        . '<label>Ingredients<textarea name="ingredients" rows="2">' . e($p['ingredients']) . '</textarea></label><label>Nutrition<textarea name="nutrition" rows="2">' . e($p['nutrition']) . '</textarea></label>'
        . '<label>Price (' . e(cfg('currency_symbol')) . ')<input name="price" required inputmode="decimal" value="' . e((string) $p['price']) . '"></label><label>Image (JPG/PNG/WebP, max 3 MB)<input type="file" name="image" accept="image/jpeg,image/png,image/webp"></label>'
        . '<label class="chk"><input type="checkbox" name="is_featured" value="1" ' . ($p['is_featured'] ? 'checked' : '') . '> Featured on home page</label><div class="inline"><button class="btn btn-sm">Save</button><a class="btn btn-sm btn-ghost" href="products.php">Cancel</a></div></form>';
} else {
    echo '<p><a class="btn btn-sm" href="?edit=0">+ Add product</a></p><div class="tbl-wrap"><table class="tbl"><tr><th></th><th>Name</th><th>Price</th><th>Active</th><th></th></tr>';
    foreach (db()->query('SELECT id,name,image,price,is_active FROM products ORDER BY id DESC') as $p) echo '<tr><td><img src="' . img($p['image']) . '" width="50" height="40" alt=""></td><td>' . e($p['name']) . '</td><td>' . money((float) $p['price']) . '</td><td>' . ($p['is_active'] ? 'Yes' : 'No') . '</td><td class="inline"><a class="more" href="?edit=' . $p['id'] . '">Edit</a><form method="post">' . csrf_field() . '<input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="' . $p['id'] . '"><button class="linkbtn">' . ($p['is_active'] ? 'Deactivate' : 'Activate') . '</button></form></td></tr>';
    echo '</table></div>';
}
adm_foot();
