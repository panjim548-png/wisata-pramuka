<?php
declare(strict_types=1);

$setting = static function (string $key, string $default): string {
    $systemValue = getenv($key);
    $fallback = $systemValue === false ? $default : $systemValue;
    $value = function_exists('env') ? env($key, $fallback) : $fallback;

    return is_string($value) ? $value : $fallback;
};

$host = $setting('DB_HOST', '127.0.0.1');
$port = $setting('DB_PORT', '3306');
$database = $setting('DB_DATABASE', 'db_wisata_pramuka');
$username = $setting('DB_USERNAME', 'root');
$password = $setting('DB_PASSWORD', '');

return [
    'default' => 'mysql',
    'connections' => [
        'mysql' => [
            'driver' => 'mysql',
            'host' => $host,
            'port' => $port,
            'database' => $database,
            'username' => $username,
            'password' => $password,
            'unix_socket' => '',
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'prefix_indexes' => true,
            'strict' => true,
            'engine' => null,
            'options' => extension_loaded('pdo_mysql') ? array_filter([
                PDO::MYSQL_ATTR_SSL_CA => getenv('MYSQL_ATTR_SSL_CA') ?: null,
            ]) : [],
        ],
    ],
    'migrations' => [
        'table' => 'migrations',
        'update_date_on_publish' => true,
    ],
    'redis' => [
        'client' => 'phpredis',
        'options' => [
            'cluster' => 'redis',
            'prefix' => 'wisata_pramuka_database_',
        ],
        'default' => [
            'url' => $setting('REDIS_URL', ''),
            'host' => $setting('REDIS_HOST', '127.0.0.1'),
            'username' => $setting('REDIS_USERNAME', ''),
            'password' => $setting('REDIS_PASSWORD', ''),
            'port' => $setting('REDIS_PORT', '6379'),
            'database' => $setting('REDIS_DB', '0'),
        ],
        'cache' => [
            'url' => $setting('REDIS_URL', ''),
            'host' => $setting('REDIS_HOST', '127.0.0.1'),
            'username' => $setting('REDIS_USERNAME', ''),
            'password' => $setting('REDIS_PASSWORD', ''),
            'port' => $setting('REDIS_PORT', '6379'),
            'database' => $setting('REDIS_CACHE_DB', '1'),
        ],
    ],
    'host' => $host,
    'port' => $port,
    'database' => $database,
    'username' => $username,
    'password' => $password,
];
