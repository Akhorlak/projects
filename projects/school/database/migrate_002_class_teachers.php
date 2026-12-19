<?php
/**
 * Upgrade for databases installed before class teachers / class-level approval existed.
 * BACK UP YOUR DATABASE FIRST. Run once:   php database/migrate_002_class_teachers.php
 * Safe to re-run. IMPORTANT behaviour change: results become visible to students only after the
 * class teacher approves the class. Results already marked "approved" the old way are NOT
 * auto-approved; assign class teachers and have them approve.
 */
if (PHP_SAPI !== 'cli') { exit('Run from the command line.'); }
require __DIR__ . '/../app/bootstrap.php';
$sql = file_get_contents(__DIR__ . '/schema.sql');
foreach (['class_teachers', 'class_result_approvals'] as $t) {
    if (!preg_match('~CREATE TABLE IF NOT EXISTS ' . $t . ' \(.*?\) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;~s', $sql, $m)) { exit("Cannot find $t in schema.sql\n"); }
    echo "- $t ... "; db()->exec(rtrim($m[0], ';')); echo "done\n";
}
echo "Migration complete.\n";
