<?php
/**
 * LPM University System Functions
 * Main utility functions for the LPM University Quality Assurance System
 */

require_once __DIR__ . '/../config.php';

/**
 * Database connection function
 * @return PDO
 */
function getDbConnection() {
    try {
        $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];
        return new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        error_log("Database connection failed: " . $e->getMessage());
        throw new Exception("Database connection failed. Please check your configuration.");
    }
}

/**
 * Sanitize input data
 * @param mixed $data
 * @return mixed
 */
function sanitizeInput($data) {
    if (is_array($data)) {
        return array_map('sanitizeInput', $data);
    }
    return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
}

/**
 * Validate email format
 * @param string $email
 * @return bool
 */
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Validate phone number
 * @param string $phone
 * @return bool
 */
function isValidPhone($phone) {
    return preg_match('/^[\d\s\-\+\(\)]{10,20}$/', $phone);
}

/**
 * Generate random string
 * @param int $length
 * @return string
 */
function generateRandomString($length = 32) {
    return bin2hex(random_bytes($length / 2));
}

/**
 * Generate UUID
 * @return string
 */
function generateUUID() {
    return sprintf(
        '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
        mt_rand(0, 0xffff), mt_rand(0, 0xffff),
        mt_rand(0, 0xffff),
        mt_rand(0, 0x0fff) | 0x4000,
        mt_rand(0, 0x3fff) | 0x8000,
        mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
    );
}

/**
 * Hash password using bcrypt
 * @param string $password
 * @return string
 */
function hashPassword($password) {
    return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
}

/**
 * Verify password
 * @param string $password
 * @param string $hash
 * @return bool
 */
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

/**
 * Generate CSRF token
 * @return string
 */
function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = generateRandomString();
    }
    return $_SESSION['csrf_token'];
}

/**
 * Validate CSRF token
 * @param string $token
 * @return bool
 */
function validateCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Upload file
 * @param array $file
 * @param string $uploadDir
 * @param array $allowedTypes
 * @param int $maxSize
 * @return array
 */
function uploadFile($file, $uploadDir, $allowedTypes = [], $maxSize = MAX_UPLOAD_SIZE) {
    $result = ['success' => false, 'message' => '', 'filename' => ''];
    
    if (!isset($file['error']) || is_array($file['error'])) {
        $result['message'] = 'Invalid file upload';
        return $result;
    }
    
    switch ($file['error']) {
        case UPLOAD_ERR_OK:
            break;
        case UPLOAD_ERR_NO_FILE:
            $result['message'] = 'No file uploaded';
            return $result;
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            $result['message'] = 'File size exceeds maximum allowed size';
            return $result;
        default:
            $result['message'] = 'Unknown upload error';
            return $result;
    }
    
    if ($file['size'] > $maxSize) {
        $result['message'] = 'File size exceeds maximum allowed size';
        return $result;
    }
    
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($file['tmp_name']);
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    
    if (!empty($allowedTypes) && !in_array($extension, $allowedTypes)) {
        $result['message'] = 'File type not allowed';
        return $result;
    }
    
    $filename = generateUUID() . '.' . $extension;
    $destination = $uploadDir . $filename;
    
    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        $result['message'] = 'Failed to move uploaded file';
        return $result;
    }
    
    $result['success'] = true;
    $result['filename'] = $filename;
    $result['message'] = 'File uploaded successfully';
    
    return $result;
}

/**
 * Delete file
 * @param string $filename
 * @param string $uploadDir
 * @return bool
 */
function deleteFile($filename, $uploadDir) {
    $filepath = $uploadDir . $filename;
    if (file_exists($filepath)) {
        return unlink($filepath);
    }
    return false;
}

/**
 * Format file size
 * @param int $bytes
 * @return string
 */
function formatFileSize($bytes) {
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $i = 0;
    while ($bytes >= 1024 && $i < count($units) - 1) {
        $bytes /= 1024;
        $i++;
    }
    return round($bytes, 2) . ' ' . $units[$i];
}

/**
 * Format date
 * @param string $date
 * @param string $format
 * @return string
 */
function formatDate($date, $format = DATE_FORMAT) {
    if (empty($date) || $date == '0000-00-00' || $date == '0000-00-00 00:00:00') {
        return '-';
    }
    return date($format, strtotime($date));
}

/**
 * Format datetime
 * @param string $datetime
 * @param string $format
 * @return string
 */
function formatDateTime($datetime, $format = DATETIME_FORMAT) {
    if (empty($datetime) || $datetime == '0000-00-00' || $datetime == '0000-00-00 00:00:00') {
        return '-';
    }
    return date($format, strtotime($datetime));
}

/**
 * Calculate age
 * @param string $birthdate
 * @return int
 */
function calculateAge($birthdate) {
    $birth = new DateTime($birthdate);
    $today = new DateTime();
    return $birth->diff($today)->y;
}

/**
 * Generate pagination
 * @param int $totalItems
 * @param int $itemsPerPage
 * @param int $currentPage
 * @param string $baseUrl
 * @return array
 */
function generatePagination($totalItems, $itemsPerPage, $currentPage, $baseUrl) {
    $totalPages = ceil($totalItems / $itemsPerPage);
    $currentPage = max(1, min($currentPage, $totalPages));
    
    $startItem = ($currentPage - 1) * $itemsPerPage + 1;
    $endItem = min($currentPage * $itemsPerPage, $totalItems);
    
    $pages = [];
    $range = 2; // Number of pages to show on each side of current page
    
    for ($i = max(1, $currentPage - $range); $i <= min($totalPages, $currentPage + $range); $i++) {
        $pages[] = [
            'number' => $i,
            'url' => $baseUrl . '?page=' . $i,
            'is_active' => $i == $currentPage
        ];
    }
    
    return [
        'current_page' => $currentPage,
        'total_pages' => $totalPages,
        'total_items' => $totalItems,
        'items_per_page' => $itemsPerPage,
        'start_item' => $startItem,
        'end_item' => $endItem,
        'pages' => $pages,
        'has_previous' => $currentPage > 1,
        'has_next' => $currentPage < $totalPages,
        'previous_url' => $currentPage > 1 ? $baseUrl . '?page=' . ($currentPage - 1) : '',
        'next_url' => $currentPage < $totalPages ? $baseUrl . '?page=' . ($currentPage + 1) : ''
    ];
}

/**
 * Log activity
 * @param int $userId
 * @param string $action
 * @param string $module
 * @param string $description
 * @return bool
 */
function logActivity($userId, $action, $module = '', $description = '') {
    try {
        $db = getDbConnection();
        $stmt = $db->prepare("
            INSERT INTO activity_logs (user_id, action, module, description, ip_address, user_agent)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        
        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? '';
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        
        return $stmt->execute([$userId, $action, $module, $description, $ipAddress, $userAgent]);
    } catch (Exception $e) {
        error_log("Failed to log activity: " . $e->getMessage());
        return false;
    }
}

/**
 * Send notification
 * @param int $userId
 * @param string $title
 * @param string $message
 * @param string $type
 * @param int $relatedId
 * @param string $relatedType
 * @return bool
 */
function sendNotification($userId, $title, $message, $type = 'Info', $relatedId = null, $relatedType = '') {
    try {
        $db = getDbConnection();
        $stmt = $db->prepare("
            INSERT INTO notifications (user_id, title, message, type, related_id, related_type)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        
        return $stmt->execute([$userId, $title, $message, $type, $relatedId, $relatedType]);
    } catch (Exception $e) {
        error_log("Failed to send notification: " . $e->getMessage());
        return false;
    }
}

/**
 * Get system setting
 * @param string $key
 * @param mixed $default
 * @return mixed
 */
function getSystemSetting($key, $default = null) {
    try {
        $db = getDbConnection();
        $stmt = $db->prepare("SELECT setting_value FROM system_settings WHERE setting_key = ?");
        $stmt->execute([$key]);
        $result = $stmt->fetch();
        
        return $result ? $result['setting_value'] : $default;
    } catch (Exception $e) {
        error_log("Failed to get system setting: " . $e->getMessage());
        return $default;
    }
}

/**
 * Set system setting
 * @param string $key
 * @param mixed $value
 * @param string $description
 * @return bool
 */
function setSystemSetting($key, $value, $description = '') {
    try {
        $db = getDbConnection();
        $stmt = $db->prepare("
            INSERT INTO system_settings (setting_key, setting_value, description)
            VALUES (?, ?, ?)
            ON DUPLICATE KEY UPDATE setting_value = ?, description = ?
        ");
        
        return $stmt->execute([$key, $value, $description, $value, $description]);
    } catch (Exception $e) {
        error_log("Failed to set system setting: " . $e->getMessage());
        return false;
    }
}

/**
 * Generate breadcrumb
 * @param array $items
 * @return string
 */
function generateBreadcrumb($items) {
    $html = '<nav aria-label="breadcrumb"><ol class="breadcrumb">';
    
    foreach ($items as $index => $item) {
        $isLast = $index === count($items) - 1;
        $html .= '<li class="breadcrumb-item' . ($isLast ? ' active' : '') . '"' . 
                 ($isLast ? ' aria-current="page"' : '') . '>';
        
        if (!$isLast && isset($item['url'])) {
            $html .= '<a href="' . htmlspecialchars($item['url']) . '">' . 
                     htmlspecialchars($item['title']) . '</a>';
        } else {
            $html .= htmlspecialchars($item['title']);
        }
        
        $html .= '</li>';
    }
    
    $html .= '</ol></nav>';
    return $html;
}

/**
 * Generate alert
 * @param string $message
 * @param string $type
 * @param bool $dismissible
 * @return string
 */
function generateAlert($message, $type = 'info', $dismissible = true) {
    $types = ['info', 'success', 'warning', 'danger'];
    $type = in_array($type, $types) ? $type : 'info';
    
    $html = '<div class="alert alert-' . $type . ($dismissible ? ' alert-dismissible fade show' : '') . '" role="alert">';
    $html .= htmlspecialchars($message);
    
    if ($dismissible) {
        $html .= '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>';
    }
    
    $html .= '</div>';
    return $html;
}

/**
 * Redirect with message
 * @param string $url
 * @param string $message
 * @param string $type
 */
function redirectWithMessage($url, $message, $type = 'success') {
    $_SESSION['flash_message'] = [
        'message' => $message,
        'type' => $type
    ];
    header("Location: $url");
    exit();
}

/**
 * Get flash message
 * @return array|null
 */
function getFlashMessage() {
    if (isset($_SESSION['flash_message'])) {
        $message = $_SESSION['flash_message'];
        unset($_SESSION['flash_message']);
        return $message;
    }
    return null;
}

/**
 * Display flash message
 * @return string
 */
function displayFlashMessage() {
    $flash = getFlashMessage();
    if ($flash) {
        return generateAlert($flash['message'], $flash['type']);
    }
    return '';
}

/**
 * Check if request is AJAX
 * @return bool
 */
function isAjaxRequest() {
    return isset($_SERVER['HTTP_X_REQUESTED_WITH']) && 
           strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}

/**
 * Check if request is POST
 * @return bool
 */
function isPostRequest() {
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

/**
 * Get client IP address
 * @return string
 */
function getClientIp() {
    $ipKeys = ['HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR'];
    foreach ($ipKeys as $key) {
        if (array_key_exists($key, $_SERVER) === true) {
            foreach (explode(',', $_SERVER[$key]) as $ip) {
                $ip = trim($ip);
                if (filter_var($ip, FILTER_VALIDATE_IP, 
                    FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false) {
                    return $ip;
                }
            }
        }
    }
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

/**
 * Validate Indonesian NIP (Nomor Induk Pegawai)
 * @param string $nip
 * @return bool
 */
function isValidNIP($nip) {
    // Indonesian NIP format: 18 digits
    return preg_match('/^\d{18}$/', $nip);
}

/**
 * Format Indonesian currency
 * @param float $amount
 * @return string
 */
function formatRupiah($amount) {
    return 'Rp ' . number_format($amount, 0, ',', '.');
}

/**
 * Generate Indonesian month name
 * @param int $month
 * @return string
 */
function getIndonesianMonth($month) {
    $months = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
    ];
    return $months[$month] ?? '';
}

/**
 * Format Indonesian date
 * @param string $date
 * @return string
 */
function formatIndonesianDate($date) {
    if (empty($date) || $date == '0000-00-00') {
        return '-';
    }
    
    $timestamp = strtotime($date);
    $day = date('d', $timestamp);
    $month = getIndonesianMonth(date('n', $timestamp));
    $year = date('Y', $timestamp);
    
    return $day . ' ' . $month . ' ' . $year;
}

/**
 * Calculate accreditation status
 * @param float $score
 * @return string
 */
function getAccreditationStatus($score) {
    if ($score >= 85) return 'Unggul';
    if ($score >= 80) return 'Baik Sekali';
    if ($score >= 65) return 'Baik';
    if ($score >= 50) return 'C';
    return 'Tidak Terakreditasi';
}

/**
 * Calculate accreditation grade
 * @param float $score
 * @return string
 */
function getAccreditationGrade($score) {
    if ($score >= 85) return 'A';
    if ($score >= 80) return 'B';
    if ($score >= 65) return 'C';
    if ($score >= 50) return 'D';
    return 'E';
}

/**
 * Generate evaluation report
 * @param int $programId
 * @return array
 */
function generateEvaluationReport($programId) {
    try {
        $db = getDbConnection();
        
        // Get program details
        $stmt = $db->prepare("
            SELECT ap.*, sp.name as study_program_name, f.name as faculty_name, at.name as accreditation_type
            FROM accreditation_programs ap
            JOIN study_programs sp ON ap.study_program_id = sp.id
            JOIN faculties f ON sp.faculty_id = f.id
            JOIN accreditation_types at ON ap.accreditation_type_id = at.id
            WHERE ap.id = ?
        ");
        $stmt->execute([$programId]);
        $program = $stmt->fetch();
        
        if (!$program) {
            return ['success' => false, 'message' => 'Program not found'];
        }
        
        // Get evaluation scores
        $stmt = $db->prepare("
            SELECT ec.code, ec.name, es.score, es.max_score, es.evaluation_date, es.notes
            FROM evaluation_scores es
            JOIN evaluation_criteria ec ON es.evaluation_criteria_id = ec.id
            WHERE es.accreditation_program_id = ?
            ORDER BY ec.code
        ");
        $stmt->execute([$programId]);
        $scores = $stmt->fetchAll();
        
        // Calculate total score
        $totalScore = 0;
        $totalMaxScore = 0;
        
        foreach ($scores as $score) {
            $totalScore += $score['score'];
            $totalMaxScore += $score['max_score'];
        }
        
        $percentage = $totalMaxScore > 0 ? ($totalScore / $totalMaxScore) * 100 : 0;
        
        return [
            'success' => true,
            'program' => $program,
            'scores' => $scores,
            'total_score' => $totalScore,
            'total_max_score' => $totalMaxScore,
            'percentage' => $percentage,
            'accreditation_status' => getAccreditationStatus($percentage),
            'accreditation_grade' => getAccreditationGrade($percentage)
        ];
        
    } catch (Exception $e) {
        error_log("Failed to generate evaluation report: " . $e->getMessage());
        return ['success' => false, 'message' => 'Failed to generate report'];
    }
}

/**
 * Export data to Excel
 * @param array $data
 * @param array $headers
 * @param string $filename
 * @return void
 */
function exportToExcel($data, $headers, $filename = 'export.xlsx') {
    require_once __DIR__ . '/../vendor/autoload.php';
    
    $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    
    // Set headers
    $column = 'A';
    foreach ($headers as $header) {
        $sheet->setCellValue($column . '1', $header);
        $column++;
    }
    
    // Set data
    $row = 2;
    foreach ($data as $item) {
        $column = 'A';
        foreach ($item as $value) {
            $sheet->setCellValue($column . $row, $value);
            $column++;
        }
        $row++;
    }
    
    // Auto size columns
    foreach (range('A', $sheet->getHighestColumn()) as $column) {
        $sheet->getColumnDimension($column)->setAutoSize(true);
    }
    
    // Set headers for download
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment;filename="' . $filename . '"');
    header('Cache-Control: max-age=0');
    
    $writer = \PhpOffice\PhpSpreadsheet\IOFactory::createWriter($spreadsheet, 'Xlsx');
    $writer->save('php://output');
    exit();
}

/**
 * Export data to PDF
 * @param string $html
 * @param string $filename
 * @param array $options
 * @return void
 */
function exportToPDF($html, $filename = 'export.pdf', $options = []) {
    require_once __DIR__ . '/../vendor/autoload.php';
    
    $mpdf = new \Mpdf\Mpdf([
        'mode' => 'utf-8',
        'format' => 'A4',
        'orientation' => $options['orientation'] ?? 'P',
        'margin_left' => $options['margin_left'] ?? 15,
        'margin_right' => $options['margin_right'] ?? 15,
        'margin_top' => $options['margin_top'] ?? 16,
        'margin_bottom' => $options['margin_bottom'] ?? 16,
        'margin_header' => $options['margin_header'] ?? 9,
        'margin_footer' => $options['margin_footer'] ?? 9,
    ]);
    
    if (isset($options['header'])) {
        $mpdf->SetHeader($options['header']);
    }
    
    if (isset($options['footer'])) {
        $mpdf->SetFooter($options['footer']);
    }
    
    $mpdf->WriteHTML($html);
    
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment;filename="' . $filename . '"');
    header('Cache-Control: max-age=0');
    
    $mpdf->Output($filename, 'D');
    exit();
}

/**
 * Send email
 * @param string $to
 * @param string $subject
 * @param string $body
 * @param array $attachments
 * @return bool
 */
function sendEmail($to, $subject, $body, $attachments = []) {
    require_once __DIR__ . '/../vendor/autoload.php';
    
    try {
        $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
        
        // Server settings
        $mail->isSMTP();
        $mail->Host = SMTP_HOST;
        $mail->SMTPAuth = true;
        $mail->Username = SMTP_USER;
        $mail->Password = SMTP_PASS;
        $mail->SMTPSecure = SMTP_ENCRYPTION;
        $mail->Port = SMTP_PORT;
        
        // Recipients
        $mail->setFrom(EMAIL_FROM, EMAIL_FROM_NAME);
        $mail->addAddress($to);
        
        // Attachments
        foreach ($attachments as $attachment) {
            if (file_exists($attachment['path'])) {
                $mail->addAttachment($attachment['path'], $attachment['name'] ?? '');
            }
        }
        
        // Content
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $body;
        
        return $mail->send();
    } catch (Exception $e) {
        error_log("Failed to send email: " . $e->getMessage());
        return false;
    }
}

/**
 * Generate chart data
 * @param array $data
 * @param string $type
 * @return array
 */
function generateChartData($data, $type = 'bar') {
    $labels = [];
    $values = [];
    $colors = [];
    
    $colorPalette = [
        '#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0', '#9966FF',
        '#FF9F40', '#FF6384', '#C9CBCF', '#4BC0C0', '#FF6384'
    ];
    
    foreach ($data as $index => $item) {
        $labels[] = $item['label'];
        $values[] = $item['value'];
        $colors[] = $colorPalette[$index % count($colorPalette)];
    }
    
    return [
        'type' => $type,
        'data' => [
            'labels' => $labels,
            'datasets' => [[
                'label' => 'Data',
                'data' => $values,
                'backgroundColor' => $colors,
                'borderColor' => $colors,
                'borderWidth' => 1
            ]]
        ],
        'options' => [
            'responsive' => true,
            'maintainAspectRatio' => false,
            'scales' => [
                'y' => [
                    'beginAtZero' => true
                ]
            ]
        ]
    ];
}

/**
 * Validate accreditation score
 * @param float $score
 * @param float $maxScore
 * @return array
 */
function validateAccreditationScore($score, $maxScore) {
    $errors = [];
    
    if (!is_numeric($score)) {
        $errors[] = 'Score must be a number';
    }
    
    if ($score < 0) {
        $errors[] = 'Score cannot be negative';
    }
    
    if ($score > $maxScore) {
        $errors[] = 'Score cannot exceed maximum score';
    }
    
    return $errors;
}

/**
 * Calculate weighted score
 * @param array $scores
 * @return float
 */
function calculateWeightedScore($scores) {
    $totalWeightedScore = 0;
    $totalWeight = 0;
    
    foreach ($scores as $score) {
        $weight = $score['weight'] ?? 0;
        $value = $score['value'] ?? 0;
        
        $totalWeightedScore += ($value * $weight);
        $totalWeight += $weight;
    }
    
    return $totalWeight > 0 ? $totalWeightedScore / $totalWeight : 0;
}

/**
 * Generate unique code
 * @param string $prefix
 * @param int $length
 * @return string
 */
function generateUniqueCode($prefix = '', $length = 8) {
    $characters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    $code = '';
    
    for ($i = 0; $i < $length; $i++) {
        $code .= $characters[rand(0, strlen($characters) - 1)];
    }
    
    return $prefix . $code;
}

/**
 * Validate file upload
 * @param array $file
 * @param array $allowedTypes
 * @param int $maxSize
 * @return array
 */
function validateFileUpload($file, $allowedTypes = [], $maxSize = MAX_UPLOAD_SIZE) {
    $errors = [];
    
    if (!isset($file['error']) || is_array($file['error'])) {
        $errors[] = 'Invalid file upload';
        return $errors;
    }
    
    switch ($file['error']) {
        case UPLOAD_ERR_OK:
            break;
        case UPLOAD_ERR_NO_FILE:
            $errors[] = 'No file uploaded';
            return $errors;
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            $errors[] = 'File size exceeds maximum allowed size';
            return $errors;
        default:
            $errors[] = 'Unknown upload error';
            return $errors;
    }
    
    if ($file['size'] > $maxSize) {
        $errors[] = 'File size exceeds maximum allowed size';
    }
    
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($file['tmp_name']);
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    
    if (!empty($allowedTypes) && !in_array($extension, $allowedTypes)) {
        $errors[] = 'File type not allowed';
    }
    
    return $errors;
}

/**
 * Compress image
 * @param string $source
 * @param string $destination
 * @param int $quality
 * @return bool
 */
function compressImage($source, $destination, $quality = 75) {
    $info = getimagesize($source);
    
    if ($info === false) {
        return false;
    }
    
    switch ($info['mime']) {
        case 'image/jpeg':
            $image = imagecreatefromjpeg($source);
            break;
        case 'image/png':
            $image = imagecreatefrompng($source);
            break;
        case 'image/gif':
            $image = imagecreatefromgif($source);
            break;
        default:
            return false;
    }
    
    return imagejpeg($image, $destination, $quality);
}

/**
 * Create thumbnail
 * @param string $source
 * @param string $destination
 * @param int $width
 * @param int $height
 * @return bool
 */
function createThumbnail($source, $destination, $width = 150, $height = 150) {
    $info = getimagesize($source);
    
    if ($info === false) {
        return false;
    }
    
    switch ($info['mime']) {
        case 'image/jpeg':
            $image = imagecreatefromjpeg($source);
            break;
        case 'image/png':
            $image = imagecreatefrompng($source);
            break;
        case 'image/gif':
            $image = imagecreatefromgif($source);
            break;
        default:
            return false;
    }
    
    $originalWidth = imagesx($image);
    $originalHeight = imagesy($image);
    
    $ratio = min($width / $originalWidth, $height / $originalHeight);
    $newWidth = $originalWidth * $ratio;
    $newHeight = $originalHeight * $ratio;
    
    $thumbnail = imagecreatetruecolor($newWidth, $newHeight);
    imagecopyresampled($thumbnail, $image, 0, 0, 0, 0, $newWidth, $newHeight, $originalWidth, $originalHeight);
    
    return imagejpeg($thumbnail, $destination, 75);
}

/**
 * Clean up old files
 * @param string $directory
 * @param int $days
 * @return int
 */
function cleanupOldFiles($directory, $days = 30) {
    $deletedCount = 0;
    $cutoffTime = time() - ($days * 24 * 60 * 60);
    
    if (!is_dir($directory)) {
        return $deletedCount;
    }
    
    $files = glob($directory . '*');
    
    foreach ($files as $file) {
        if (is_file($file) && filemtime($file) < $cutoffTime) {
            if (unlink($file)) {
                $deletedCount++;
            }
        }
    }
    
    return $deletedCount;
}

/**
 * Backup database
 * @param string $filename
 * @return bool
 */
function backupDatabase($filename = '') {
    if (empty($filename)) {
        $filename = 'backup_' . date('Y-m-d_H-i-s') . '.sql';
    }
    
    $backupPath = BACKUP_PATH . $filename;
    
    try {
        $db = getDbConnection();
        
        // Get all tables
        $tables = [];
        $stmt = $db->query("SHOW TABLES");
        while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
            $tables[] = $row[0];
        }
        
        $backupContent = "-- LPM University System Database Backup\n";
        $backupContent .= "-- Generated on: " . date('Y-m-d H:i:s') . "\n";
        $backupContent .= "-- Database: " . DB_NAME . "\n\n";
        
        foreach ($tables as $table) {
            // Get table structure
            $stmt = $db->query("SHOW CREATE TABLE `$table`");
            $createTable = $stmt->fetch(PDO::FETCH_ASSOC);
            
            $backupContent .= "\n-- Table structure for table `$table`\n";
            $backupContent .= "DROP TABLE IF EXISTS `$table`;\n";
            $backupContent .= $createTable['Create Table'] . ";\n\n";
            
            // Get table data
            $stmt = $db->query("SELECT * FROM `$table`");
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            if (!empty($rows)) {
                $backupContent .= "-- Dumping data for table `$table`\n";
                
                foreach ($rows as $row) {
                    $columns = array_map(function($col) {
                        return "`$col`";
                    }, array_keys($row));
                    
                    $values = array_map(function($val) use ($db) {
                        return $val === null ? 'NULL' : $db->quote($val);
                    }, array_values($row));
                    
                    $backupContent .= "INSERT INTO `$table` (" . implode(', ', $columns) . ") VALUES (" . implode(', ', $values) . ");\n";
                }
            }
            
            $backupContent .= "\n";
        }
        
        // Write backup file
        file_put_contents($backupPath, $backupContent);
        
        return file_exists($backupPath);
        
    } catch (Exception $e) {
        error_log("Failed to backup database: " . $e->getMessage());
        return false;
    }
}

/**
 * Restore database
 * @param string $filename
 * @return bool
 */
function restoreDatabase($filename) {
    $backupPath = BACKUP_PATH . $filename;
    
    if (!file_exists($backupPath)) {
        return false;
    }
    
    try {
        $db = getDbConnection();
        $backupContent = file_get_contents($backupPath);
        
        // Execute SQL statements
        $db->exec($backupContent);
        
        return true;
        
    } catch (Exception $e) {
        error_log("Failed to restore database: " . $e->getMessage());
        return false;
    }
}