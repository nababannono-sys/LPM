<?php
// Konfigurasi Sistem LPM University

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'lpm_university');
define('DB_USER', 'root');
define('DB_PASS', '');

// Application Settings
define('APP_NAME', 'Sistem LPM University');
define('APP_VERSION', '1.0.0');
define('APP_URL', 'http://localhost:8080');
define('BASE_URL', 'http://localhost:8080');

// Path Configuration
define('ROOT_PATH', dirname(__DIR__));
define('UPLOAD_PATH', ROOT_PATH . '/uploads');
define('LOG_PATH', ROOT_PATH . '/logs');
define('CACHE_PATH', ROOT_PATH . '/cache');

// Session Configuration
define('SESSION_NAME', 'lpm_session');
define('SESSION_LIFETIME', 7200); // 2 jam
define('SESSION_PATH', ROOT_PATH . '/sessions');

// Security Settings
define('ENCRYPT_KEY', 'your-secret-encrypt-key-here');
define('JWT_SECRET', 'your-jwt-secret-key-here');
define('CSRF_TOKEN_NAME', 'lpm_csrf_token');

// Upload Settings
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_EXTENSIONS', 'jpg,jpeg,png,pdf,doc,docx,xls,xlsx');
define('MAX_IMAGE_WIDTH', 1920);
define('MAX_IMAGE_HEIGHT', 1080);

// Pagination
define('ITEMS_PER_PAGE', 10);
define('MAX_PAGES_TO_SHOW', 5);

// Email Settings
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', '');
define('SMTP_PASS', '');
define('SMTP_ENCRYPTION', 'tls');

// Status Configuration
define('EVALUATION_STATUS', [
    'draft' => 'Draft',
    'submitted' => 'Diajukan',
    'approved' => 'Disetujui',
    'rejected' => 'Ditolak'
]);

define('ACCREDITATION_STATUS', [
    'preparation' => 'Persiapan',
    'submission' => 'Pengajuan',
    'evaluation' => 'Evaluasi',
    'revision' => 'Revisi',
    'certified' => 'Tersertifikasi',
    'expired' => 'Kedaluwarsa'
]);

define('USER_ROLES', [
    'admin' => 'Administrator',
    'evaluator' => 'Evaluator',
    'manager' => 'Manajer',
    'staff' => 'Staf'
]);
?>