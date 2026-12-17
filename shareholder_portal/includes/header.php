<?php
/**
 * Global Header Component with Bento Grid Styling & Dynamic Navigation
 */

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/notifications.php';

$base_url = get_base_url();
$current_user = get_logged_user($pdo);

// Notification and message counters for logged in users
$pending_grievances_count = 0;
$unread_messages_count = 0;
$unread_notifications_count = 0;

if (is_admin()) {
    $stmt = $pdo->query("SELECT COUNT(*) FROM grievances WHERE status = 'open'");
    $pending_grievances_count = $stmt->fetchColumn();

    $stmt = $pdo->query("SELECT COUNT(*) FROM contact_messages WHERE status = 'unread'");
    $unread_messages_count = $stmt->fetchColumn();

    $stmt = $pdo->query("SELECT COUNT(*) FROM notifications");
    $total_notifications_sent = $stmt->fetchColumn();
} elseif (is_shareholder()) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM grievances WHERE user_id = ? AND status != 'closed'");
    $stmt->execute([$_SESSION['user_id']]);
    $pending_grievances_count = $stmt->fetchColumn();

    $unread_notifications_count = get_unread_notifications_count($pdo, $_SESSION['user_id']);
}

$page_title = $page_title ?? 'Shareholders Service Portal';
$active_nav = $active_nav ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?> | Shareholders Portal</title>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome Icons -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.2/dist/chart.umd.min.js"></script>
    
    <!-- Custom Bento Grid CSS -->
    <link rel="stylesheet" href="<?php echo $base_url; ?>assets/css/style.css">
</head>
<body>

    <!-- Bento Top Navigation -->
    <nav class="navbar navbar-expand-lg navbar-bento py-3">
        <div class="container-fluid px-lg-4">
            <a class="navbar-brand d-flex align-items-center gap-2 fs-5" href="<?php echo $base_url; ?>index.php">
                <div class="bento-icon-box bento-icon-indigo mb-0" style="width: 38px; height: 38px;">
                    <i class="fa-solid fa-cubes-stacked fs-6"></i>
                </div>
                <span>Shareholders<span class="text-indigo ms-1">Portal</span></span>
            </a>

            <button class="navbar-toggler border-0 text-light" type="button" data-bs-dismiss="collapse" data-bs-target="#bentoNavbar" aria-controls="bentoNavbar" aria-expanded="false" aria-label="Toggle navigation">
                <i class="fa-solid fa-bars"></i>
            </button>

            <div class="collapse navbar-collapse" id="bentoNavbar">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-lg-3 gap-1">
                    <?php if (is_admin()): ?>
                        <!-- Admin Registrar Navigation -->
                        <li class="nav-item">
                            <a class="nav-link <?php echo $active_nav === 'admin_dashboard' ? 'active' : ''; ?>" href="<?php echo $base_url; ?>admin/index.php">
                                <i class="fa-solid fa-chart-pie me-1 text-secondary"></i> Overview
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo $active_nav === 'admin_companies' ? 'active' : ''; ?>" href="<?php echo $base_url; ?>admin/companies.php">
                                <i class="fa-solid fa-building me-1 text-secondary"></i> Companies
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo $active_nav === 'admin_shareholders' ? 'active' : ''; ?>" href="<?php echo $base_url; ?>admin/shareholders.php">
                                <i class="fa-solid fa-users me-1 text-secondary"></i> KYC & Shareholders
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo $active_nav === 'admin_holdings' ? 'active' : ''; ?>" href="<?php echo $base_url; ?>admin/holdings.php">
                                <i class="fa-solid fa-layer-group me-1 text-secondary"></i> Share Allotments
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo $active_nav === 'admin_voting' ? 'active' : ''; ?>" href="<?php echo $base_url; ?>admin/voting.php">
                                <i class="fa-solid fa-check-to-slot me-1 text-secondary"></i> E-Voting Tallies
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo $active_nav === 'admin_grievances' ? 'active' : ''; ?>" href="<?php echo $base_url; ?>admin/grievances.php">
                                <i class="fa-solid fa-headset me-1 text-secondary"></i> Grievances
                                <?php if ($pending_grievances_count > 0): ?>
                                    <span class="badge bg-danger rounded-pill ms-1"><?php echo $pending_grievances_count; ?></span>
                                <?php endif; ?>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo $active_nav === 'admin_messages' ? 'active' : ''; ?>" href="<?php echo $base_url; ?>admin/messages.php">
                                <i class="fa-solid fa-comments me-1 text-secondary"></i> Inquiries
                                <?php if ($unread_messages_count > 0): ?>
                                    <span class="badge bg-warning text-dark rounded-pill ms-1"><?php echo $unread_messages_count; ?></span>
                                <?php endif; ?>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo $active_nav === 'admin_notifications' ? 'active' : ''; ?>" href="<?php echo $base_url; ?>admin/notifications.php">
                                <i class="fa-solid fa-tower-broadcast me-1 text-secondary"></i> Dispatch Logs
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo $active_nav === 'admin_reports' ? 'active' : ''; ?>" href="<?php echo $base_url; ?>admin/reports.php">
                                <i class="fa-solid fa-file-contract me-1 text-secondary"></i> Reports
                            </a>
                        </li>

                    <?php elseif (is_shareholder()): ?>
                        <!-- Shareholder Navigation -->
                        <li class="nav-item">
                            <a class="nav-link <?php echo $active_nav === 'sh_dashboard' ? 'active' : ''; ?>" href="<?php echo $base_url; ?>shareholder/index.php">
                                <i class="fa-solid fa-grid-2 me-1 text-secondary"></i> Unified Bento
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo $active_nav === 'sh_portfolio' ? 'active' : ''; ?>" href="<?php echo $base_url; ?>shareholder/portfolio.php">
                                <i class="fa-solid fa-vault me-1 text-secondary"></i> Multi-Company Shares
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo $active_nav === 'sh_voting' ? 'active' : ''; ?>" href="<?php echo $base_url; ?>shareholder/voting.php">
                                <i class="fa-solid fa-vote-yea me-1 text-secondary"></i> E-Voting Center
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo $active_nav === 'sh_notifications' ? 'active' : ''; ?>" href="<?php echo $base_url; ?>shareholder/notifications.php">
                                <i class="fa-solid fa-bell me-1 text-secondary"></i> Alerts & SMS
                                <?php if ($unread_notifications_count > 0): ?>
                                    <span class="badge bg-danger rounded-pill ms-1"><?php echo $unread_notifications_count; ?></span>
                                <?php endif; ?>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo $active_nav === 'sh_grievances' ? 'active' : ''; ?>" href="<?php echo $base_url; ?>shareholder/grievances.php">
                                <i class="fa-solid fa-circle-question me-1 text-secondary"></i> Grievances
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo $active_nav === 'sh_contact' ? 'active' : ''; ?>" href="<?php echo $base_url; ?>shareholder/contact.php">
                                <i class="fa-solid fa-envelope me-1 text-secondary"></i> Contact Company
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo $active_nav === 'sh_profile' ? 'active' : ''; ?>" href="<?php echo $base_url; ?>shareholder/profile.php">
                                <i class="fa-solid fa-id-card me-1 text-secondary"></i> Profile & KYC
                            </a>
                        </li>
                    <?php else: ?>
                        <!-- Guest Navigation -->
                        <li class="nav-item">
                            <a class="nav-link <?php echo $active_nav === 'home' ? 'active' : ''; ?>" href="<?php echo $base_url; ?>index.php">
                                <i class="fa-solid fa-house me-1"></i> Home
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>

                <!-- User profile & Action buttons -->
                <div class="d-flex align-items-center gap-3">
                    <?php if (is_logged_in()): ?>
                        <?php if (is_shareholder()): ?>
                            <!-- Shareholder Bell Icon Shortcut -->
                            <a href="<?php echo $base_url; ?>shareholder/notifications.php" class="btn btn-sm btn-bento-secondary position-relative px-3 py-2" title="Price Drop & Email/SMS Alerts">
                                <i class="fa-solid fa-bell text-warning"></i>
                                <?php if ($unread_notifications_count > 0): ?>
                                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                                        <?php echo $unread_notifications_count; ?>
                                    </span>
                                <?php endif; ?>
                            </a>

                            <!-- Theme Toggle -->
                            <button type="button" class="btn btn-sm btn-bento-secondary theme-toggle" id="themeToggle" aria-label="Toggle light/dark mode">
                                <span class="d-none d-md-inline">☀️</span>
                                <span class="d-inline d-md-none">☀️</span>
                            </button>
                        <?php endif; ?>

                        <div class="dropdown">
                            <button class="btn btn-bento-secondary d-flex align-items-center gap-2 dropdown-toggle py-2 px-3" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <span class="pulse-dot online"></span>
                                <span class="fw-semibold text-light small"><?php echo htmlspecialchars($current_user['name'] ?? 'User'); ?></span>
                                <?php if (is_admin()): ?>
                                    <span class="badge bento-badge-indigo ms-1">Registrar RTA</span>
                                <?php else: ?>
                                    <span class="badge bento-badge-info ms-1">Shareholder</span>
                                <?php endif; ?>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-dark dropdown-menu-end shadow-lg bento-modal p-2 mt-2" style="min-width: 220px;">
                                <li>
                                    <div class="px-3 py-2 border-bottom border-secondary mb-1">
                                        <div class="small text-secondary">Signed in as</div>
                                        <div class="fw-bold text-light text-truncate"><?php echo htmlspecialchars($current_user['email']); ?></div>
                                        <?php if (is_shareholder()): ?>
                                            <div class="small text-muted mt-1">Folio: <?php echo htmlspecialchars($current_user['folio_number'] ?? 'N/A'); ?></div>
                                        <?php endif; ?>
                                    </div>
                                </li>
                                <?php if (is_shareholder()): ?>
                                    <li><a class="dropdown-item rounded-2 py-2" href="<?php echo $base_url; ?>shareholder/notifications.php"><i class="fa-solid fa-bell me-2 text-warning"></i>Alerts & Phone SMS</a></li>
                                    <li><a class="dropdown-item rounded-2 py-2" href="<?php echo $base_url; ?>shareholder/profile.php"><i class="fa-solid fa-user-gear me-2 text-info"></i>KYC & Profile</a></li>
                                    <li><a class="dropdown-item rounded-2 py-2" href="<?php echo $base_url; ?>shareholder/portfolio.php"><i class="fa-solid fa-wallet me-2 text-success"></i>My Holdings</a></li>
                                <?php else: ?>
                                    <li><a class="dropdown-item rounded-2 py-2" href="<?php echo $base_url; ?>admin/notifications.php"><i class="fa-solid fa-tower-broadcast me-2 text-info"></i>Broadcast Logs</a></li>
                                    <li><a class="dropdown-item rounded-2 py-2" href="<?php echo $base_url; ?>admin/shareholders.php"><i class="fa-solid fa-users-gear me-2 text-warning"></i>KYC Approvals</a></li>
                                <?php endif; ?>
                                <li><hr class="dropdown-divider border-secondary"></li>
                                <li><a class="dropdown-item text-danger rounded-2 py-2" href="<?php echo $base_url; ?>auth/logout.php"><i class="fa-solid fa-arrow-right-from-bracket me-2"></i>Sign Out</a></li>
                            </ul>
                        </div>
                    <?php else: ?>
                        <a href="<?php echo $base_url; ?>auth/login.php" class="btn btn-bento-secondary px-3 py-2">
                            <i class="fa-solid fa-arrow-right-to-bracket me-1"></i> Sign In
                        </a>
                        <a href="<?php echo $base_url; ?>auth/register.php" class="btn btn-bento-primary px-3 py-2">
                            <i class="fa-solid fa-user-plus me-1"></i> Register
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Container -->
    <main class="container-fluid px-lg-4 py-4 flex-grow-1">
        <?php display_flash(); ?>

<script>
document.addEventListener('DOMContentLoaded', () => {
    // Theme toggle functionality
    const themeToggle = document.getElementById('themeToggle');
    if (themeToggle) {
        // Check for saved theme or prefers-color-scheme
        const savedTheme = localStorage.getItem('theme');
        const prefersLight = window.matchMedia('(prefers-color-scheme: light)').matches;

        if (savedTheme === 'light' || (!savedTheme && prefersLight)) {
            document.body.classList.add('light-mode');
            themeToggle.innerHTML = '<span class="d-none d-md-inline">🌙</span><span class="d-inline d-md-none">🌙</span>';
        }

        themeToggle.addEventListener('click', () => {
            if (document.body.classList.contains('light-mode')) {
                document.body.classList.remove('light-mode');
                localStorage.setItem('theme', 'dark');
                themeToggle.innerHTML = '<span class="d-none d-md-inline">☀️</span><span class="d-inline d-md-none">☀️</span>';
            } else {
                document.body.classList.add('light-mode');
                localStorage.setItem('theme', 'light');
                themeToggle.innerHTML = '<span class="d-none d-md-inline">🌙</span><span class="d-inline d-md-none">🌙</span>';
            }
        });
    }
});
</script>
