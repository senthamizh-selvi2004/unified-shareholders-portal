<?php
/**
 * Corporate E-Voting Tallies & Resolution Administration
 */

$page_title = 'E-Voting Resolutions & Tallies';
$active_nav = 'admin_voting';

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_admin();

// Handle Create Resolution
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_resolution'])) {
    $company_id = (int)($_POST['company_id'] ?? 0);
    $title = sanitize($_POST['title'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $resolution_type = sanitize($_POST['resolution_type'] ?? 'Ordinary');
    $start_date = sanitize($_POST['start_date'] ?? date('Y-m-d H:i:s'));
    $end_date = sanitize($_POST['end_date'] ?? date('Y-m-d H:i:s', strtotime('+30 days')));

    if (empty($company_id) || empty($title) || empty($description)) {
        set_flash('danger', 'Please choose a company, resolution title, and description.');
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO resolutions (company_id, title, description, resolution_type, start_date, end_date, status, created_by) 
            VALUES (?, ?, ?, ?, ?, ?, 'active', ?)
        ");
        $stmt->execute([$company_id, $title, $description, $resolution_type, $start_date, $end_date, $_SESSION['user_id']]);

        set_flash('success', "Resolution <strong>{$title}</strong> launched for electronic voting.");
        header("Location: voting.php");
        exit;
    }
}

// Handle Close/Reopen Resolution
if (isset($_GET['action']) && in_array($_GET['action'], ['close', 'reopen']) && isset($_GET['id'])) {
    $res_id = (int)$_GET['id'];
    $new_status = ($_GET['action'] === 'close') ? 'closed' : 'active';
    $stmt = $pdo->prepare("UPDATE resolutions SET status = ? WHERE id = ?");
    $stmt->execute([$new_status, $res_id]);

    set_flash('info', "Resolution marked as " . ucfirst($new_status));
    header("Location: voting.php");
    exit;
}

// Fetch all companies for creation dropdown
$companies = $pdo->query("SELECT id, name, symbol FROM companies ORDER BY name ASC")->fetchAll();

// Fetch Resolutions with weighted tallies and quorum statistics
$stmt = $pdo->query("
    SELECT r.*, c.name AS company_name, c.symbol, c.total_shares AS company_total_shares,
           COALESCE(SUM(CASE WHEN v.vote_choice = 'FOR' THEN v.shares_counted ELSE 0 END), 0) AS for_shares,
           COALESCE(SUM(CASE WHEN v.vote_choice = 'AGAINST' THEN v.shares_counted ELSE 0 END), 0) AS against_shares,
           COALESCE(SUM(CASE WHEN v.vote_choice = 'ABSTAIN' THEN v.shares_counted ELSE 0 END), 0) AS abstain_shares,
           COUNT(v.id) AS total_voters
    FROM resolutions r
    JOIN companies c ON r.company_id = c.id
    LEFT JOIN votes v ON r.id = v.resolution_id
    GROUP BY r.id
    ORDER BY r.status ASC, r.created_at DESC
");
$resolutions = $stmt->fetchAll();

// Fetch detailed voter audit log if requested
$audit_res_id = isset($_GET['audit_id']) ? (int)$_GET['audit_id'] : 0;
$audit_votes = [];
$audit_resolution = null;

if ($audit_res_id > 0) {
    $stmt = $pdo->prepare("SELECT r.*, c.name AS company_name, c.symbol FROM resolutions r JOIN companies c ON r.company_id = c.id WHERE r.id = ?");
    $stmt->execute([$audit_res_id]);
    $audit_resolution = $stmt->fetch();

    if ($audit_resolution) {
        $stmt = $pdo->prepare("
            SELECT v.*, u.name AS voter_name, u.email AS voter_email, u.folio_number, u.pan_number 
            FROM votes v 
            JOIN users u ON v.user_id = u.id 
            WHERE v.resolution_id = ? 
            ORDER BY v.voted_at DESC
        ");
        $stmt->execute([$audit_res_id]);
        $audit_votes = $stmt->fetchAll();
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-4 gap-3">
    <div>
        <h2 class="fw-extrabold text-light mb-1">E-Voting Resolutions & Live Tallies</h2>
        <p class="text-secondary small mb-0">Weighted voting aggregation, AGM/EGM scrutineer audit logs, and voting analytics</p>
    </div>
    <div>
        <button type="button" class="btn btn-bento-primary" data-bs-toggle="modal" data-bs-target="#newResolutionModal">
            <i class="fa-solid fa-plus-circle me-1"></i> Launch New Resolution
        </button>
    </div>
</div>

<!-- Resolutions Bento Grid -->
<div class="bento-grid">
    <?php foreach ($resolutions as $res): 
        $total_votes_shares = $res['for_shares'] + $res['against_shares'] + $res['abstain_shares'];
        $for_pct = $total_votes_shares > 0 ? ($res['for_shares'] / $total_votes_shares) * 100 : 0;
        $against_pct = $total_votes_shares > 0 ? ($res['against_shares'] / $total_votes_shares) * 100 : 0;
        $abstain_pct = $total_votes_shares > 0 ? ($res['abstain_shares'] / $total_votes_shares) * 100 : 0;
        $passed = ($res['resolution_type'] === 'Special') ? ($for_pct >= 75) : ($for_pct > 50);
    ?>
        <!-- Bento 5 (Span 6): Live E-Voting Turnout & Tallies -->
        <div class="bento-card bento-card-stats col-span-6">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold text-light mb-0"><i class="fa-solid fa-square-poll-vertical text-emerald me-2"></i>Live Corporate Voting Tallies</h5>
                <a href="voting.php?audit_id=<?php echo $res['id']; ?>" class="text-emerald small fw-semibold text-decoration-none">View All &rarr;</a>
            </div>

            <div class="d-flex flex-column gap-3">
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
            </div>
        </div>
    <?php endforeach; ?>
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
                    <th>Shareholder</th>
                    <th>Master Folio</th>
                    <th>PAN / Tax ID</th>
                    <th class="text-center">Decision</th>
                    <th class="text-end">Weighted Shares</th>
                    <th>Voted Timestamp</th>
                    <th>IP Address</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($audit_votes)): ?>
                    <?php foreach ($audit_votes as $av): ?>
                        <tr>
                            <td>
                                <div class="fw-bold text-light"><?php echo htmlspecialchars($av['voter_name']); ?></div>
                                <div class="small text-secondary"><?php echo htmlspecialchars($av['voter_email']); ?></div>
                            </td>
                            <td><span class="badge bento-badge-indigo fw-mono"><?php echo htmlspecialchars($av['folio_number']); ?></span></td>
                            <td class="text-light fw-mono"><?php echo htmlspecialchars($av['pan_number']); ?></td>
                            <td class="text-center"><?php echo render_status_badge($av['vote_choice']); ?></td>
                            <td class="text-end fw-bold text-light"><?php echo number_format($av['shares_counted']); ?></td>
                            <td class="small text-secondary"><?php echo format_datetime($av['voted_at']); ?></td>
                            <td class="small text-muted fw-mono"><?php echo htmlspecialchars($av['ip_address'] ?? '127.0.0.1'); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="text-center py-4 text-secondary">No votes cast yet for this resolution.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal: Launch Resolution -->
<div class="modal fade" id="newResolutionModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content bento-modal">
            <form method="POST" action="voting.php">
                <input type="hidden" name="create_resolution" value="1">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold text-light"><i class="fa-solid fa-vote-yea text-indigo me-2"></i>Launch Corporate E-Voting Agenda</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label text-secondary small fw-bold">Select Issuing Company *</label>
                            <select name="company_id" class="form-select form-bento-select" required>
                                <option value="">-- Choose Company --</option>
                                <?php foreach ($companies as $c): ?>
                                    <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['name']); ?> (<?php echo htmlspecialchars($c['symbol']); ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-secondary small fw-bold">Resolution Type *</label>
                            <select name="resolution_type" class="form-select form-bento-select" required>
                                <option value="Ordinary">Ordinary Resolution (>50% Simple Majority)</option>
                                <option value="Special">Special Resolution (>=75% Super Majority)</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label text-secondary small fw-bold">Resolution Title / Agenda *</label>
                            <input type="text" name="title" class="form-control form-bento-control" placeholder="e.g. Approval of Final Dividend and Financial Statements" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label text-secondary small fw-bold">Resolution Full Text & Explanatory Statement *</label>
                            <textarea name="description" class="form-control form-bento-control" rows="4" placeholder="Detailed legal text of the resolution proposed to shareholders" required></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-secondary small fw-bold">Voting Start Date & Time *</label>
                            <input type="datetime-local" name="start_date" class="form-control form-bento-control" value="<?php echo date('Y-m-d\TH:i'); ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-secondary small fw-bold">Voting End Date & Time *</label>
                            <input type="datetime-local" name="end_date" class="form-control form-bento-control" value="<?php echo date('Y-m-d\TH:i', strtotime('+30 days')); ?>" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-bento-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-bento-primary"><i class="fa-solid fa-rocket me-1"></i> Launch Resolution</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
