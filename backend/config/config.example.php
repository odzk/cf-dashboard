<?php
// Configuration Template
// Copy this file to config.php and update with your settings

return [
    'database' => [
        'host' => 'localhost',
        'name' => 'cpanel_dashboard',
        'username' => 'dashboard_user',
        'password' => 'your_password_here'
    ],
    
    'security' => [
        'api_key' => 'your_api_key_here',
        'jwt_secret' => 'your_jwt_secret_here',
        'max_login_attempts' => 5
    ],
    
    'ssh' => [
        'default_timeout' => 30,
        'max_connections' => 10,
        'key_directory' => '/var/www/html/backend/keys/'
    ],
    
    'logging' => [
        'enabled' => true,
        'level' => 'INFO',
        'file' => '/var/www/html/backend/logs/app.log'
    ]
];
?>
