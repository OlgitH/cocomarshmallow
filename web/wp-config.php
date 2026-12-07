<?php
/**
 * Standard WordPress config. Secrets come from .env, which Docker Compose passes
 * to PHP as environment variables (run `docker compose up -d` after editing it).
 */

$env = static function (string $key, $default = '') {
    $value = getenv($key);
    return ($value === false || $value === '') ? $default : $value;
};

define('DB_NAME', $env('DB_NAME'));
define('DB_USER', $env('DB_USER'));
define('DB_PASSWORD', $env('DB_PASSWORD'));
define('DB_HOST', $env('DB_HOST', 'db'));
define('DB_CHARSET', 'utf8mb4');
define('DB_COLLATE', '');
$table_prefix = $env('DB_PREFIX', 'wp_');

foreach (['AUTH_KEY', 'SECURE_AUTH_KEY', 'LOGGED_IN_KEY', 'NONCE_KEY', 'AUTH_SALT', 'SECURE_AUTH_SALT', 'LOGGED_IN_SALT', 'NONCE_SALT'] as $key) {
    define($key, $env($key));
}

define('WP_HOME', $env('WP_HOME'));
define('WP_SITEURL', $env('WP_HOME'));

$environment = $env('WP_ENV', 'production');
define('WP_ENVIRONMENT_TYPE', $environment);
define('WP_DEBUG', $environment === 'development');
define('WP_DEBUG_LOG', WP_DEBUG);
define('WP_DEBUG_DISPLAY', WP_DEBUG);

// Core, plugins and themes are updated from wp-admin. Only the code editor is off,
// because the custom theme is deployed from git and edits made there would be lost.
define('FS_METHOD', 'direct');
define('DISALLOW_FILE_EDIT', true);

// Third-party integrations (see .env.example). Only defined when a value is set.
foreach ([
    'ACF_PRO_LICENSE',
    'STRIPE_TEST_MODE', 'STRIPE_PUBLISHABLE_KEY', 'STRIPE_SECRET_KEY', 'STRIPE_WEBHOOK_SECRET',
    'STRIPE_TEST_PUBLISHABLE_KEY', 'STRIPE_TEST_SECRET_KEY', 'STRIPE_TEST_WEBHOOK_SECRET',
    'SMTP_HOST', 'SMTP_PORT', 'SMTP_USER', 'SMTP_PASSWORD', 'SMTP_SECURE', 'MAIL_FROM_ADDRESS', 'MAIL_FROM_NAME',
    'CONTACT_FORM_RECIPIENT', 'EMAILOCTOPUS_API_KEY',
] as $key) {
    if ($env($key) !== '') {
        define($key, $env($key));
    }
}
unset($env, $environment, $key);

if (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') {
    $_SERVER['HTTPS'] = 'on';
}

if (!defined('ABSPATH')) {
    define('ABSPATH', __DIR__ . '/');
}

require_once ABSPATH . 'wp-settings.php';
