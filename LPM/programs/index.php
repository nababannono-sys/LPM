<?php
session_start();
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

// Check authentication and authorization
if (!isLoggedIn()) {
    redirect(BASE_URL . 'auth/login.php');
}

if (!hasRole('admin') && !hasRole('manager')) {
    setErrorMessage('Anda tidak memiliki izin untuk mengakses halaman ini.');
    redirect(BASE_URL . 'index.php');
}

// Include header
$pageTitle = 'Manajemen Program Studi';
include __DIR__ . '/../includes/header.php';

// Initialize database
$db = Database::getInstance();

// Handle actions
$action = $_GET['action'] ?? 'list';
$programId = $_GET['id'] ?? 0;

switch ($action) {
    case 'add':
        include 'add.php';
        break;
    case 'edit':
        include 'edit.php';
        break;
    case 'delete':
        include 'delete.php';
        break;
    case 'view':
        include 'view.php';
        break;
    default:
        // List programs
        $sql = "SELECT ap.*, u.full_name as coordinator_name 
                FROM accreditation_programs ap 
                LEFT JOIN users u ON ap.coordinator_id = u.id 
                WHERE ap.is_active = 1 
                ORDER BY ap.program_name";
        $stmt = $db->query($sql);
        $programs = $stmt ? $stmt->fetchAll() : [];
        ?>
        
        <div class="container-fluid">
            <div class="row">
                <?php include __DIR__ . '/../includes/sidebar.php'; ?>
                
                <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                        <h1 class="h2">Manajemen Program Studi</h1>
                        <div class="btn-toolbar mb-2 mb-md-0">
                            <a href="?action=add" class="btn btn-primary btn-sm">
                                <i class="fas fa-plus me-1"></i>Tambah Program Studi
                            </a>
                        </div>
                    </div>

                    <!-- Alert messages -->
                    <?php if (isset($_SESSION['success_message'])): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <?= clean($_SESSION['success_message']); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                        <?php unset($_SESSION['success_message']); ?>
                    <?php endif; ?>

                    <?php if (isset($_SESSION['error_message'])): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <?= clean($_SESSION['error_message']); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                        <?php unset($_SESSION['error_message']); ?>
                    <?php endif; ?>

                    <div class="card shadow mb-4">
                        <div class="card-header py-3">
                            <h6 class="m-0 font-weight-bold text-primary">Daftar Program Studi</h6>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-bordered" id="programsTable" width="100%" cellspacing="0">
                                    <thead>
                                        <tr>
                                            <th>Kode</th>
                                            <th>Nama Program</th>
                                            <th>Fakultas</th>
                                            <th>Koordinator</th>
                                            <th>Status</th>
                                            <th>Target Tanggal</th>
                                            <th>Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($programs as $program): ?>
                                            <tr>
                                                <td><?= clean($program['program_code']); ?></td>
                                                <td><?= clean($program['program_name']); ?></td>
                                                <td><?= clean($program['faculty']); ?></td>
                                                <td><?= clean($program['coordinator_name'] ?? '-'); ?></td>
                                                <td>
                                                    <span class="badge badge-<?= getStatusBadgeClass($program['current_status']); ?>">
                                                        <?= getStatusLabel($program['current_status']); ?>
                                                    </span>
                                                </td>
                                                <td><?= formatDate($program['target_date']); ?></td>
                                                <td>
                                                    <div class="btn-group" role="group">
                                                        <a href="?action=view&id=<?= $program['id']; ?>" class="btn btn-info btn-sm" title="Lihat Detail">
                                                            <i class="fas fa-eye"></i>
                                                        </a>
                                                        <a href="?action=edit&id=<?= $program['id']; ?>" class="btn btn-warning btn-sm" title="Edit">
                                                            <i class="fas fa-edit"></i>
                                                        </a>
                                                        <button type="button" class="btn btn-danger btn-sm delete-btn" 
                                                                data-id="<?= $program['id']; ?>" 
                                                                data-name="<?= clean($program['program_name']); ?>"
                                                                title="Hapus">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </main>
            </div>
        </div>
        
        <?php
        break;
}

include __DIR__ . '/../includes/footer.php';
?>