<?php
/**
 * LPM University System - Sidebar Navigation
 * Left sidebar with navigation menu organized by categories
 */
?>
<!-- Sidebar -->
<nav id="sidebar" class="sidebar bg-white shadow-sm">
    <div class="sidebar-header p-3 border-bottom">
        <div class="d-flex align-items-center">
            <img src="<?php echo BASE_URL; ?>/assets/img/university-logo.png" 
                 alt="University Logo" class="me-3" width="40" height="40">
            <div>
                <h6 class="mb-0 fw-bold"><?php echo APP_NAME_SHORT; ?></h6>
                <small class="text-muted">Quality Assurance</small>
            </div>
        </div>
    </div>
    
    <div class="sidebar-content">
        <!-- Main Menu -->
        <div class="menu-section">
            <div class="menu-title">Main Menu</div>
            <ul class="menu-list">
                <li class="menu-item">
                    <a href="<?php echo BASE_URL; ?>" class="menu-link <?php echo isCurrentPage('index.php') ? 'active' : ''; ?>">
                        <i class="fas fa-tachometer-alt menu-icon"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                
                <!-- Accreditation Management -->
                <?php if (hasPermission('accreditation_view')): ?>
                <li class="menu-item">
                    <a href="#" class="menu-link menu-toggle <?php echo isCurrentModule('accreditation') ? 'active' : ''; ?>">
                        <i class="fas fa-certificate menu-icon"></i>
                        <span>Accreditation</span>
                        <i class="fas fa-chevron-down menu-arrow"></i>
                    </a>
                    <ul class="menu-submenu">
                        <li class="menu-item">
                            <a href="<?php echo BASE_URL; ?>/modules/accreditation/" class="menu-link">
                                <i class="fas fa-list me-2"></i>All Programs
                            </a>
                        </li>
                        <?php if (hasPermission('accreditation_create')): ?>
                        <li class="menu-item">
                            <a href="<?php echo BASE_URL; ?>/modules/accreditation/add.php" class="menu-link">
                                <i class="fas fa-plus me-2"></i>Add New
                            </a>
                        </li>
                        <?php endif; ?>
                        <li class="menu-item">
                            <a href="<?php echo BASE_URL; ?>/modules/accreditation/calendar.php" class="menu-link">
                                <i class="fas fa-calendar me-2"></i>Schedule
                            </a>
                        </li>
                        <li class="menu-item">
                            <a href="<?php echo BASE_URL; ?>/modules/accreditation/statistics.php" class="menu-link">
                                <i class="fas fa-chart-pie me-2"></i>Statistics
                            </a>
                        </li>
                    </ul>
                </li>
                <?php endif; ?>
                
                <!-- Evaluation Management -->
                <?php if (hasPermission('evaluation_view')): ?>
                <li class="menu-item">
                    <a href="#" class="menu-link menu-toggle <?php echo isCurrentModule('evaluation') ? 'active' : ''; ?>">
                        <i class="fas fa-clipboard-check menu-icon"></i>
                        <span>Evaluation</span>
                        <i class="fas fa-chevron-down menu-arrow"></i>
                    </a>
                    <ul class="menu-submenu">
                        <li class="menu-item">
                            <a href="<?php echo BASE_URL; ?>/modules/evaluation/" class="menu-link">
                                <i class="fas fa-list me-2"></i>All Evaluations
                            </a>
                        </li>
                        <?php if (hasPermission('evaluation_create')): ?>
                        <li class="menu-item">
                            <a href="<?php echo BASE_URL; ?>/modules/evaluation/add.php" class="menu-link">
                                <i class="fas fa-plus me-2"></i>Add New
                            </a>
                        </li>
                        <?php endif; ?>
                        <li class="menu-item">
                            <a href="<?php echo BASE_URL; ?>/modules/evaluation/criteria.php" class="menu-link">
                                <i class="fas fa-checklist me-2"></i>Criteria
                            </a>
                        </li>
                        <li class="menu-item">
                            <a href="<?php echo BASE_URL; ?>/modules/evaluation/scores.php" class="menu-link">
                                <i class="fas fa-chart-line me-2"></i>Scores
                            </a>
                        </li>
                    </ul>
                </li>
                <?php endif; ?>
                
                <!-- Faculty & Study Programs -->
                <?php if (hasPermission('faculty_view')): ?>
                <li class="menu-item">
                    <a href="#" class="menu-link menu-toggle <?php echo isCurrentModule('faculty') || isCurrentModule('program') ? 'active' : ''; ?>">
                        <i class="fas fa-university menu-icon"></i>
                        <span>Faculty & Programs</span>
                        <i class="fas fa-chevron-down menu-arrow"></i>
                    </a>
                    <ul class="menu-submenu">
                        <li class="menu-item">
                            <a href="<?php echo BASE_URL; ?>/modules/faculty/" class="menu-link">
                                <i class="fas fa-building me-2"></i>Faculties
                            </a>
                        </li>
                        <li class="menu-item">
                            <a href="<?php echo BASE_URL; ?>/modules/program/" class="menu-link">
                                <i class="fas fa-graduation-cap me-2"></i>Study Programs
                            </a>
                        </li>
                        <?php if (hasPermission('faculty_create')): ?>
                        <li class="menu-item">
                            <a href="<?php echo BASE_URL; ?>/modules/faculty/add.php" class="menu-link">
                                <i class="fas fa-plus me-2"></i>Add Faculty
                            </a>
                        </li>
                        <li class="menu-item">
                            <a href="<?php echo BASE_URL; ?>/modules/program/add.php" class="menu-link">
                                <i class="fas fa-plus me-2"></i>Add Program
                            </a>
                        </li>
                        <?php endif; ?>
                    </ul>
                </li>
                <?php endif; ?>
                
                <!-- Documents -->
                <?php if (hasPermission('document_view')): ?>
                <li class="menu-item">
                    <a href="<?php echo BASE_URL; ?>/modules/documents/" class="menu-link <?php echo isCurrentModule('documents') ? 'active' : ''; ?>">
                        <i class="fas fa-folder-open menu-icon"></i>
                        <span>Documents</span>
                    </a>
                </li>
                <?php endif; ?>
                
                <!-- Reports -->
                <?php if (hasPermission('report_view')): ?>
                <li class="menu-item">
                    <a href="#" class="menu-link menu-toggle <?php echo isCurrentModule('reports') ? 'active' : ''; ?>">
                        <i class="fas fa-chart-bar menu-icon"></i>
                        <span>Reports</span>
                        <i class="fas fa-chevron-down menu-arrow"></i>
                    </a>
                    <ul class="menu-submenu">
                        <li class="menu-item">
                            <a href="<?php echo BASE_URL; ?>/modules/reports/accreditation.php" class="menu-link">
                                <i class="fas fa-certificate me-2"></i>Accreditation Reports
                            </a>
                        </li>
                        <li class="menu-item">
                            <a href="<?php echo BASE_URL; ?>/modules/reports/evaluation.php" class="menu-link">
                                <i class="fas fa-clipboard-check me-2"></i>Evaluation Reports
                            </a>
                        </li>
                        <li class="menu-item">
                            <a href="<?php echo BASE_URL; ?>/modules/reports/statistics.php" class="menu-link">
                                <i class="fas fa-chart-pie me-2"></i>Statistics
                            </a>
                        </li>
                        <li class="menu-item">
                            <a href="<?php echo BASE_URL; ?>/modules/reports/export.php" class="menu-link">
                                <i class="fas fa-download me-2"></i>Export Data
                            </a>
                        </li>
                    </ul>
                </li>
                <?php endif; ?>
            </ul>
        </div>
        
        <!-- System Management -->
        <?php if (hasPermission('user_view') || hasPermission('setting_view')): ?>
        <div class="menu-section">
            <div class="menu-title">System Management</div>
            <ul class="menu-list">
                <?php if (hasPermission('user_view')): ?>
                <li class="menu-item">
                    <a href="<?php echo BASE_URL; ?>/modules/users/" class="menu-link <?php echo isCurrentModule('users') ? 'active' : ''; ?>">
                        <i class="fas fa-users menu-icon"></i>
                        <span>Users</span>
                    </a>
                </li>
                <?php endif; ?>
                
                <?php if (hasPermission('setting_view')): ?>
                <li class="menu-item">
                    <a href="<?php echo BASE_URL; ?>/modules/settings/" class="menu-link <?php echo isCurrentModule('settings') ? 'active' : ''; ?>">
                        <i class="fas fa-cog menu-icon"></i>
                        <span>Settings</span>
                    </a>
                </li>
                <?php endif; ?>
                
                <?php if (hasPermission('activity_view')): ?>
                <li class="menu-item">
                    <a href="<?php echo BASE_URL; ?>/modules/activity/" class="menu-link <?php echo isCurrentModule('activity') ? 'active' : ''; ?>">
                        <i class="fas fa-history menu-icon"></i>
                        <span>Activity Log</span>
                    </a>
                </li>
                <?php endif; ?>
                
                <?php if (hasPermission('backup_view')): ?>
                <li class="menu-item">
                    <a href="<?php echo BASE_URL; ?>/modules/backup/" class="menu-link <?php echo isCurrentModule('backup') ? 'active' : ''; ?>">
                        <i class="fas fa-database menu-icon"></i>
                        <span>Backup & Restore</span>
                    </a>
                </li>
                <?php endif; ?>
            </ul>
        </div>
        <?php endif; ?>
    </div>
    
    <!-- Sidebar Footer -->
    <div class="sidebar-footer p-3 border-top">
        <div class="d-flex align-items-center">
            <div class="flex-grow-1">
                <small class="text-muted">Version <?php echo APP_VERSION; ?></small>
            </div>
            <div class="dropdown">
                <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" 
                        data-bs-toggle="dropdown" title="Quick Links">
                    <i class="fas fa-ellipsis-v"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>/modules/help/">
                        <i class="fas fa-question-circle me-2"></i>Help
                    </a></li>
                    <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>/modules/about/">
                        <i class="fas fa-info-circle me-2"></i>About
                    </a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>/logout.php">
                        <i class="fas fa-sign-out-alt me-2"></i>Logout
                    </a></li>
                </ul>
            </div>
        </div>
    </div>
</nav>

<!-- Sidebar Toggle Button -->
<button id="sidebar-toggle" class="sidebar-toggle btn btn-primary btn-sm">
    <i class="fas fa-bars"></i>
</button>

<script>
// Sidebar functionality
document.addEventListener('DOMContentLoaded', function() {
    const sidebar = document.getElementById('sidebar');
    const sidebarToggle = document.getElementById('sidebar-toggle');
    const mainContent = document.querySelector('.main-content');
    
    // Toggle sidebar
    sidebarToggle.addEventListener('click', function() {
        sidebar.classList.toggle('collapsed');
        if (mainContent) {
            mainContent.classList.toggle('sidebar-collapsed');
        }
        localStorage.setItem('sidebar-collapsed', sidebar.classList.contains('collapsed'));
    });
    
    // Load saved state
    const isCollapsed = localStorage.getItem('sidebar-collapsed') === 'true';
    if (isCollapsed) {
        sidebar.classList.add('collapsed');
        if (mainContent) {
            mainContent.classList.add('sidebar-collapsed');
        }
    }
    
    // Menu toggle functionality
    const menuToggles = document.querySelectorAll('.menu-toggle');
    menuToggles.forEach(toggle => {
        toggle.addEventListener('click', function(e) {
            e.preventDefault();
            const submenu = this.nextElementSibling;
            const arrow = this.querySelector('.menu-arrow');
            
            if (submenu) {
                submenu.classList.toggle('show');
                arrow.classList.toggle('fa-chevron-down');
                arrow.classList.toggle('fa-chevron-up');
                
                // Save state
                const menuId = this.textContent.trim().toLowerCase().replace(/\s+/g, '-');
                localStorage.setItem('menu-' + menuId, submenu.classList.contains('show'));
            }
        });
    });
    
    // Restore menu states
    menuToggles.forEach(toggle => {
        const menuId = toggle.textContent.trim().toLowerCase().replace(/\s+/g, '-');
        const isOpen = localStorage.getItem('menu-' + menuId) === 'true';
        if (isOpen) {
            const submenu = toggle.nextElementSibling;
            const arrow = toggle.querySelector('.menu-arrow');
            if (submenu) {
                submenu.classList.add('show');
                arrow.classList.remove('fa-chevron-down');
                arrow.classList.add('fa-chevron-up');
            }
        }
    });
});
</script>