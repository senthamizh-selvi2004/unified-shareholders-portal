<?php
/**
 * Public Landing Gateway & Bento Grid Showcase Page
 */

$page_title = 'Consolidated Multi-Company Shareholders Portal';
$active_nav = 'home';

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

// Fetch demo market stats for public showcase
$companies = $pdo->query("SELECT * FROM companies ORDER BY market_price DESC LIMIT 4")->fetchAll();
$total_companies = $pdo->query("SELECT COUNT(*) FROM companies")->fetchColumn();
$total_resolutions = $pdo->query("SELECT COUNT(*) FROM resolutions WHERE status = 'active'")->fetchColumn();
$total_shareholders = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'shareholder'")->fetchColumn();

require_once __DIR__ . '/includes/header.php';
?>

<!-- =========================================================================
     Hero Bento Grid Section (Apple & Linear Style)
     ========================================================================= -->
<div class="bento-grid my-3">
    
    <!-- Hero Main Bento (Span 8) -->
    <div class="bento-card bento-card-hero col-span-8 p-4 p-md-5 d-flex flex-column justify-content-between">
        <div>
            <!-- Top Chips -->
            <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                <span class="badge bento-badge-indigo"><i class="fa-solid fa-layer-group me-1"></i> Multi-Company RTA Depository</span>
                <span class="badge bento-badge-success"><i class="fa-solid fa-shield-halved me-1"></i> 100% Depository Verified</span>
                <span class="badge bento-badge-danger"><i class="fa-solid fa-bell me-1"></i> Live SMS Drop Alerts</span>
            </div>
            
            <h1 class="fw-extrabold text-light display-5 mb-3" style="letter-spacing: -1.5px; line-height: 1.15;">
                All Your Company Shares.<br>
                <span style="background: linear-gradient(135deg, #818cf8 0%, #38bdf8 50%, #34d399 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">
                    One Single Portal. One Password.
                </span>
            </h1>
            
            <p class="text-secondary fs-6 col-lg-11 mb-4 lh-lg">
                Consolidate your equity investments across all registered corporations into a single interactive Bento dashboard. Receive instant <strong>Email & Phone SMS alerts</strong> if shares drop, cast weighted AGM votes, and resolve grievances directly with Company Registrars.
            </p>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-3 pt-3 border-top border-secondary border-opacity-25">
            <?php if (is_logged_in()): ?>
                <?php if (is_admin()): ?>
                    <a href="admin/index.php" class="btn btn-bento-primary px-4 py-3 fs-6">
                        <i class="fa-solid fa-gauge-high me-2"></i> Enter Registrar Command Center
                    </a>
                <?php else: ?>
                    <a href="shareholder/index.php" class="btn btn-bento-primary px-4 py-3 fs-6">
                        <i class="fa-solid fa-vault me-2"></i> Open My Shareholder Portfolio
                    </a>
                <?php endif; ?>
            <?php else: ?>
                <a href="auth/login.php" class="btn btn-bento-primary px-4 py-3 fs-6">
                    <i class="fa-solid fa-arrow-right-to-bracket me-2"></i> Sign In to Portal
                </a>
                <a href="auth/register.php" class="btn btn-bento-secondary px-4 py-3 fs-6">
                    <i class="fa-solid fa-user-plus me-2"></i> Register Master Folio
                </a>
            <?php endif; ?>

            <div class="d-flex align-items-center gap-3 ms-auto text-secondary small">
                <div><strong class="text-light"><?php echo $total_shareholders; ?>+</strong> Verified Holders</div>
                <div>&bull;</div>
                <div><strong class="text-light"><?php echo $total_companies; ?></strong> Listed Firms</div>
            </div>
        </div>
    </div>

    <!-- Hero Side Bento: Live Stock CMP Ticker (Span 4) -->
    <div class="bento-card bento-card-dashboard col-span-4 d-flex flex-column justify-content-between">
        <div>
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h5 class="fw-bold text-light mb-0"><i class="fa-solid fa-chart-line text-emerald me-2"></i>Live Market CMP</h5>
                    <span class="text-secondary small">Multi-corporate equity pricing</span>
                </div>
                <span class="badge bento-badge-success"><span class="pulse-dot online me-1"></span>Live</span>
            </div>

            <div class="d-flex flex-column gap-2 mb-3">
                <?php foreach ($companies as $comp): ?>
                    <div class="p-3 rounded-3 d-flex justify-content-between align-items-center transition-all" style="background: rgba(11, 17, 32, 0.7); border: 1px solid rgba(255,255,255,0.05);">
                        <div class="d-flex align-items-center gap-2">
                            <div class="bento-icon-box bento-icon-indigo mb-0" style="width: 38px; height: 38px; font-size: 0.9rem;">
                                <?php echo substr($comp['symbol'], 0, 2); ?>
                            </div>
                            <div>
                                <div class="fw-bold text-light"><?php echo htmlspecialchars($comp['symbol']); ?></div>
                                <div class="small text-secondary text-truncate" style="max-width: 130px;"><?php echo htmlspecialchars($comp['name']); ?></div>
                            </div>
                        </div>
                        <div class="text-end">
                            <div class="fw-bold text-info"><?php echo format_currency($comp['market_price']); ?></div>
                            <span class="badge bento-badge-indigo small"><?php echo htmlspecialchars($comp['sector']); ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="p-3 bento-card-inner small text-secondary d-flex justify-content-between align-items-center">
            <span><i class="fa-solid fa-vote-yea text-cyan me-1"></i> E-Voting Active:</span>
            <strong class="text-light"><?php echo $total_resolutions; ?> Resolutions Open</strong>
        </div>
    </div>

</div>

<!-- =========================================================================
     Interactive Feature Matrix Bento Grid
     ========================================================================= -->
<div class="bento-grid">
    
    <!-- Bento 1: Individual Price Drop Notifications -->
    <div class="bento-card bento-card-notification col-span-4">
        <div class="bento-icon-box bento-icon-rose">
            <i class="fa-solid fa-mobile-screen-button"></i>
        </div>
        <span class="badge bento-badge-danger mb-2">Automated Alert Engine</span>
        <h5 class="fw-bold text-light mb-2">Individual Share Drop Alerts</h5>
        <p class="text-secondary small lh-base mb-3">
            If a company's market price drops, get instant <strong>Email notifications</strong> and <strong>Phone SMS text messages</strong> calculated specifically for your exact shareholdings.
        </p>
        <div class="p-2 px-3 rounded-3 bg-dark bg-opacity-60 border border-secondary border-opacity-25 small text-danger">
            <i class="fa-solid fa-triangle-exclamation me-1"></i> Live Smartphone SMS Receiver
        </div>
    </div>

    <!-- Bento 2: Weighted E-Voting Engine -->
    <div class="bento-card bento-card-stats col-span-4">
        <div class="bento-icon-box bento-icon-emerald">
            <i class="fa-solid fa-check-to-slot"></i>
        </div>
        <span class="badge bento-badge-success mb-2">Corporate Governance</span>
        <h5 class="fw-bold text-light mb-2">Weighted E-Voting & Scrutineer</h5>
        <p class="text-secondary small lh-base mb-3">
            Vote electronically (FOR / AGAINST / ABSTAIN) on AGM/EGM resolutions with proportional weight: <strong>1 Share Held = 1 Vote Weight</strong>. Full audit logs and quorum tallies.
        </p>
        <div class="p-2 px-3 rounded-3 bg-dark bg-opacity-60 border border-secondary border-opacity-25 small text-success">
            <i class="fa-solid fa-scale-balanced me-1"></i> Scrutineer Audit Trails
        </div>
    </div>

    <!-- Bento 3: Registrar Grievance Desk & Replies -->
    <div class="bento-card bento-card-feature col-span-4">
        <div class="bento-icon-box bento-icon-cyan">
            <i class="fa-solid fa-headset"></i>
        </div>
        <span class="badge bento-badge-info mb-2">Investor Services</span>
        <h5 class="fw-bold text-light mb-2">Grievance Desk & Official Replies</h5>
        <p class="text-secondary small lh-base mb-3">
            Lodge dividend, Demat, and transfer tickets. Engage in a two-way threaded conversation where Company Registrars provide verified resolutions and updates.
        </p>
        <div class="p-2 px-3 rounded-3 bg-dark bg-opacity-60 border border-secondary border-opacity-25 small text-cyan">
            <i class="fa-solid fa-comments me-1"></i> Threaded Conversation Desk
        </div>
    </div>

</div>

<!-- =========================================================================
     Role Gateway Bento Grid
     ========================================================================= -->
<div class="bento-grid">
    
    <!-- Shareholder Card -->
    <div class="bento-card col-span-6 bento-card-gradient-1">
        <div class="d-flex justify-content-between align-items-start mb-3">
            <div>
                <span class="badge bento-badge-indigo mb-2">Investor Gateway</span>
                <h4 class="fw-bold text-light mb-1">For Shareholders</h4>
                <p class="text-secondary small mb-0">Consolidated multi-company portfolio access</p>
            </div>
            <div class="bento-icon-box bento-icon-indigo mb-0">
                <i class="fa-solid fa-user-tie"></i>
            </div>
        </div>
        <ul class="list-unstyled text-light small mb-4 d-flex flex-column gap-2">
            <li><i class="fa-solid fa-circle-check text-success me-2"></i>Single login & one password for all company shares</li>
            <li><i class="fa-solid fa-circle-check text-success me-2"></i>Real-time SMS & Email share drop alerts</li>
            <li><i class="fa-solid fa-circle-check text-success me-2"></i>Download official authenticated digital share certificates</li>
            <li><i class="fa-solid fa-circle-check text-success me-2"></i>Vote in AGM resolutions with automatic share weighting</li>
        </ul>
        <a href="auth/login.php" class="btn btn-bento-primary w-100 py-3">
            <i class="fa-solid fa-arrow-right-to-bracket me-2"></i> Shareholder Sign In
        </a>
    </div>

    <!-- Registrar of Company (Admin) Card -->
    <div class="bento-card col-span-6 bento-card-gradient-2">
        <div class="d-flex justify-content-between align-items-start mb-3">
            <div>
                <span class="badge bento-badge-success mb-2">Authority Gateway</span>
                <h4 class="fw-bold text-light mb-1">For Company Registrars (RTA)</h4>
                <p class="text-secondary small mb-0">Corporate Secretarial & Depository Administration</p>
            </div>
            <div class="bento-icon-box bento-icon-emerald mb-0">
                <i class="fa-solid fa-shield-halved"></i>
            </div>
        </div>
        <ul class="list-unstyled text-light small mb-4 d-flex flex-column gap-2">
            <li><i class="fa-solid fa-circle-check text-emerald me-2"></i>Manage multiple listed company master registers</li>
            <li><i class="fa-solid fa-circle-check text-emerald me-2"></i>Verify shareholder identity (PAN & Bank Mandate KYC)</li>
            <li><i class="fa-solid fa-circle-check text-emerald me-2"></i>Allot shares and generate certificate serials</li>
            <li><i class="fa-solid fa-circle-check text-emerald me-2"></i>Automatic Email/SMS price drop broadcast dispatches</li>
        </ul>
        <a href="auth/login.php" class="btn btn-bento-success w-100 py-3">
            <i class="fa-solid fa-shield-halved me-2"></i> Registrar Admin Sign In
        </a>
    </div>

</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
