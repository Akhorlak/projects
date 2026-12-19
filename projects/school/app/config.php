<?php
/** Loads configuration from (1) $SCHOOL_CONFIG, (2) ../school_config.php, (3) config/config.local.php */
function cfg($key = null, $default = null)
{
    static $c = null;
    if ($c === null) {
        $c = [];
        $candidates = [];
        if (getenv('SCHOOL_CONFIG')) { $candidates[] = getenv('SCHOOL_CONFIG'); }
        $candidates[] = dirname(__DIR__, 2) . '/school_config.php';
        $candidates[] = dirname(__DIR__) . '/config/config.local.php';
        foreach ($candidates as $file) {
            if (is_file($file)) { $loaded = include $file; if (is_array($loaded)) { $c = $loaded; break; } }
        }
    }
    if ($key === null) { return $c; }
    $v = $c;
    foreach (explode('.', $key) as $part) {
        if (!is_array($v) || !array_key_exists($part, $v)) { return $default; }
        $v = $v[$part];
    }
    return $v;
}
