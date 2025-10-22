# LPM University System

Sistem Manajemen Penjaminan Mutu untuk Lembaga Penjaminan Mutu (LPM) Universitas.

## Fitur Utama

### 1. Manajemen Program Studi
- Tambah, edit, dan hapus program studi
- Monitoring status akreditasi
- Penjadwalan target akreditasi
- Manajemen dokumen pendukung

### 2. Sistem Evaluasi
- Kriteria evaluasi yang dapat dikustomisasi
- Penilaian berbasis standar nasional
- Tracking progress evaluasi
- Sistem approval multi-level

### 3. Manajemen Pengguna
- Role-based access control (RBAC)
- Admin, Manager, Evaluator, Staff
- Audit trail aktivitas
- Manajemen profil pengguna

### 4. Laporan dan Analisis
- Dashboard interaktif
- Laporan akreditasi bulanan
- Statistik evaluasi
- Export PDF dan Excel
- Grafik dan chart

### 5. Notifikasi
- Email notification system
- In-app notifications
- Reminder jatuh tempo
- Status update alerts

## Teknologi yang Digunakan

- **Backend**: PHP 8.0+
- **Database**: MySQL 8.0+
- **Frontend**: Bootstrap 5, jQuery, Chart.js
- **Template Engine**: Native PHP
- **Security**: CSRF Protection, XSS Prevention, SQL Injection Prevention
- **PDF Generation**: mPDF
- **Email**: PHPMailer

## Persyaratan Sistem

- PHP 8.0 atau lebih tinggi
- MySQL 8.0 atau lebih tinggi
- Apache/Nginx Web Server
- Composer (untuk dependency management)
- PHP Extensions:
  - PDO
  - PDO_MySQL
  - mbstring
  - openssl
  - gd
  - zip
  - curl

## Instalasi

### 1. Clone Repository
```bash
git clone https://github.com/yourusername/lpm-university-system.git
cd lpm-university-system
```

### 2. Install Dependencies
```bash
composer install
```

### 3. Setup Database
- Import database dari `database/lpm_university.sql`
- Update konfigurasi database di `config/config.php`

### 4. Konfigurasi Environment
- Copy `.env.example` ke `.env`
- Update konfigurasi sesuai kebutuhan

### 5. Setup Permissions
```bash
chmod 755 uploads/
chmod 755 cache/
chmod 755 logs/
```

### 6. Konfigurasi Web Server
- Point document root ke folder `public/`
- Pastikan `.htaccess` dapat digunakan

## Struktur Direktori