<?php
/**
 * Authentication and authorization functions
 */

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Check if user has specific role
 */
function hasRole($role) {
    if (!isLoggedIn()) {
        return false;
    }
    
    if (is_array($role)) {
        return in_array($_SESSION['role'], $role);
    }
    
    return $_SESSION['role'] === $role;
}

/**
 * Check if user has permission
 */
function hasPermission($permission) {
    if (!isLoggedIn()) {
        return false;
    }
    
    // Admin has all permissions
    if ($_SESSION['role'] === 'admin') {
        return true;
    }
    
    // Get user permissions from database
    $db = Database::getInstance();
    $sql = "SELECT p.permission_name 
            FROM user_permissions up
            JOIN permissions p ON up.permission_id = p.id
            WHERE up.user_id = ? AND p.permission_name = ?";
    
    $stmt = $db->query($sql, [$_SESSION['user_id'], $permission]);
    return $stmt && $stmt->rowCount() > 0;
}

/**
 * Check if user can access resource
 */
function canAccess($resource, $action = 'read') {
    if (!isLoggedIn()) {
        return false;
    }
    
    // Admin has full access
    if ($_SESSION['role'] === 'admin') {
        return true;
    }
    
    // Define role-based access control
    $rolePermissions = [
        'manager' => [
            'programs' => ['read', 'create', 'update'],
            'evaluations' => ['read', 'create', 'update'],
            'reports' => ['read', 'create'],
            'criteria' => ['read', 'update'],
            'users' => ['read'],
            'organization' => ['read', 'update'],
            'notifications' => ['read', 'create', 'update'],
            'profile' => ['read', 'update']
        ],
        'evaluator' => [
            'programs' => ['read'],
            'evaluations' => ['read', 'create', 'update'],
            'reports' => ['read'],
            'notifications' => ['read', 'create', 'update'],
            'profile' => ['read', 'update']
        ],
        'staff' => [
            'programs' => ['read'],
            'evaluations' => ['read'],
            'reports' => ['read'],
            'notifications' => ['read'],
            'profile' => ['read', 'update']
        ]
    ];
    
    $userRole = $_SESSION['role'];
    
    if (!isset($rolePermissions[$userRole])) {
        return false;
    }
    
    if (!isset($rolePermissions[$userRole][$resource])) {
        return false;
    }
    
    return in_array($action, $rolePermissions[$userRole][$resource]);
}

/**
 * Login function
 */
function login($username, $password) {
    $db = Database::getInstance();
    
    // Get user by username
    $sql = "SELECT * FROM users WHERE username = ? AND is_active = 1";
    $stmt = $db->query($sql, [$username]);
    
    if (!$stmt || $stmt->rowCount() === 0) {
        return false;
    }
    
    $user = $stmt->fetch();
    
    // Verify password
    if (!password_verify($password, $user['password'])) {
        // Log failed login attempt
        logActivity($user['id'] ?? 0, 'login_failed', 'Failed login attempt for username: ' . $username);
        return false;
    }
    
    // Update last login
    $sql = "UPDATE users SET last_login = NOW(), login_attempts = 0 WHERE id = ?";
    $db->query($sql, [$user['id']]);
    
    return $user;
}

/**
 * Logout function
 */
function logout() {
    if (isLoggedIn()) {
        logActivity($_SESSION['user_id'], 'logout', 'User logged out');
    }
    
    session_destroy();
    session_start();
}

/**
 * Change password
 */
function changePassword($userId, $currentPassword, $newPassword) {
    $db = Database::getInstance();
    
    // Get current password hash
    $sql = "SELECT password FROM users WHERE id = ?";
    $stmt = $db->query($sql, [$userId]);
    
    if (!$stmt || $stmt->rowCount() === 0) {
        return ['success' => false, 'message' => 'User not found'];
    }
    
    $user = $stmt->fetch();
    
    // Verify current password
    if (!password_verify($currentPassword, $user['password'])) {
        return ['success' => false, 'message' => 'Current password is incorrect'];
    }
    
    // Validate new password
    if (strlen($newPassword) < 8) {
        return ['success' => false, 'message' => 'New password must be at least 8 characters long'];
    }
    
    if (!preg_match('/[A-Z]/', $newPassword)) {
        return ['success' => false, 'message' => 'New password must contain at least one uppercase letter'];
    }
    
    if (!preg_match('/[a-z]/', $newPassword)) {
        return ['success' => false, 'message' => 'New password must contain at least one lowercase letter'];
    }
    
    if (!preg_match('/[0-9]/', $newPassword)) {
        return ['success' => false, 'message' => 'New password must contain at least one number'];
    }
    
    // Update password
    $newPasswordHash = password_hash($newPassword, PASSWORD_DEFAULT);
    $sql = "UPDATE users SET password = ?, password_changed_at = NOW() WHERE id = ?";
    $result = $db->query($sql, [$newPasswordHash, $userId]);
    
    if ($result) {
        logActivity($userId, 'password_changed', 'Password changed successfully');
        return ['success' => true, 'message' => 'Password changed successfully'];
    }
    
    return ['success' => false, 'message' => 'Failed to change password'];
}

/**
 * Reset password
 */
function resetPassword($email) {
    $db = Database::getInstance();
    
    // Get user by email
    $sql = "SELECT id, username, full_name FROM users WHERE email = ? AND is_active = 1";
    $stmt = $db->query($sql, [$email]);
    
    if (!$stmt || $stmt->rowCount() === 0) {
        return ['success' => false, 'message' => 'Email not found'];
    }
    
    $user = $stmt->fetch();
    
    // Generate reset token
    $token = bin2hex(random_bytes(32));
    $expiresAt = date('Y-m-d H:i:s', strtotime('+1 hour'));
    
    // Save reset token
    $sql = "INSERT INTO password_resets (user_id, token, expires_at) VALUES (?, ?, ?)";
    $result = $db->query($sql, [$user['id'], $token, $expiresAt]);
    
    if ($result) {
        // Send reset email
        $resetLink = BASE_URL . "auth/reset-password.php?token=" . $token;
        
        $subject = "Password Reset - LPM University System";
        $message = "
            <html>
            <body>
                <h2>Password Reset Request</h2>
                <p>Hello " . clean($user['full_name']) . ",</p>
                <p>You have requested to reset your password. Please click the link below to reset your password:</p>
                <p><a href='" . $resetLink . "'>Reset Password</a></p>
                <p>This link will expire in 1 hour.</p>
                <p>If you did not request this password reset, please ignore this email.</p>
                <br>
                <p>Best regards,<br>LPM University System</p>
            </body>
            </html>
        ";
        
        if (sendEmail($email, $subject, $message)) {
            logActivity($user['id'], 'password_reset_requested', 'Password reset requested');
            return ['success' => true, 'message' => 'Password reset instructions have been sent to your email'];
        }
    }
    
    return ['success' => false, 'message' => 'Failed to process password reset'];
}

/**
 * Verify reset token
 */
function verifyResetToken($token) {
    $db = Database::getInstance();
    
    $sql = "SELECT user_id FROM password_resets 
            WHERE token = ? AND expires_at > NOW() AND used = 0";
    $stmt = $db->query($sql, [$token]);
    
    if ($stmt && $stmt->rowCount() > 0) {
        return $stmt->fetchColumn();
    }
    
    return false;
}

/**
 * Complete password reset
 */
function completePasswordReset($token, $newPassword) {
    $db = Database::getInstance();
    
    // Verify token
    $userId = verifyResetToken($token);
    if (!$userId) {
        return ['success' => false, 'message' => 'Invalid or expired reset token'];
    }
    
    // Validate new password
    if (strlen($newPassword) < 8) {
        return ['success' => false, 'message' => 'New password must be at least 8 characters long'];
    }
    
    if (!preg_match('/[A-Z]/', $newPassword)) {
        return ['success' => false, 'message' => 'New password must contain at least one uppercase letter'];
    }
    
    if (!preg_match('/[a-z]/', $newPassword)) {
        return ['success' => false, 'message' => 'New password must contain at least one lowercase letter'];
    }
    
    if (!preg_match('/[0-9]/', $newPassword)) {
        return ['success' => false, 'message' => 'New password must contain at least one number'];
    }
    
    // Update password
    $newPasswordHash = password_hash($newPassword, PASSWORD_DEFAULT);
    $sql = "UPDATE users SET password = ?, password_changed_at = NOW() WHERE id = ?";
    $result = $db->query($sql, [$newPasswordHash, $userId]);
    
    if ($result) {
        // Mark token as used
        $sql = "UPDATE password_resets SET used = 1, used_at = NOW() WHERE token = ?";
        $db->query($sql, [$token]);
        
        logActivity($userId, 'password_reset_completed', 'Password reset completed');
        return ['success' => true, 'message' => 'Password has been reset successfully'];
    }
    
    return ['success' => false, 'message' => 'Failed to reset password'];
}

/**
 * Get user by ID
 */
function getUserById($userId) {
    $db = Database::getInstance();
    $sql = "SELECT * FROM users WHERE id = ?";
    $stmt = $db->query($sql, [$userId]);
    return $stmt ? $stmt->fetch() : null;
}

/**
 * Get user by username
 */
function getUserByUsername($username) {
    $db = Database::getInstance();
    $sql = "SELECT * FROM users WHERE username = ?";
    $stmt = $db->query($sql, [$username]);
    return $stmt ? $stmt->fetch() : null;
}

/**
 * Update user profile
 */
function updateUserProfile($userId, $data) {
    $db = Database::getInstance();
    
    $allowedFields = ['full_name', 'email', 'phone', 'department', 'position'];
    $updateFields = [];
    $updateValues = [];
    
    foreach ($data as $field => $value) {
        if (in_array($field, $allowedFields)) {
            $updateFields[] = "$field = ?";
            $updateValues[] = clean($value);
        }
    }
    
    if (empty($updateFields)) {
        return ['success' => false, 'message' => 'No valid fields to update'];
    }
    
    $updateValues[] = $userId;
    $sql = "UPDATE users SET " . implode(', ', $updateFields) . ", updated_at = NOW() WHERE id = ?";
    $result = $db->query($sql, $updateValues);
    
    if ($result) {
        logActivity($userId, 'profile_updated', 'Profile updated');
        return ['success' => true, 'message' => 'Profile updated successfully'];
    }
    
    return ['success' => false, 'message' => 'Failed to update profile'];
}

/**
 * Check if user is active
 */
function isUserActive($userId) {
    $db = Database::getInstance();
    $sql = "SELECT is_active FROM users WHERE id = ?";
    $stmt = $db->query($sql, [$userId]);
    
    if ($stmt && $stmt->rowCount() > 0) {
        return $stmt->fetchColumn() == 1;
    }
    
    return false;
}

/**
 * Get user permissions
 */
function getUserPermissions($userId) {
    $db = Database::getInstance();
    
    $sql = "SELECT p.permission_name 
            FROM user_permissions up
            JOIN permissions p ON up.permission_id = p.id
            WHERE up.user_id = ?";
    
    $stmt = $db->query($sql, [$userId]);
    return $stmt ? $stmt->fetchAll(PDO::FETCH_COLUMN) : [];
}

/**
 * Add user permission
 */
function addUserPermission($userId, $permissionId) {
    $db = Database::getInstance();
    
    // Check if permission already exists
    $sql = "SELECT id FROM user_permissions WHERE user_id = ? AND permission_id = ?";
    $stmt = $db->query($sql, [$userId, $permissionId]);
    
    if ($stmt && $stmt->rowCount() > 0) {
        return true; // Permission already exists
    }
    
    $sql = "INSERT INTO user_permissions (user_id, permission_id) VALUES (?, ?)";
    return $db->query($sql, [$userId, $permissionId]);
}

/**
 * Remove user permission
 */
function removeUserPermission($userId, $permissionId) {
    $db = Database::getInstance();
    $sql = "DELETE FROM user_permissions WHERE user_id = ? AND permission_id = ?";
    return $db->query($sql, [$userId, $permissionId]);
}

/**
 * Get all roles
 */
function getAllRoles() {
    $db = Database::getInstance();
    $sql = "SELECT * FROM roles WHERE is_active = 1 ORDER BY role_name";
    $stmt = $db->query($sql);
    return $stmt ? $stmt->fetchAll() : [];
}

/**
 * Get all permissions
 */
function getAllPermissions() {
    $db = Database::getInstance();
    $sql = "SELECT * FROM permissions WHERE is_active = 1 ORDER BY permission_name";
    $stmt = $db->query($sql);
    return $stmt ? $stmt->fetchAll() : [];
}

/**
 * Get role permissions
 */
function getRolePermissions($roleId) {
    $db = Database::getInstance();
    
    $sql = "SELECT p.permission_name 
            FROM role_permissions rp
            JOIN permissions p ON rp.permission_id = p.id
            WHERE rp.role_id = ?";
    
    $stmt = $db->query($sql, [$roleId]);
    return $stmt ? $stmt->fetchAll(PDO::FETCH_COLUMN) : [];
}

/**
 * Set role permissions
 */
function setRolePermissions($roleId, $permissionIds) {
    $db = Database::getInstance();
    
    // Remove existing permissions
    $sql = "DELETE FROM role_permissions WHERE role_id = ?";
    $db->query($sql, [$roleId]);
    
    // Add new permissions
    foreach ($permissionIds as $permissionId) {
        $sql = "INSERT INTO role_permissions (role_id, permission_id) VALUES (?, ?)";
        $db->query($sql, [$roleId, $permissionId]);
    }
    
    return true;
}
?>