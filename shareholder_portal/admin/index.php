<?php
/**
 * Registrar of Company (Admin) Bento Command Center
 */

$page_title = 'Registrar Command Center';
$active_nav = 'admin_dashboard';

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_admin();

// System KPIs
$total_companies = $pdo->query("SELECT COUNT(*) FROM companies")->fetchColumn();
$total_shareholders = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'shareholder'")->fetchColumn();
$pending_kyc = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'shareholder' AND kyc_status = 'pending'")->fetchColumn();
$active_resolutions = $pdo->query("SELECT COUNT(*) FROM resolutions WHERE status = 'active'")->fetchColumn();
$total_votes_cast = $pdo->query("SELECT COUNT(*) FROM votes")->fetchColumn();
$open_grievances = $pdo->query("SELECT COUNT(*) FROM grievances WHERE status = 'open'")->fetchColumn();
$unread_messages = $pdo->query("SELECT COUNT(*) FROM contact_messages WHERE status = 'unread'")->fetchColumn();

// Fetch Pending KYC Shareholders for quick review
$stmt = $pdo->query("
    SELECT * FROM users 
    WHERE role = 'shareholder' AND kyc_status = 'pending' 
    ORDER BY created_at DESC 
    LIMIT 5
");
$pending_users = $stmt->fetchAll();

// Fetch Active Resolutions with live vote counts
$stmt = $pdo->query("
    SELECT r.*, c.symbol, c.name AS company_name,
           COALESCE(SUM(CASE WHEN v.vote_choice = 'FOR' THEN v.shares_counted ELSE 0 END), 0) AS for_shares,
           COALESCE(SUM(CASE WHEN v.vote_choice = 'AGAINST' THEN v.shares_counted ELSE 0 END), 0) AS against_shares,
           COALESCE(SUM(CASE WHEN v.vote_choice = 'ABSTAIN' THEN v.shares_counted ELSE 0 END), 0) AS abstain_shares,
           COUNT(v.id) AS total_voters
    FROM resolutions r
    JOIN companies c ON r.company_id = c.id
    LEFT JOIN votes v ON r.id = v.resolution_id
    WHERE r.status = 'active'
    GROUP BY r.id
    ORDER BY r.end_date ASC
    LIMIT 3
");
$live_resolutions = $stmt->fetchAll();

// Fetch Latest Grievances requiring Registrar Attention
$stmt = $pdo->query("
    SELECT g.*, u.name AS user_name, c.symbol 
    FROM grievances g 
    JOIN users u ON g.user_id = u.id 
    JOIN companies c ON g.company_id = c.id 
    WHERE g.status != 'closed' 
    ORDER BY g.created_at DESC 
    LIMIT 4
");
$recent_grievances = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<!-- Header -->
<div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-4 gap-3">
    <div>
        <div class="d-flex align-items-center gap-2 mb-1">
            <h2 class="fw-extrabold text-light mb-0">Registrar Command Center</h2>
            <span class="badge bento-badge-indigo">RTA Master Portal</span>
        </div>
        <p class="text-secondary small mb-0">Centralized Company Registry, Share Allotments, E-Voting Tallies & Grievance Redressal</p>
    </div>
    <div class="d-flex align-items-center gap-2">
        <a href="holdings.php" class="btn btn-bento-success btn-sm"><i class="fa-solid fa-plus me-1"></i> Issue Shares</a>
        <a href="voting.php" class="btn btn-bento-primary btn-sm"><i class="fa-solid fa-square-poll-vertical me-1"></i> New Resolution</a>
    </div>
</div>

<!-- Bento Grid: KPI Cards -->
<div class="bento-grid">
    
    <!-- Bento 1: Companies Managed -->
    <div class="bento-card bento-card-nav col-span-3">
        <div class="d-flex justify-content-between align-items-start mb-2">
            <div>
                <span class="text-secondary small fw-bold text-uppercase">Listed Companies</span>
                <h2 class="fw-bold text-light mt-1 mb-0"><?php echo $total_companies; ?></h2>
            </div>
            <div class="bento-icon-box bento-icon-indigo mb-0">
                <i class="fa-solid fa-building"></i>
            </div>
        </div>
        <div class="small pt-2 border-top border-secondary border-opacity-25">
            <a href="companies.php" class="text-indigo text-decoration-none fw-semibold">Manage Portfolios &rarr;</a>
        </div>
    </div>

    <!-- Bento 2: Total Shareholders & KYC Queue -->
    <div class="bento-card bento-card-nav col-span-3">
        <div class="d-flex justify-content-between align-items-start mb-2">
            <div>
                <span class="text-secondary small fw-bold text-uppercase">Shareholders</span>
                <h2 class="fw-bold text-light mt-1 mb-0"><?php echo $total_shareholders; ?></h2>
            </div>
            <div class="bento-icon-box bento-icon-amber mb-0">
                <i class="fa-solid fa-users"></i>
            </div>
        </div>
        <div class="small pt-2 border-top border-secondary border-opacity-25 d-flex justify-content-between align-items-center">
            <span class="text-warning fw-semibold"><i class="fa-solid fa-clock me-1"></i><?php echo $pending_kyc; ?> Pending KYC</span>
            <a href="shareholders.php?status=pending" class="text-amber text-decoration-none">Review &rarr;</a>
        </div>
    </div>

    <!-- Bento 3: E-Voting & Resolutions -->
    <div class="bento-card bento-card-stats col-span-3">
        <div class="d-flex justify-content-between align-items-start mb-2">
            <div>
                <span class="text-secondary small fw-bold text-uppercase">Active Resolutions</span>
                <h2 class="fw-bold text-light mt-1 mb-0"><?php echo $active_resolutions; ?></h2>
            </div>
            <div class="bento-icon-box bento-icon-emerald mb-0">
                <i class="fa-solid fa-check-to-slot"></i>
            </div>
        </div>
        <div class="small pt-2 border-top border-secondary border-opacity-25 d-flex justify-content-between align-items-center">
            <span class="text-light"><?php echo $total_votes_cast; ?> Total Votes Cast</span>
            <a href="voting.php" class="text-emerald text-decoration-none fw-semibold">Live Tallies &rarr;</a>
        </div>
    </div>

    <!-- Bento 4: Grievances & Messages Desk -->
    <div class="bento-card bento-card-notification col-span-3">
        <div class="d-flex justify-content-between align-items-start mb-2">
            <div>
                <span class="text-secondary small fw-bold text-uppercase">Pending Inquiries</span>
                <h2 class="fw-bold text-light mt-1 mb-0"><?php echo ($open_grievances + $unread_messages); ?></h2>
            </div>
            <div class="bento-icon-box bento-icon-cyan mb-0">
                <i class="fa-solid fa-headset"></i>
            </div>
        </div>
        <div class="small pt-2 border-top border-secondary border-opacity-25 d-flex justify-content-between align-items-center">
            <span class="text-cyan"><?php echo $open_grievances; ?> Open Tickets &bull; <?php echo $unread_messages; ?> Msgs</span>
            <a href="grievances.php" class="text-cyan text-decoration-none fw-semibold">Reply &rarr;</a>
        </div>
    </div>

</div>

<!-- Bento Grid: Main Operation Panels -->
<div class="bento-grid">
    
    <!-- Bento 5 (Span 6): Live E-Voting Turnout & Tallies -->
    <div class="bento-card col-span-6">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-bold text-light mb-0"><i class="fa-solid fa-square-poll-vertical text-emerald me-2"></i>Live Corporate Voting Tallies</h5>
            <a href="voting.php" class="text-emerald small fw-semibold text-decoration-none">View All &rarr;</a>
        </div>

        <?php if (!empty($live_resolutions)): ?>
            <div class="d-flex flex-column gap-3">
                <?php foreach ($live_resolutions as $res): 
                    $total_shares = $res['for_shares'] + $res['against_shares'] + $res['abstain_shares'];
                    $for_pct = $total_shares > 0 ? ($res['for_shares'] / $total_shares) * 100 : 0;
                    $against_pct = $total_shares > 0 ? ($res['against_shares'] / $total_shares) * 100 : 0;
                ?>
                    <div class="p-3 rounded-3" style="background: rgba(15, 23, 42, 0.6); border: 1px solid rgba(255,255,255,0.06);">
                        <div class="d-flex justify-content-between align-items-start mb-1">
                            <span class="badge bento-badge-indigo"><?php echo htmlspecialchars($res['symbol']); ?></span>
                            <span class="small text-muted"><i class="fa-regular fa-clock me-1"></i>Ends <?php echo format_date($res['end_date']); ?></span>
                        </div>
                        <div class="fw-bold text-light small mb-2"><?php echo htmlspecialchars($res['title']); ?></div>
                        
                        <!-- Progress Bar of weighted votes -->
                        <div class="progress mb-2" style="height: 8px; background: rgba(255,255,255,0.1);">
                            <div class="progress-bar bg-success" style="width: <?php echo $for_pct; ?>%"></div>
                            <div class="progress-bar bg-danger" style="width: <?php echo $against_pct; ?>%"></div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center small">
                            <div class="text-success"><i class="fa-solid fa-thumbs-up me-1"></i> FOR: <?php echo number_format($res['for_shares']); ?> (<?php echo number_format($for_pct, 1); ?>%)</div>
                            <div class="text-danger"><i class="fa-solid fa-thumbs-down me-1"></i> AGAINST: <?php echo number_format($res['against_shares']); ?> (<?php echo number_format($against_pct, 1); ?>%)</div>
                            <div class="text-secondary"><?php echo $res['total_voters']; ?> Voters</div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="text-center py-4 text-secondary">
                <p class="small mb-0">No active voting resolutions at this time.</p>
            </div>
        <?php endif; ?>
    </div>

    <!-- Bento 6 (Span 6): KYC Verification Queue -->
    <div class="bento-card col-span-6">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-bold text-light mb-0"><i class="fa-solid fa-user-shield text-amber me-2"></i>Pending Shareholder KYC Queue</h5>
            <a href="shareholders.php?status=pending" class="text-amber small fw-semibold text-decoration-none">View All (<?php echo $pending_kyc; ?>) &rarr;</a>
        </div>

        <?php if (!empty($pending_users)): ?>
            <div class="d-flex flex-column gap-2">
                <?php foreach ($pending_users as $pu): ?>
                    <div class="p-3 rounded-3 d-flex align-items-center justify-content-between" style="background: rgba(15, 23, 42, 0.6); border: 1px solid rgba(255,255,255,0.06);">
                        <div>
                            <div class="fw-bold text-light"><?php echo htmlspecialchars($pu['name']); ?></div>
                            <div class="small text-secondary">
                                <?php echo htmlspecialchars($pu['email']); ?> &bull; PAN: <strong class="text-info"><?php echo htmlspecialchars($pu['pan_number'] ?? 'N/A'); ?></strong>
                            </div>
                        </div>
                        <div class="d-flex gap-2">
                            <a href="shareholders.php?action=verify&user_id=<?php echo $pu['id']; ?>" class="btn btn-sm btn-bento-success py-1 px-3">
                                <i class="fa-solid fa-check me-1"></i> Approve
                            </a>
                            <a href="shareholders.php?action=review&user_id=<?php echo $pu['id']; ?>" class="btn btn-sm btn-bento-secondary py-1 px-2">
                                <i class="fa-solid fa-eye"></i>
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="text-center py-4 text-secondary">
                <i class="fa-solid fa-circle-check text-success fs-3 mb-2"></i>
                <p class="small mb-0">All shareholder registrations and KYCs are fully up to date.</p>
            </div>
        <?php endif; ?>
    </div>

</div>

<!-- Bento Grid: Recent Grievances Requiring Reply -->
<div class="bento-card col-span-12">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold text-light mb-0"><i class="fa-solid fa-headset text-cyan me-2"></i>Recent Grievance Submissions</h5>
        <a href="grievances.php" class="btn btn-sm btn-bento-secondary">Open Grievance Desk &rarr;</a>
    </div>

    <div class="table-responsive">
        <table class="table-bento">
            <thead>
                <tr>
                    <th>Ticket No.</th>
                    <th>Shareholder</th>
                    <th>Company</th>
                    <th>Category</th>
                    <th>Subject</th>
                    <th>Priority</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($recent_grievances)): ?>
                    <?php foreach ($recent_grievances as $rg): ?>
                        <tr>
                            <td class="fw-bold text-info"><?php echo htmlspecialchars($rg['ticket_number']); ?></td>
                            <td class="text-light"><?php echo htmlspecialchars($rg['user_name']); ?></td>
                            <td><span class="badge bento-badge-indigo"><?php echo htmlspecialchars($rg['symbol']); ?></span></td>
                            <td><?php echo htmlspecialchars($rg['category']); ?></td>
                            <td class="text-light text-truncate" style="max-width: 250px;"><?php echo htmlspecialchars($rg['subject']); ?></td>
                            <td>
                                <span class="badge <?php echo $rg['priority'] === 'high' ? 'bento-badge-danger' : 'bento-badge-warning'; ?>">
                                    <?php echo ucfirst($rg['priority']); ?>
                                </span>
                            </td>
                            <td><?php echo render_status_badge($rg['status']); ?></td>
                            <td>
                                <a href="grievances.php?ticket=<?php echo $rg['id']; ?>" class="btn btn-sm btn-bento-primary py-1 px-3">
                                    <i class="fa-solid fa-reply me-1"></i> Send Reply
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8" class="text-center py-4 text-secondary">No pending grievances found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
