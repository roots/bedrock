<?php

use Roots\WPConfig\Config;

$rootDir = __DIR__;
$webrootDir = "{$rootDir}/public";

$config = Config::make($rootDir)->bootstrapEnv();

$config
    /**
     * Environment
     */
    ->setDefault('WP_ENVIRONMENT_TYPE', $config->getEnv('WP_ENVIRONMENT_TYPE', 'production'))
    ->when(
        $config->getEnv('WP_DEVELOPMENT_MODE'),
        fn($config, $mode) => $config->setDefault('WP_DEVELOPMENT_MODE', $mode),
    )

    /**
     * URLs
     */
    ->env('WP_HOME')
    ->env('WP_SITEURL', fn($config) => $config->get('WP_HOME') . '/wp')

    /**
     * Content directory
     */
    ->set([
        'WP_CONTENT_DIR' => $webrootDir,
        'WP_CONTENT_URL' => fn($config) => $config->get('WP_HOME'),
    ])

    /**
     * Database
     */
    ->when($config->getEnv('DB_SSL'), fn($config) => $config->set('MYSQL_CLIENT_FLAGS', MYSQLI_CLIENT_SSL))
    ->env(['DB_NAME', 'DB_USER', 'DB_PASSWORD', 'DB_HOST' => 'localhost'])
    ->set([
        'DB_CHARSET' => 'utf8mb4',
        'DB_COLLATE' => '',
    ])
    ->when(
        (bool) $config->getEnv('DATABASE_URL'),
        function ($config) {
            // Read the URL here, not through when(), to keep it out of stack traces
            $dsn = parse_url($config->getEnv('DATABASE_URL'));

            if (! isset($dsn['host'])) {
                throw new InvalidArgumentException(
                    'DATABASE_URL must look like mysql://user:password@host:3306/database. Percent-encode special characters in the user and password.',
                );
            }

            $config->set([
                'DB_NAME' => rawurldecode(ltrim($dsn['path'] ?? '', '/')),
                'DB_USER' => rawurldecode($dsn['user'] ?? ''),
                'DB_PASSWORD' => rawurldecode($dsn['pass'] ?? ''),
                'DB_HOST' => isset($dsn['port']) ? "{$dsn['host']}:{$dsn['port']}" : $dsn['host'],
            ]);
        },
    )

    /**
     * Authentication unique keys and salts
     */
    ->env([
        'AUTH_KEY', 'SECURE_AUTH_KEY', 'LOGGED_IN_KEY', 'NONCE_KEY',
        'AUTH_SALT', 'SECURE_AUTH_SALT', 'LOGGED_IN_SALT', 'NONCE_SALT',
    ])

    /**
     * Custom settings
     */
    ->set([
        'AUTOMATIC_UPDATER_DISABLED' => true,
        'DISALLOW_FILE_EDIT' => true,
        'DISALLOW_FILE_MODS' => true,
    ])
    ->env([
        'DISABLE_WP_CRON' => false,
        'WP_POST_REVISIONS' => true,
    ])

    /**
     * Debug settings
     */
    ->env('WP_DEBUG', false)
    ->set([
        'WP_DEBUG_DISPLAY' => false,
        'WP_DEBUG_LOG' => false,
        'SCRIPT_DEBUG' => false,
    ])

    /**
     * Environment overrides
     */
    ->when($config->get('WP_ENVIRONMENT_TYPE') === 'staging', fn($config) => $config->set('DISALLOW_INDEXING', true))
    ->when(in_array($config->get('WP_ENVIRONMENT_TYPE'), ['development', 'local'], true), fn($config) => $config->set([
        'DISALLOW_INDEXING' => true,
        'SAVEQUERIES' => true,
        'WP_DEBUG' => true,
        'WP_DEBUG_DISPLAY' => true,
        'WP_DEBUG_LOG' => $config->getEnv('WP_DEBUG_LOG', $rootDir . '/debug.log'),
        'WP_DISABLE_FATAL_ERROR_HANDLER' => true,
        'SCRIPT_DEBUG' => true,
        'DISALLOW_FILE_MODS' => false,
    ]))

    /**
     * Detect HTTPS behind a reverse proxy or load balancer. Clients can send
     * X-Forwarded-Proto themselves, so trust it only when TRUST_PROXY_HEADERS
     * says every request comes through a proxy that overwrites it.
     */
    ->when(
        $config->getEnv('TRUST_PROXY_HEADERS') && ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? null) === 'https',
        function () {
            $_SERVER['HTTPS'] = 'on';
        },
    )

    ->required([
        'WP_HOME', 'DB_NAME', 'DB_USER',
        'AUTH_KEY', 'SECURE_AUTH_KEY', 'LOGGED_IN_KEY', 'NONCE_KEY',
        'AUTH_SALT', 'SECURE_AUTH_SALT', 'LOGGED_IN_SALT', 'NONCE_SALT',
    ])
    ->apply();

ini_set('display_errors', WP_DEBUG_DISPLAY ? '1' : '0');

$table_prefix = $config->getEnv('DB_PREFIX') ?: 'wp_';

if (! defined('ABSPATH')) {
    define('ABSPATH', "{$webrootDir}/wp/");
}
