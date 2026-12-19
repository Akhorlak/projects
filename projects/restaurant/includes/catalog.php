<?php
// Shared product listing query (menu + search). Returns [products, total, page, pages].
function catalog(?string $catSlug, string $q, string $sort, int $page, int $per = 9): array {
    $where = ['p.is_active=1']; $args = [];
    if ($catSlug) { $where[] = 'c.slug=?'; $args[] = $catSlug; }
    if ($q !== '') { $where[] = '(p.name LIKE ? OR p.short_description LIKE ? OR p.ingredients LIKE ?)'; $like = '%' . addcslashes($q, '%_\\') . '%'; array_push($args, $like, $like, $like); }
    $order = ['price_asc' => 'p.price ASC', 'price_desc' => 'p.price DESC', 'rating' => 'p.rating DESC, p.review_count DESC'][$sort] ?? 'p.popularity DESC';
    $w = implode(' AND ', $where);
    $cnt = db()->prepare("SELECT COUNT(*) FROM products p JOIN categories c ON c.id=p.category_id WHERE $w"); $cnt->execute($args);
    $total = (int) $cnt->fetchColumn(); $pages = max(1, (int) ceil($total / $per)); $page = max(1, min($page, $pages)); $off = ($page - 1) * $per;
    $st = db()->prepare("SELECT p.* FROM products p JOIN categories c ON c.id=p.category_id WHERE $w ORDER BY $order LIMIT $per OFFSET $off");
    $st->execute($args);
    return [$st->fetchAll(), $total, $page, $pages];
}
