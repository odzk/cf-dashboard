<?php
header('Content-Type: application/json');

$info = [
    'php_version' => PHP_VERSION,
    'extensions' => [
        'pdo' => extension_loaded('pdo'),
        'pdo_mysql' => extension_loaded('pdo_mysql'),
        'ssh2' => extension_loaded('ssh2')
    ],
    'ini_file' => php_ini_loaded_file(),
    'extension_dir' => ini_get('extension_dir'),
    'loaded_extensions' => get_loaded_extensions()
];

echo json_encode($info, JSON_PRETTY_PRINT);
?>
