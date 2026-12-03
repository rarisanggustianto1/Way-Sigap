<?php

$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF'] = '/index.php';

if (!is_dir('/tmp/views')) {
    @mkdir('/tmp/views', 0777, true);
}

require __DIR__ . '/../public/index.php';