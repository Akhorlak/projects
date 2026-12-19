<?php
if (!function_exists('str_contains')) { function str_contains($h, $n) { return $n === '' || strpos($h, $n) !== false; } }

function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

/* ---------- URLs ---------- */
function base_url($path = '')
{
    static $b = null;
    if ($b === null) {
        $b = cfg('base_url');
        if ($b === null) {
            $dr = rtrim(str_replace('\\', '/', (string)realpath($_SERVER['DOCUMENT_ROOT'] ?? '')), '/');
            $root = str_replace('\\', '/', ROOT);
            $b = ($dr !== '' && strpos($root, $dr) === 0) ? substr($root, strlen($dr)) : '';
        }
        $b = rtrim($b, '/');
    }
    return $b . '/' . ltrim($path, '/');
}
function app_url($path = '')
{
    $u = cfg('app_url');
    if (!$u) {
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
        $u = ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
    }
    return rtrim($u, '/') . base_url($path);
}
function redirect($path)
{
    $url = preg_match('~^https?://~i', $path) ? $path : base_url($path);
    header('Location: ' . $url);
    exit;
}
function img_src($path, $fallback = 'assets/images/logo.png')
{
    if (!$path) { return base_url($fallback); }
    if (preg_match('~^https://~i', $path)) { return $path; }
    return base_url($path);
}

/* ---------- Database ---------- */
function db()
{
    static $pdo = null;
    if ($pdo === null) {
        $c = cfg('db');
        if (!$c) { throw new RuntimeException('Database is not configured. Copy config/config.sample.php to config/config.local.php.'); }
        $pdo = new PDO("mysql:host={$c['host']};dbname={$c['name']};charset=utf8mb4", $c['user'], $c['pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        $pdo->exec("SET time_zone = '" . str_replace("'", '', cfg('db_tz_offset', '+01:00')) . "'");
    }
    return $pdo;
}
function q($sql, array $params = [])
{
    $st = db()->prepare($sql);
    $i = 1;
    foreach ($params as $v) {
        $type = is_int($v) ? PDO::PARAM_INT : (is_null($v) ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $st->bindValue($i++, $v, $type);
    }
    $st->execute();
    return $st;
}
function row($sql, array $p = []) { $r = q($sql, $p)->fetch(); return $r === false ? null : $r; }
function rows($sql, array $p = []) { return q($sql, $p)->fetchAll(); }
function val($sql, array $p = []) { $r = q($sql, $p)->fetch(PDO::FETCH_NUM); return $r ? $r[0] : null; }
function insert_id() { return (int)db()->lastInsertId(); }

/* ---------- Settings ---------- */
function settings_all($reload = false)
{
    static $s = null;
    if ($s === null || $reload) {
        $s = [];
        try { foreach (rows('SELECT k, v FROM settings') as $r) { $s[$r['k']] = $r['v']; } } catch (Throwable $e) { /* not installed yet */ }
    }
    return $s;
}
function setting($k, $default = null) { $s = settings_all(); return (array_key_exists($k, $s) && $s[$k] !== null && $s[$k] !== '') ? $s[$k] : $default; }
function set_setting($k, $v)
{
    q('INSERT INTO settings (k, v) VALUES (?, ?) ON DUPLICATE KEY UPDATE v = VALUES(v)', [$k, (string)$v]);
    settings_all(true);
}
function school_name() { return setting('school_name', 'Great Heights College'); }

/* ---------- Request helpers ---------- */
function is_post() { return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'; }
function inp($k, $d = '') { $v = $_POST[$k] ?? $d; return is_string($v) ? trim($v) : $d; }
function qs($k, $d = '') { $v = $_GET[$k] ?? $d; return is_string($v) ? trim($v) : $d; }
function inp_int($k, $d = 0) { return (int)($_POST[$k] ?? $d); }
function client_ip() { return substr($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0', 0, 45); }

function csrf_token() { if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(32)); } return $_SESSION['csrf']; }
function csrf_field() { return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">'; }
function csrf_check()
{
    $t = $_POST['_csrf'] ?? '';
    if (!is_string($t) || !hash_equals($_SESSION['csrf'] ?? '', $t)) {
        http_response_code(419);
        echo '<!doctype html><meta charset="utf-8"><body style="font-family:Georgia,serif;padding:60px"><h2>Session expired</h2><p>Please go back, refresh the page and try again.</p></body>';
        exit;
    }
}
/** True for a valid POST (CSRF verified). Use as: if (post_ok()) { ... } */
function post_ok() { if (!is_post()) { return false; } csrf_check(); return true; }

function flash($type, $msg) { $_SESSION['flash'][] = [$type, $msg]; }
function flash_render()
{
    $out = '';
    foreach ($_SESSION['flash'] ?? [] as $f) {
        $icon = ['success' => 'check-circle', 'error' => 'exclamation-circle', 'warning' => 'exclamation-triangle', 'info' => 'info-circle'][$f[0]] ?? 'info-circle';
        $out .= '<div class="alert alert-' . e($f[0]) . '"><i class="fas fa-' . $icon . '"></i><span>' . e($f[1]) . '</span></div>';
    }
    unset($_SESSION['flash']);
    return $out;
}

/* ---------- Formatting ---------- */
function naira($n) { return '₦' . number_format((float)$n, 2); }
function fdate($d, $fmt = 'j M Y') { return $d ? date($fmt, strtotime($d)) : '—'; }
function fdatetime($d) { return $d ? date('j M Y, g:i a', strtotime($d)) : '—'; }
function slugify($s)
{
    $s = strtolower(trim(preg_replace('~[^A-Za-z0-9]+~', '-', iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s) ?: $s), '-'));
    return $s !== '' ? substr($s, 0, 180) : 'item';
}
function unique_slug($table, $title, $ignoreId = 0)
{
    $base = slugify($title); $slug = $base; $n = 2;
    while (val("SELECT COUNT(*) FROM $table WHERE slug = ? AND id <> ?", [$slug, $ignoreId]) > 0) { $slug = $base . '-' . $n++; }
    return $slug;
}
function status_badge($s)
{
    $map = ['active' => 'ok', 'published' => 'ok', 'approved' => 'ok', 'success' => 'ok', 'redeemed' => 'ok', 'paid' => 'ok',
            'pending' => 'warn', 'submitted' => 'warn', 'draft' => 'muted', 'unused' => 'info', 'returned' => 'warn',
            'inactive' => 'muted', 'archived' => 'muted', 'failed' => 'bad', 'rejected' => 'bad', 'revoked' => 'bad', 'reversed' => 'bad', 'expired' => 'bad'];
    return '<span class="badge badge-' . ($map[$s] ?? 'muted') . '">' . e(ucfirst($s)) . '</span>';
}

/* ---------- Pagination ---------- */
function paginate($total, $per = 20)
{
    $pages = max(1, (int)ceil($total / $per));
    $page = min(max(1, (int)($_GET['page'] ?? 1)), $pages);
    return ['page' => $page, 'pages' => $pages, 'per' => $per, 'offset' => ($page - 1) * $per, 'total' => $total];
}
function pager(array $p)
{
    if ($p['pages'] <= 1) { return ''; }
    $qsArr = $_GET; $out = '<nav class="pager">';
    for ($i = 1; $i <= $p['pages']; $i++) {
        if ($i != 1 && $i != $p['pages'] && abs($i - $p['page']) > 2) { if (abs($i - $p['page']) == 3) { $out .= '<span>…</span>'; } continue; }
        $qsArr['page'] = $i;
        $out .= '<a class="' . ($i == $p['page'] ? 'on' : '') . '" href="?' . e(http_build_query($qsArr)) . '">' . $i . '</a>';
    }
    return $out . '</nav>';
}

/* ---------- Security helpers ---------- */
function random_code($len = 12, $groups = 4)
{
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // no 0/O/1/I
    $s = '';
    for ($i = 0; $i < $len; $i++) { $s .= $alphabet[random_int(0, strlen($alphabet) - 1)]; }
    return implode('-', str_split($s, $groups));
}
function random_password($len = 10)
{
    $a = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789'; $s = '';
    for ($i = 0; $i < $len; $i++) { $s .= $a[random_int(0, strlen($a) - 1)]; }
    return $s . random_int(2, 9);
}
function password_problem($pw)
{
    if (strlen($pw) < 8) { return 'Password must be at least 8 characters.'; }
    if (!preg_match('/[A-Za-z]/', $pw) || !preg_match('/\d/', $pw)) { return 'Password must contain letters and numbers.'; }
    return null;
}
function app_key()
{
    $k = cfg('app_key');
    if (!$k || $k === 'CHANGE_ME_64_HEX_CHARS') { throw new RuntimeException('app_key is not configured.'); }
    return $k;
}
function enc_secret($plain)
{
    $key = hash('sha256', app_key(), true); $iv = random_bytes(12); $tag = '';
    $ct = openssl_encrypt($plain, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
    return base64_encode($iv . $tag . $ct);
}
function dec_secret($blob)
{
    $raw = base64_decode((string)$blob, true); if ($raw === false || strlen($raw) < 29) { return null; }
    $key = hash('sha256', app_key(), true);
    $r = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', $key, OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));
    return $r === false ? null : $r;
}
function code_hash($raw) { return hash_hmac('sha256', strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $raw)), app_key()); }
function normalize_code($raw) { return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)$raw)); }

function throttle_count($bucket, $ident, $minutes)
{
    return (int)val('SELECT COUNT(*) FROM rate_limits WHERE bucket = ? AND ident = ? AND created_at > (NOW() - INTERVAL ' . (int)$minutes . ' MINUTE)', [$bucket, $ident]);
}
function throttle_ip_count($bucket, $minutes)
{
    return (int)val('SELECT COUNT(*) FROM rate_limits WHERE bucket = ? AND ip = ? AND created_at > (NOW() - INTERVAL ' . (int)$minutes . ' MINUTE)', [$bucket, client_ip()]);
}
function throttle_hit($bucket, $ident) { q('INSERT INTO rate_limits (bucket, ident, ip) VALUES (?, ?, ?)', [$bucket, substr($ident, 0, 150), client_ip()]); }
function throttle_clear($bucket, $ident) { q('DELETE FROM rate_limits WHERE bucket = ? AND ident = ?', [$bucket, $ident]); }

function audit($action, $entity = null, $entityId = null, $detail = null)
{
    $type = 'system'; $id = null;
    if (!empty($_SESSION['staff_id'])) { $type = 'staff'; $id = (int)$_SESSION['staff_id']; }
    elseif (!empty($_SESSION['student_id'])) { $type = 'student'; $id = (int)$_SESSION['student_id']; }
    try {
        q('INSERT INTO audit_logs (actor_type, actor_id, action, entity, entity_id, detail, ip) VALUES (?,?,?,?,?,?,?)',
          [$type, $id, $action, $entity, $entityId === null ? null : (string)$entityId, is_array($detail) ? json_encode($detail) : $detail, client_ip()]);
    } catch (Throwable $e) { error_log('audit failed: ' . $e->getMessage()); }
}

/* ---------- Uploads ---------- */
/** Validates and stores an image. Returns [true, 'uploads/dir/file.jpg'] or [false, 'error message']. */
function save_image(array $f, $subdir, $maxBytes = 2097152, $maxDim = 1600)
{
    if (($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) { return [false, 'No file selected.']; }
    if ($f['error'] !== UPLOAD_ERR_OK) { return [false, 'Upload failed. Please try again.']; }
    if ($f['size'] > $maxBytes) { return [false, 'Image is too large (max ' . round($maxBytes / 1048576, 1) . ' MB).']; }
    if (!is_uploaded_file($f['tmp_name'])) { return [false, 'Invalid upload.']; }
    $info = @getimagesize($f['tmp_name']);
    $allowed = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_GIF => 'gif'];
    if (defined('IMAGETYPE_WEBP')) { $allowed[IMAGETYPE_WEBP] = 'webp'; }
    if (!$info || !isset($allowed[$info[2]])) { return [false, 'Only JPG, PNG, GIF or WEBP images are allowed.']; }
    $ext = $allowed[$info[2]];
    $dir = ROOT . '/uploads/' . $subdir;
    if (!is_dir($dir)) { @mkdir($dir, 0755, true); }
    $name = bin2hex(random_bytes(12)) . '.' . $ext;
    $dest = $dir . '/' . $name;
    $done = false;
    if (function_exists('imagecreatefromstring') && $info[2] !== IMAGETYPE_GIF) {
        // Re-encode through GD: strips metadata/embedded payloads and caps dimensions.
        $img = @imagecreatefromstring(file_get_contents($f['tmp_name']));
        if ($img) {
            $w = imagesx($img); $h = imagesy($img);
            if (max($w, $h) > $maxDim) {
                $r = $maxDim / max($w, $h); $nw = (int)($w * $r); $nh = (int)($h * $r);
                $n = imagecreatetruecolor($nw, $nh);
                imagealphablending($n, false); imagesavealpha($n, true);
                imagecopyresampled($n, $img, 0, 0, 0, 0, $nw, $nh, $w, $h); imagedestroy($img); $img = $n;
            }
            if ($ext === 'jpg') { $done = imagejpeg($img, $dest, 85); }
            elseif ($ext === 'png') { imagesavealpha($img, true); $done = imagepng($img, $dest, 6); }
            elseif ($ext === 'webp' && function_exists('imagewebp')) { $done = imagewebp($img, $dest, 85); }
            imagedestroy($img);
        }
    }
    if (!$done) { $done = move_uploaded_file($f['tmp_name'], $dest); }
    if (!$done) { return [false, 'Could not save the image.']; }
    @chmod($dest, 0644);
    return [true, 'uploads/' . $subdir . '/' . $name];
}
function valid_external_image($url)
{
    if (!preg_match('~^https://~i', $url) || !filter_var($url, FILTER_VALIDATE_URL)) { return false; }
    $host = strtolower(parse_url($url, PHP_URL_HOST) ?: '');
    $allowed = array_filter(array_map('trim', explode(',', strtolower((string)setting('approved_image_hosts', '')))));
    return $host !== '' && in_array($host, $allowed, true);
}
/** Handles an uploaded file or an approved external URL from a form. Returns [ok, path|null|error]. */
function handle_image_field($fileKey, $urlKey, $subdir, $current = null)
{
    if (!empty($_FILES[$fileKey]) && $_FILES[$fileKey]['error'] !== UPLOAD_ERR_NO_FILE) {
        $r = save_image($_FILES[$fileKey], $subdir);
        return $r;
    }
    $url = inp($urlKey);
    if ($url !== '') {
        if (!valid_external_image($url)) { return [false, 'External image URLs must be HTTPS and from an approved host (Settings → Approved image hosts).']; }
        return [true, $url];
    }
    return [true, $current];
}
