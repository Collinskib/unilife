<?php

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$file = dirname(__FILE__).'/public'.$path;
if ($path !== '/' && file_exists($file) && ! is_dir($file)) {
    return false;
}
require dirname(__FILE__).'/public/index.php';
