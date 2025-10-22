<?php
/**
 * LPM University System - Main Dashboard
 * Main dashboard page for the LPM University Quality Assurance System
 */

session_start();
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth_functions.php';

// Check if user is logged in
if (!isLoggedIn()) {
    header('Location: auth/login.php');
    exit();
}

// Get current user
$currentUser = getUserById($_SESSION['user_id']);

// Check if user is active
if (!isUserActive($currentUser['id'])) {
    session_destroy();
    header('Location: auth/login.php?error=account_inactive');
    exit();
}

// Log activity
logActivity($currentUser['id'], 'view_dashboard', 'dashboard', 'User accessed dashboard');

// Get dashboard statistics
try {
    $db = getDbConnection();
    
    // Get total programs
    $stmt = $db->query("SELECT COUNT(*) as total FROM accreditation_programs");
    $totalPrograms = $stmt->fetch()['total'];
    
    // Get active programs
    $stmt = $db->query("SELECT COUNT(*) as total FROM accreditation_programs WHERE status IN ('Active', 'In Progress')");
    $activePrograms = $stmt->fetch()['total'];
    
    // Get completed programs
    $stmt = $db->query("SELECT COUNT(*) as total FROM accreditation_programs WHERE status = 'Completed'");
    $completedPrograms = $stmt->fetch()['total'];
    
    // Get total users
    $stmt = $db->query("SELECT COUNT(*) as total FROM users WHERE is_active = 1");
    $totalUsers = $stmt->fetch()['total'];
    
    // Get recent programs
    $stmt = $db->query("
        SELECT ap.*, sp.name as study_program_name, f.name as faculty_name
        FROM accreditation_programs ap
        JOIN study_programs sp ON ap.study_program_id = sp.id
        JOIN faculties f ON sp.faculty_id = f.id
        ORDER BY ap.created_at DESC
        LIMIT 5
    ");
    $recentPrograms = $stmt->fetchAll();
    
    // Get recent activities
    $stmt = $db->prepare("
        SELECT al.*, u.full_name, u.username
        FROM activity_logs al
        JOIN users u ON al.user_id = u.id
        ORDER BY al.created_at DESC
        LIMIT 10
    ");
    $stmt->execute();
    $recentActivities = $stmt->fetchAll();
    
    // Get pending evaluations
    $stmt = $db->prepare("
        SELECT COUNT(*) as total
        FROM evaluation_documents ed
        WHERE ed.status = 'Submitted'
    ");
    $stmt->execute();
    $pendingEvaluations = $stmt->fetch()['total'];
    
} catch (Exception $e) {
    error_log("Dashboard error: " . $e->getMessage());
    $totalPrograms = 0;
    $activePrograms = 0;
    $completedPrograms = 0;
    $totalUsers = 0;
    $recentPrograms = [];
    $recentActivities = [];
    $pendingEvaluations = 0;
}

// Set page title
$pageTitle = 'Dashboard - ' . APP_NAME;

// Include header
include __DIR__ . '/includes/header.php';
?>

<body>
    <!-- Navigation -->
    <?php include __DIR__ . '/includes/navbar.php'; ?>
    
    <!-- Sidebar -->
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    
    <!-- Main Content -->
    <main class="main-content">
        <div class="container-fluid">
            <!-- Page Header -->
            <div class="page-header">
                <div class="row align-items-center">
                    <div class="col">
                        <h1 class="page-header-title">Dashboard</h1>
                        <?php echo generateBreadcrumb([
                            ['title' => 'Dashboard', 'url' => '#']
                        ]); ?>
                    </div>
                    <div class="col-auto">
                        <div class="dropdown">
                            <button type="button" class="btn btn-primary dropdown-toggle" data-bs-toggle="dropdown">
                                <i class="bi bi-plus-circle me-1"></i> Quick Actions
                            </button>
                            <div class="dropdown-menu dropdown-menu-end">
                                <?php if (hasPermission('programs.create')): ?>
                                    <a class="dropdown-item" href="programs/create.php">
                                        <i class="bi bi-file-earmark-plus me-2"></i> New Program
                                    </a>
                                <?php endif; ?>
                                <?php if (hasPermission('users.create')): ?>
                                    <a class="dropdown-item" href="users/create.php">
                                        <i class="bi bi-person-plus me-2"></i> New User
                                    </a>
                                <?php endif; ?>
                                <div class="dropdown-divider"></div>
                                <a class="dropdown-item" href="reports/index.php">
                                    <i class="bi bi-file-text me-2"></i> View Reports
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Flash Messages -->
            <?php echo displayFlashMessage(); ?>
            
            <!-- Statistics Cards -->
            <div class="row mb-4">
                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="card h-100">
                        <div class="card-body">
                            <div class="row align-items-center">
                                <div class="col">
                                    <h6 class="text-xs fw-semibold text-uppercase mb-1">Total Programs</h6>
                                    <h4 class="h4 mb-0"><?php echo number_format($totalPrograms); ?></h4>
                                    <small class="text-muted">All accreditation programs</small>
                                </div>
                                <div class="col-auto">
                                    <div class="bg-primary bg-opacity-10 rounded-3 p-3">
                                        <i class="bi bi-journal-text text-primary fs-4"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="card h-100">
                        <div class="card-body">
                            <div class="row align-items-center">
                                <div class="col">
                                    <h6 class="text-xs fw-semibold text-uppercase mb-1">Active Programs</h6>
                                    <h4 class="h4 mb-0"><?php echo number_format($activePrograms); ?></h4>
                                    <small class="text-muted">Currently running</small>
                                </div>
                                <div class="col-auto">
                                    <div class="bg-success bg-opacity-10 rounded-3 p-3">
                                        <i class="bi bi-check-circle text-success fs-4"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="card h-100">
                        <div class="card-body">
                            <div class="row align-items-center">
                                <div class="col">
                                    <h6 class="text-xs fw-semibold text-uppercase mb-1">Completed Programs</h6>
                                    <h4 class="h4 mb-0"><?php echo number_format($completedPrograms); ?></h4>
                                    <small class="text-muted">Successfully finished</small>
                                </div>
                                <div class="col-auto">
                                    <div class="bg-info bg-opacity-10 rounded-3 p-3">
                                        <i class="bi bi-award text-info fs-4"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="card h-100">
                        <div class="card-body">
                            <div class="row align-items-center">
                                <div class="col">
                                    <h6 class="text-xs fw-semibold text-uppercase mb-1">Pending Evaluations</h6>
                                    <h4 class="h4 mb-0"><?php echo number_format($pendingEvaluations); ?></h4>
                                    <small class="text-muted">Awaiting review</small>
                                </div>
                                <div class="col-auto">
                                    <div class="bg-warning bg-opacity-10 rounded-3 p-3">
                                        <i class="bi bi-clock text-warning fs-4"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <!-- Recent Programs -->
                <div class="col-lg-8 mb-4">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="card-title mb-0">Recent Programs</h5>
                            <a href="programs/index.php" class="btn btn-sm btn-outline-primary">View All</a>
                        </div>
                        <div class="card-body">
                            <?php if (empty($recentPrograms)): ?>
                                <div class="text-center py-4">
                                    <i class="bi bi-inbox display-4 text-muted"></i>
                                    <p class="text-muted mt-2">No recent programs found</p>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Program Code</th>
                                                <th>Program Name</th>
                                                <th>Faculty</th>
                                                <th>Status</th>
                                                <th>Target Date</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($recentPrograms as $program): ?>
                                                <tr>
                                                    <td>
                                                        <a href="programs/view.php?id=<?php echo $program['id']; ?>">
                                                            <?php echo htmlspecialchars($program['program_code']); ?>
                                                        </a>
                                                    </td>
                                                    <td><?php echo htmlspecialchars($program['program_name']); ?></td>
                                                    <td><?php echo htmlspecialchars($program['faculty_name']); ?></td>
                                                    <td>
                                                        <?php 
                                                        $badgeClass = [
                                                            'Draft' => 'bg-secondary',
                                                            'Active' => 'bg-primary',
                                                            'In Progress' => 'bg-warning',
                                                            'Completed' => 'bg-success',
                                                            'Cancelled' => 'bg-danger'
                                                        ];
                                                        ?>
                                                        <span class="badge <?php echo $badgeClass[$program['status']] ?? 'bg-secondary'; ?>">
                                                            <?php echo htmlspecialchars($program['status']); ?>
                                                        </span>
                                                    </td>
                                                    <td><?php echo formatDate($program['target_date']); ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Recent Activities -->
                <div class="col-lg-4 mb-4">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="card-title mb-0">Recent Activities</h5>
                            <a href="activity_logs.php" class="btn btn-sm btn-outline-primary">View All</a>
                        </div>
                        <div class="card-body">
                            <?php if (empty($recentActivities)): ?>
                                <div class="text-center py-4">
                                    <i class="bi bi-inbox display-4 text-muted"></i>
                                    <p class="text-muted mt-2">No recent activities</p>
                                </div>
                            <?php else: ?>
                                <div class="timeline">
                                    <?php foreach ($recentActivities as $activity): ?>
                                        <div class="timeline-item">
                                            <div class="timeline-marker"></div>
                                            <div class="timeline-content">
                                                <h6 class="timeline-title"><?php echo htmlspecialchars($activity['action']); ?></h6>
                                                <p class="timeline-text">
                                                    <?php echo htmlspecialchars($activity['description']); ?>
                                                </p>
                                                <small class="timeline-time">
                                                    <i class="bi bi-clock me-1"></i>
                                                    <?php echo formatDateTime($activity['created_at']); ?>
                                                </small>
                                                <small class="text-muted d-block">
                                                    by <?php echo htmlspecialchars($activity['full_name']); ?>
                                                </small>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Quick Stats Charts -->
            <div class="row">
                <div class="col-lg-6 mb-4">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">Programs by Status</h5>
                        </div>
                        <div class="card-body">
                            <canvas id="programsChart" height="300"></canvas>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6 mb-4">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">Monthly Activity</h5>
                        </div>
                        <div class="card-body">
                            <canvas id="activityChart" height="300"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
    
    <!-- Footer -->
    <?php include __DIR__ . '/includes/footer.php'; ?>
    
    <!-- JavaScript for charts -->
    <script>
        // Programs by Status Chart
        const programsCtx = document.getElementById('programsChart').getContext('2d');
        const programsChart = new Chart(programsCtx, {
            type: 'doughnut',
            data: {
                labels: ['Active', 'In Progress', 'Completed', 'Draft', 'Cancelled'],
                datasets: [{
                    data: [
                        <?php echo $activePrograms; ?>,
                        <?php 
                        $stmt = $db->query("SELECT COUNT(*) as total FROM accreditation_programs WHERE status = 'In Progress'");
                        echo $stmt->fetch()['total'];
                        ?>,
                        <?php echo $completedPrograms; ?>,
                        <?php 
                        $stmt = $db->query("SELECT COUNT(*) as total FROM accreditation_programs WHERE status = 'Draft'");
                        echo $stmt->fetch()['total'];
                        ?>,
                        <?php 
                        $stmt = $db->query("SELECT COUNT(*) as total FROM accreditation_programs WHERE status = 'Cancelled'");
                        echo $stmt->fetch()['total'];
                        ?>
                    ],
                    backgroundColor: [
                        '#0d6efd',
                        '#ffc107',
                        '#198754',
                        '#6c757d',
                        '#dc3545'
                    ]
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });
        
        // Monthly Activity Chart
        const activityCtx = document.getElementById('activityChart').getContext('2d');
        const activityChart = new Chart(activityCtx, {
            type: 'line',
            data: {
                labels: [
                    '<?php echo date('M', strtotime('-5 months')); ?>',
                    '<?php echo date('M', strtotime('-4 months')); ?>',
                    '<?php echo date('M', strtotime('-3 months')); ?>',
                    '<?php echo date('M', strtotime('-2 months')); ?>',
                    '<?php echo date('M', strtotime('-1 month')); ?>',
                    '<?php echo date('M'); ?>'
                ],
                datasets: [{
                    label: 'Activities',
                    data: [
                        <?php 
                        for ($i = 5; $i >= 0; $i--) {
                            $month = date('Y-m', strtotime("-$i months"));
                            $stmt = $db->prepare("SELECT COUNT(*) as total FROM activity_logs WHERE DATE_FORMAT(created_at, '%Y-%m') = ?");
                            $stmt->execute([$month]);
                            echo $stmt->fetch()['total'];
                            if ($i > 0) echo ',';
                        }
                        ?>
                    ],
                    borderColor: '#0d6efd',
                    backgroundColor: 'rgba(13, 110, 253, 0.1)',
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
    </script>
</body>
</html>