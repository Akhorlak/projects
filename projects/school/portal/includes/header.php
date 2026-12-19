<?php
// Thin wrapper kept for backwards compatibility with the original portal structure.
// Pages set $page_title and $active before including this file.
require_once __DIR__ . '/../../app/bootstrap.php';
panel_open('student', $page_title ?? 'Student Portal', $active ?? '');
