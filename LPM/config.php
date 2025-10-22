<?php
/**
 * LPM University System Configuration
 * Main configuration file for the LPM University Quality Assurance System
 */

// Load environment variables if .env file exists
if (file_exists(__DIR__ . '/.env')) {
    $env = parse_ini_file(__DIR__ . '/.env');
    foreach ($env as $key => $value) {
        $_ENV[$key] = $value;
        putenv("$key=$value");
    }
}

// Database configuration
define('DB_HOST', $_ENV['DB_HOST'] ?? 'localhost');
define('DB_NAME', $_ENV['DB_NAME'] ?? 'lpm_university');
define('DB_USER', $_ENV['DB_USER'] ?? 'root');
define('DB_PASS', $_ENV['DB_PASS'] ?? '');
define('DB_CHARSET', $_ENV['DB_CHARSET'] ?? 'utf8mb4');
define('DB_PORT', $_ENV['DB_PORT'] ?? '3306');

// Application settings
define('APP_NAME', $_ENV['APP_NAME'] ?? 'LPM University System');
define('APP_VERSION', $_ENV['APP_VERSION'] ?? '1.0.0');
define('APP_URL', $_ENV['APP_URL'] ?? 'http://localhost');
define('BASE_URL', $_ENV['BASE_URL'] ?? 'http://localhost/LPM');
define('UPLOAD_PATH', $_ENV['UPLOAD_PATH'] ?? __DIR__ . '/uploads/');
define('MAX_UPLOAD_SIZE', $_ENV['MAX_UPLOAD_SIZE'] ?? 10485760); // 10MB
define('ALLOWED_FILE_TYPES', $_ENV['ALLOWED_FILE_TYPES'] ?? 'pdf,doc,docx,xls,xlsx,ppt,pptx,jpg,jpeg,png');

// Security settings
define('SESSION_TIMEOUT', $_ENV['SESSION_TIMEOUT'] ?? 3600); // 1 hour
define('CSRF_TOKEN_NAME', $_ENV['CSRF_TOKEN_NAME'] ?? 'csrf_token');
define('PASSWORD_MIN_LENGTH', $_ENV['PASSWORD_MIN_LENGTH'] ?? 8);
define('PASSWORD_REQUIRE_UPPERCASE', $_ENV['PASSWORD_REQUIRE_UPPERCASE'] ?? true);
define('PASSWORD_REQUIRE_LOWERCASE', $_ENV['PASSWORD_REQUIRE_LOWERCASE'] ?? true);
define('PASSWORD_REQUIRE_NUMBERS', $_ENV['PASSWORD_REQUIRE_NUMBERS'] ?? true);
define('PASSWORD_REQUIRE_SPECIAL', $_ENV['PASSWORD_REQUIRE_SPECIAL'] ?? true);

// JWT settings
define('JWT_SECRET', $_ENV['JWT_SECRET'] ?? 'your-secret-key-here');
define('JWT_ALGORITHM', $_ENV['JWT_ALGORITHM'] ?? 'HS256');
define('JWT_EXPIRATION', $_ENV['JWT_EXPIRATION'] ?? 3600); // 1 hour

// Email settings
define('SMTP_HOST', $_ENV['SMTP_HOST'] ?? 'smtp.gmail.com');
define('SMTP_PORT', $_ENV['SMTP_PORT'] ?? '587');
define('SMTP_USER', $_ENV['SMTP_USER'] ?? '');
define('SMTP_PASS', $_ENV['SMTP_PASS'] ?? '');
define('SMTP_ENCRYPTION', $_ENV['SMTP_ENCRYPTION'] ?? 'tls');
define('EMAIL_FROM', $_ENV['EMAIL_FROM'] ?? 'noreply@university.ac.id');
define('EMAIL_FROM_NAME', $_ENV['EMAIL_FROM_NAME'] ?? APP_NAME);

// reCAPTCHA settings
define('RECAPTCHA_SITE_KEY', $_ENV['RECAPTCHA_SITE_KEY'] ?? '');
define('RECAPTCHA_SECRET_KEY', $_ENV['RECAPTCHA_SECRET_KEY'] ?? '');
define('RECAPTCHA_ENABLED', $_ENV['RECAPTCHA_ENABLED'] ?? false);

// File upload settings
define('UPLOAD_MAX_FILESIZE', $_ENV['UPLOAD_MAX_FILESIZE'] ?? '10M');
define('UPLOAD_ALLOWED_EXTENSIONS', $_ENV['UPLOAD_ALLOWED_EXTENSIONS'] ?? 'pdf,doc,docx,xls,xlsx,ppt,pptx,jpg,jpeg,png,gif');
define('UPLOAD_PATH_DOCUMENTS', $_ENV['UPLOAD_PATH_DOCUMENTS'] ?? __DIR__ . '/uploads/documents/');
define('UPLOAD_PATH_IMAGES', $_ENV['UPLOAD_PATH_IMAGES'] ?? __DIR__ . '/uploads/images/');
define('UPLOAD_PATH_TEMP', $_ENV['UPLOAD_PATH_TEMP'] ?? __DIR__ . '/uploads/temp/');

// Cache settings
define('CACHE_ENABLED', $_ENV['CACHE_ENABLED'] ?? false);
define('CACHE_DRIVER', $_ENV['CACHE_DRIVER'] ?? 'file');
define('CACHE_PATH', $_ENV['CACHE_PATH'] ?? __DIR__ . '/cache/');
define('CACHE_TTL', $_ENV['CACHE_TTL'] ?? 3600); // 1 hour

// Logging settings
define('LOG_ENABLED', $_ENV['LOG_ENABLED'] ?? true);
define('LOG_PATH', $_ENV['LOG_PATH'] ?? __DIR__ . '/logs/');
define('LOG_LEVEL', $_ENV['LOG_LEVEL'] ?? 'debug'); // debug, info, warning, error, critical
define('LOG_MAX_FILES', $_ENV['LOG_MAX_FILES'] ?? 30);

// Maintenance mode
define('MAINTENANCE_MODE', $_ENV['MAINTENANCE_MODE'] ?? false);
define('MAINTENANCE_MESSAGE', $_ENV['MAINTENANCE_MESSAGE'] ?? 'System is under maintenance. Please check back later.');

// Development settings
define('DEBUG_MODE', $_ENV['DEBUG_MODE'] ?? true);
define('ERROR_REPORTING', $_ENV['ERROR_REPORTING'] ?? E_ALL);
define('DISPLAY_ERRORS', $_ENV['DISPLAY_ERRORS'] ?? true);
define('LOG_ERRORS', $_ENV['LOG_ERRORS'] ?? true);

// Pagination settings
define('ITEMS_PER_PAGE', $_ENV['ITEMS_PER_PAGE'] ?? 10);
define('MAX_ITEMS_PER_PAGE', $_ENV['MAX_ITEMS_PER_PAGE'] ?? 100);

// Date and time settings
define('DATE_FORMAT', $_ENV['DATE_FORMAT'] ?? 'Y-m-d');
define('DATETIME_FORMAT', $_ENV['DATETIME_FORMAT'] ?? 'Y-m-d H:i:s');
define('TIMEZONE', $_ENV['TIMEZONE'] ?? 'Asia/Jakarta');

// API settings
define('API_RATE_LIMIT', $_ENV['API_RATE_LIMIT'] ?? 100); // requests per hour
define('API_KEY_LENGTH', $_ENV['API_KEY_LENGTH'] ?? 32);

// Backup settings
define('BACKUP_ENABLED', $_ENV['BACKUP_ENABLED'] ?? true);
define('BACKUP_PATH', $_ENV['BACKUP_PATH'] ?? __DIR__ . '/backups/');
define('BACKUP_RETENTION_DAYS', $_ENV['BACKUP_RETENTION_DAYS'] ?? 30);

// Notification settings
define('NOTIFICATION_EMAIL_ENABLED', $_ENV['NOTIFICATION_EMAIL_ENABLED'] ?? true);
define('NOTIFICATION_SMS_ENABLED', $_ENV['NOTIFICATION_SMS_ENABLED'] ?? false);
define('NOTIFICATION_PUSH_ENABLED', $_ENV['NOTIFICATION_PUSH_ENABLED'] ?? false);

// Set timezone
date_default_timezone_set(TIMEZONE);

// Error reporting
if (DEBUG_MODE) {
    error_reporting(ERROR_REPORTING);
    ini_set('display_errors', DISPLAY_ERRORS ? '1' : '0');
    ini_set('log_errors', LOG_ERRORS ? '1' : '0');
} else {
    error_reporting(0);
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
}

// Session configuration
ini_set('session.gc_maxlifetime', SESSION_TIMEOUT);
ini_set('session.cookie_lifetime', SESSION_TIMEOUT);
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_secure', isset($_SERVER['HTTPS']) ? '1' : '0');
ini_set('session.use_strict_mode', '1');

// File upload configuration
ini_set('upload_max_filesize', UPLOAD_MAX_FILESIZE);
ini_set('post_max_size', UPLOAD_MAX_FILESIZE);
ini_set('max_execution_time', '300');
ini_set('max_input_time', '300');
ini_set('memory_limit', '256M');

// Create necessary directories if they don't exist
$directories = [
    UPLOAD_PATH,
    UPLOAD_PATH_DOCUMENTS,
    UPLOAD_PATH_IMAGES,
    UPLOAD_PATH_TEMP,
    CACHE_PATH,
    LOG_PATH,
    BACKUP_PATH
];

foreach ($directories as $directory) {
    if (!file_exists($directory)) {
        mkdir($directory, 0755, true);
    }
}