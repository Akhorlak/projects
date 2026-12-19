<?php
require_once __DIR__ . '/../includes/admin-layout.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $id = (int) ($_POST['id'] ?? 0); $name = trim($_POST['name'] ?? ''); $sort = (int) ($_POST['sort_order'] ?? 0); $act = empty($_POST['is_active']) ? 0 : 1;
    if ($name === '' || mb_strlen($name) > 80) flash('error', 'Enter a category name.');
    elseif ($id) { db()->prepare('UPDATE categories SET name=?,sort_order=?,is_active=? WHERE id=?')->execute([$name, $sort, $act, $id]); flash('success', 'Category updated.'); }
    else { $slug = slugify($name); $n = 0; $chk = db()->prepare('SELECT 1 FROM categories WHERE slug=?'); do { $try = $n ? "$slug-$n" : $slug; $chk->execute([$try]); $n++; } while ($chk->fetch());
        db()->prepare("INSERT INTO categories (name,slug,sort_order,is_active,image) VALUES (?,?,?,?,'cat-rice.jpg')")->execute([$name, $try, $sort, $act]); flash('success', 'Category added.'); }
    redirect('admin/categories.php');
}
adm_head('Categories');
echo '<div class="tbl-wrap"><table class="tbl"><tr><th>Name</th><th>Order</th><th>Active</th><th></th></tr>';
foreach (db()->query('SELECT * FROM categories ORDER BY sort_order') as $c) echo '<tr><form method="post">' . csrf_field() . '<input type="hidden" name="id" value="' . $c['id'] . '"><td><input name="name" value="' . e($c['name']) . '" aria-label="Name"></td><td><input name="sort_order" type="number" value="' . (int) $c['sort_order'] . '" aria-label="Sort order"></td><td><input type="checkbox" name="is_active" value="1" ' . ($c['is_active'] ? 'checked' : '') . ' aria-label="Active"></td><td><button class="btn btn-sm">Save</button></td></form></tr>';
echo '<tr><form method="post">' . csrf_field() . '<td><input name="name" placeholder="New category" aria-label="New category name"></td><td><input name="sort_order" type="number" value="0"></td><td><input type="checkbox" name="is_active" value="1" checked></td><td><button class="btn btn-sm">Add</button></td></form></tr></table></div><p class="muted small">New categories use a placeholder icon image; change the image filename in the database or extend this page.</p>';
adm_foot();
