-- LPM University System Database
-- Created for Lembaga Penjaminan Mutu (LPM) University Quality Assurance System

-- Create database if not exists
CREATE DATABASE IF NOT EXISTS lpm_university;
USE lpm_university;

-- Users table
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    nip VARCHAR(20),
    phone VARCHAR(20),
    avatar VARCHAR(255),
    is_active BOOLEAN DEFAULT TRUE,
    last_login DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_username (username),
    INDEX idx_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Roles table
CREATE TABLE IF NOT EXISTS roles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) UNIQUE NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Permissions table
CREATE TABLE IF NOT EXISTS permissions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) UNIQUE NOT NULL,
    description TEXT,
    module VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- User roles relationship
CREATE TABLE IF NOT EXISTS user_roles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    role_id INT NOT NULL,
    assigned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    assigned_by INT,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE,
    FOREIGN KEY (assigned_by) REFERENCES users(id) ON DELETE SET NULL,
    UNIQUE KEY unique_user_role (user_id, role_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Role permissions relationship
CREATE TABLE IF NOT EXISTS role_permissions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    role_id INT NOT NULL,
    permission_id INT NOT NULL,
    granted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    granted_by INT,
    FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE,
    FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE,
    FOREIGN KEY (granted_by) REFERENCES users(id) ON DELETE SET NULL,
    UNIQUE KEY unique_role_permission (role_id, permission_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Faculties table
CREATE TABLE IF NOT EXISTS faculties (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(10) UNIQUE NOT NULL,
    name VARCHAR(100) NOT NULL,
    dean VARCHAR(100),
    description TEXT,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_faculty_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Study programs table
CREATE TABLE IF NOT EXISTS study_programs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    faculty_id INT NOT NULL,
    code VARCHAR(20) UNIQUE NOT NULL,
    name VARCHAR(100) NOT NULL,
    degree_level ENUM('D3', 'S1', 'S2', 'S3') NOT NULL,
    accreditation_status ENUM('A', 'B', 'C', 'Unggul', 'Baik Sekali', 'Baik', 'Tidak Terakreditasi') DEFAULT 'Tidak Terakreditasi',
    head_of_program VARCHAR(100),
    description TEXT,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (faculty_id) REFERENCES faculties(id) ON DELETE CASCADE,
    INDEX idx_program_code (code),
    INDEX idx_faculty_id (faculty_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Accreditation types table
CREATE TABLE IF NOT EXISTS accreditation_types (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) UNIQUE NOT NULL,
    description TEXT,
    validity_period INT DEFAULT 5, -- in years
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Accreditation programs table
CREATE TABLE IF NOT EXISTS accreditation_programs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    study_program_id INT NOT NULL,
    accreditation_type_id INT NOT NULL,
    program_code VARCHAR(50) UNIQUE NOT NULL,
    program_name VARCHAR(200) NOT NULL,
    coordinator_id INT,
    target_date DATE,
    status ENUM('Draft', 'Active', 'In Progress', 'Completed', 'Cancelled') DEFAULT 'Draft',
    budget DECIMAL(15,2),
    description TEXT,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (study_program_id) REFERENCES study_programs(id) ON DELETE CASCADE,
    FOREIGN KEY (accreditation_type_id) REFERENCES accreditation_types(id) ON DELETE CASCADE,
    FOREIGN KEY (coordinator_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_program_code (program_code),
    INDEX idx_status (status),
    INDEX idx_target_date (target_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Evaluation criteria table
CREATE TABLE IF NOT EXISTS evaluation_criteria (
    id INT AUTO_INCREMENT PRIMARY KEY,
    accreditation_type_id INT NOT NULL,
    code VARCHAR(20) NOT NULL,
    name VARCHAR(200) NOT NULL,
    description TEXT,
    weight DECIMAL(5,2),
    parent_id INT,
    order_number INT,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (accreditation_type_id) REFERENCES accreditation_types(id) ON DELETE CASCADE,
    FOREIGN KEY (parent_id) REFERENCES evaluation_criteria(id) ON DELETE CASCADE,
    INDEX idx_criteria_code (code),
    INDEX idx_accreditation_type (accreditation_type_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Evaluation documents table
CREATE TABLE IF NOT EXISTS evaluation_documents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    accreditation_program_id INT NOT NULL,
    evaluation_criteria_id INT NOT NULL,
    document_name VARCHAR(200) NOT NULL,
    document_type ENUM('PDF', 'Word', 'Excel', 'Image', 'Other') DEFAULT 'PDF',
    file_path VARCHAR(500),
    file_size INT,
    description TEXT,
    upload_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    uploaded_by INT NOT NULL,
    status ENUM('Draft', 'Submitted', 'Reviewed', 'Approved', 'Rejected') DEFAULT 'Draft',
    review_notes TEXT,
    reviewed_by INT,
    reviewed_at TIMESTAMP NULL,
    FOREIGN KEY (accreditation_program_id) REFERENCES accreditation_programs(id) ON DELETE CASCADE,
    FOREIGN KEY (evaluation_criteria_id) REFERENCES evaluation_criteria(id) ON DELETE CASCADE,
    FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_program_document (accreditation_program_id, evaluation_criteria_id),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Evaluation scores table
CREATE TABLE IF NOT EXISTS evaluation_scores (
    id INT AUTO_INCREMENT PRIMARY KEY,
    accreditation_program_id INT NOT NULL,
    evaluation_criteria_id INT NOT NULL,
    score DECIMAL(5,2),
    max_score DECIMAL(5,2),
    evaluator_id INT NOT NULL,
    evaluation_date DATE,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (accreditation_program_id) REFERENCES accreditation_programs(id) ON DELETE CASCADE,
    FOREIGN KEY (evaluation_criteria_id) REFERENCES evaluation_criteria(id) ON DELETE CASCADE,
    FOREIGN KEY (evaluator_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_program_criteria_evaluator (accreditation_program_id, evaluation_criteria_id, evaluator_id),
    INDEX idx_evaluation_date (evaluation_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Activity logs table
CREATE TABLE IF NOT EXISTS activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    action VARCHAR(100) NOT NULL,
    module VARCHAR(50),
    description TEXT,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_action (action),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Notifications table
CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    message TEXT,
    type ENUM('Info', 'Warning', 'Error', 'Success') DEFAULT 'Info',
    is_read BOOLEAN DEFAULT FALSE,
    related_id INT,
    related_type VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    read_at TIMESTAMP NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_read (user_id, is_read),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- System settings table
CREATE TABLE IF NOT EXISTS system_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default roles
INSERT INTO roles (name, description) VALUES
('Super Admin', 'System administrator with full access'),
('Admin', 'Administrator with management access'),
('Manager', 'Department manager with program oversight'),
('Coordinator', 'Program coordinator responsible for accreditation'),
('Evaluator', 'Evaluator who assesses programs'),
('Staff', 'Regular staff member with limited access');

-- Insert default permissions
INSERT INTO permissions (name, description, module) VALUES
('users.view', 'View users', 'users'),
('users.create', 'Create users', 'users'),
('users.edit', 'Edit users', 'users'),
('users.delete', 'Delete users', 'users'),
('roles.view', 'View roles', 'roles'),
('roles.create', 'Create roles', 'roles'),
('roles.edit', 'Edit roles', 'roles'),
('roles.delete', 'Delete roles', 'roles'),
('programs.view', 'View accreditation programs', 'programs'),
('programs.create', 'Create accreditation programs', 'programs'),
('programs.edit', 'Edit accreditation programs', 'programs'),
('programs.delete', 'Delete accreditation programs', 'programs'),
('evaluations.view', 'View evaluations', 'evaluations'),
('evaluations.create', 'Create evaluations', 'evaluations'),
('evaluations.edit', 'Edit evaluations', 'evaluations'),
('evaluations.delete', 'Delete evaluations', 'evaluations'),
('reports.view', 'View reports', 'reports'),
('reports.create', 'Create reports', 'reports'),
('settings.view', 'View settings', 'settings'),
('settings.edit', 'Edit settings', 'settings');

-- Insert default accreditation types
INSERT INTO accreditation_types (name, description, validity_period) VALUES
('BAN-PT', 'Badan Akreditasi Nasional Perguruan Tinggi', 5),
('LAMSAMA', 'Lembaga Akreditasi Mandiri Sekolah Tinggi Akuntansi dan Manajemen', 5),
('ASIIN', 'Akkreditierungsagentur für Studiengänge der Ingenieurwissenschaften, der Informatik, der Naturwissenschaften und der Mathematik', 5),
('AAB', 'Austrian Agency for Quality Assurance', 5),
('FIBAA', 'Foundation for International Business Administration Accreditation', 5);

-- Insert default system settings
INSERT INTO system_settings (setting_key, setting_value, description) VALUES
('site_name', 'LPM University System', 'Nama situs'),
('site_description', 'Sistem Penjaminan Mutu Universitas', 'Deskripsi situs'),
('max_upload_size', '10485760', 'Maximum upload file size in bytes (10MB)'),
('allowed_file_types', 'pdf,doc,docx,xls,xlsx,ppt,pptx,jpg,jpeg,png', 'Allowed file extensions'),
('session_timeout', '3600', 'Session timeout in seconds'),
('password_min_length', '8', 'Minimum password length'),
('password_require_uppercase', '1', 'Require uppercase letters in password'),
('password_require_lowercase', '1', 'Require lowercase letters in password'),
('password_require_numbers', '1', 'Require numbers in password'),
('password_require_special', '1', 'Require special characters in password');

-- Insert default admin user (password: admin123)
INSERT INTO users (username, email, password_hash, full_name, nip, is_active) VALUES
('admin', 'admin@university.ac.id', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrator', '1234567890', TRUE);

-- Assign super admin role to admin user
INSERT INTO user_roles (user_id, role_id) VALUES (1, 1);

-- Assign all permissions to super admin role
INSERT INTO role_permissions (role_id, permission_id)
SELECT 1, id FROM permissions;

-- Insert sample faculties
INSERT INTO faculties (code, name, dean, description) VALUES
('FTI', 'Fakultas Teknologi Informasi', 'Dr. Ir. John Doe, M.T.', 'Fakultas yang menangani program studi di bidang teknologi informasi'),
('FE', 'Fakultas Ekonomi', 'Dr. Jane Smith, M.M.', 'Fakultas yang menangani program studi di bidang ekonomi dan bisnis'),
('FH', 'Fakultas Hukum', 'Dr. Michael Johnson, S.H., M.H.', 'Fakultas yang menangani program studi di bidang hukum'),
('FK', 'Fakultas Kedokteran', 'Dr. Sarah Williams, Sp.PD', 'Fakultas yang menangani program studi di bidang kedokteran');

-- Insert sample study programs
INSERT INTO study_programs (faculty_id, code, name, degree_level, head_of_program, description) VALUES
(1, 'TI', 'Teknik Informatika', 'S1', 'Dr. Andi Wijaya, M.Kom.', 'Program studi teknik informatika'),
(1, 'SI', 'Sistem Informasi', 'S1', 'Dr. Budi Santoso, M.T.', 'Program studi sistem informasi'),
(2, 'AK', 'Akuntansi', 'S1', 'Dr. Citra Lestari, M.Ak.', 'Program studi akuntansi'),
(2, 'MAN', 'Manajemen', 'S1', 'Dr. David Brown, M.M.', 'Program studi manajemen');

-- Insert sample accreditation programs
INSERT INTO accreditation_programs (study_program_id, accreditation_type_id, program_code, program_name, coordinator_id, target_date, status, budget, created_by, description) VALUES
(1, 1, 'ACC-TI-2024', 'Akreditasi Program Studi Teknik Informatika 2024', 1, '2024-12-31', 'Active', 50000000, 1, 'Program akreditasi untuk jurusan Teknik Informatika'),
(2, 1, 'ACC-SI-2024', 'Akreditasi Program Studi Sistem Informasi 2024', 1, '2024-11-30', 'In Progress', 45000000, 1, 'Program akreditasi untuk jurusan Sistem Informasi');

-- Insert sample evaluation criteria
INSERT INTO evaluation_criteria (accreditation_type_id, code, name, description, weight, order_number) VALUES
(1, 'K1', 'Visi, Misi, Tujuan dan Sasaran', 'Kriteria evaluasi visi, misi, tujuan dan sasaran program studi', 15.00, 1),
(1, 'K2', 'Kedudukan, Kepemimpinan, dan Sistem Penjaminan Mutu', 'Kriteria evaluasi kedudukan, kepemimpinan, dan sistem penjaminan mutu', 10.00, 2),
(1, 'K3', 'Mahasiswa dan Lulusan', 'Kriteria evaluasi mahasiswa dan lulusan', 15.00, 3),
(1, 'K4', 'Sumber Daya Manusia', 'Kriteria evaluasi sumber daya manusia', 20.00, 4),
(1, 'K5', 'Kurikulum, Pembelajaran, dan Suasana Akademik', 'Kriteria evaluasi kurikulum, pembelajaran, dan suasana akademik', 20.00, 5),
(1, 'K6', 'Pembiayaan, Sarana dan Prasarana, serta Sistem Informasi', 'Kriteria evaluasi pembiayaan, sarana dan prasarana, serta sistem informasi', 20.00, 6);

-- Insert sample sub-criteria
INSERT INTO evaluation_criteria (accreditation_type_id, code, name, description, weight, parent_id, order_number) VALUES
(1, 'K1.1', 'Visi', 'Sub-kriteria visi program studi', 5.00, 1, 1),
(1, 'K1.2', 'Misi', 'Sub-kriteria misi program studi', 5.00, 1, 2),
(1, 'K1.3', 'Tujuan dan Sasaran', 'Sub-kriteria tujuan dan sasaran program studi', 5.00, 1, 3),
(1, 'K3.1', 'Kualitas Masukan Mahasiswa', 'Sub-kriteria kualitas masukan mahasiswa', 7.50, 3, 1),
(1, 'K3.2', 'Proses Pembelajaran', 'Sub-kriteria proses pembelajaran', 7.50, 3, 2);