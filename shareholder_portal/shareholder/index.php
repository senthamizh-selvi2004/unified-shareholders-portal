<?php
/**
 * Shareholder Unified Bento Grid Dashboard
 * Displays all company shares, portfolio valuation, voting alerts, price drop alerts, and KYC status in one portal.
 */

$page_title = 'Unified Portfolio Dashboard';
$active_nav = 'sh_dashboard';

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/notifications.php';
require_shareholder();

$user_id = $_SESSION['user_id'];
$portfolio = get_shareholder_portfolio_stats($pdo, $user_id);
$user = get_logged_user($pdo);

// Fetch active voting resolutions for companies the user holds shares in
$company_ids = array_column($portfolio['holdings'], 'company_id');
$active_resolutions = [];
if (!empty($company_ids)) {
    $in_placeholders = implode(',', array_fill(0, count($company_ids), '?'));
    $stmt = $pdo->prepare("
        SELECT r.*, c.name AS company_name, c.symbol,
               v.vote_choice, v.voted_at
        FROM resolutions r
        JOIN companies c ON r.company_id = c.id
        LEFT JOIN votes v ON (r.id = v.resolution_id AND v.user_id = ?)
        WHERE r.company_id IN ($in_placeholders) AND r.status = 'active'
        ORDER BY r.end_date ASC
        LIMIT 4
    ");
    $params = array_merge([$user_id], $company_ids);
    $stmt->execute($params);
    $active_resolutions = $stmt->fetchAll();
}

// Fetch recent grievances
$stmt = $pdo->prepare("
    SELECT g.*, c.symbol AS company_symbol 
    FROM grievances g 
    JOIN companies c ON g.company_id = c.id 
    WHERE g.user_id = ? 
    ORDER BY g.updated_at DESC 
    LIMIT 3
");
$stmt->execute([$user_id]);
$recent_grievances = $stmt->fetchAll();

// Fetch latest price drop notification
$stmt = $pdo->prepare("
    SELECT n.*, c.symbol AS company_symbol 
    FROM notifications n 
    LEFT JOIN companies c ON n.company_id = c.id 
    WHERE n.user_id = ? AND n.type = 'price_drop' 
    ORDER BY n.created_at DESC 
    LIMIT 1
");
$stmt->execute([$user_id]);
$latest_price_drop_alert = $stmt->fetch();

require_once __DIR__ . '/../includes/header.php';
?>

<!-- Dashboard Header -->
<div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-4 gap-3">
    <div>
        <div class="d-flex align-items-center gap-2 mb-1">
            <h2 class="fw-extrabold text-light mb-0">Unified Portfolio Bento</h2>
            <?php echo render_status_badge($user['kyc_status']); ?>
        </div>
        <p class="text-secondary small mb-0">Master Folio: <span class="text-info fw-bold"><?php echo htmlspecialchars($user['folio_number'] ?? 'N/A'); ?></span> &bull; Single Sign-On for All Corporate Shareholdings</p>
    </div>
    <div class="d-flex align-items-center flex-wrap gap-2">
        <button type="button" class="btn btn-outline-warning btn-sm" onclick="simulateSharePriceDrop(this)">
            <i class="fa-solid fa-bolt me-1"></i> Test Phone Drop Alert
        </button>
        <a href="notifications.php" class="btn btn-bento-secondary btn-sm"><i class="fa-solid fa-bell text-warning me-1"></i> SMS & Email Alerts</a>
        <a href="portfolio.php" class="btn btn-bento-secondary btn-sm"><i class="fa-solid fa-certificate me-1"></i> Share Certificates</a>
        <a href="voting.php" class="btn btn-bento-primary btn-sm"><i class="fa-solid fa-vote-yea me-1"></i> E-Voting Center</a>
    </div>
</div>

<!-- =========================================================================
     Top Bento KPI Matrix (4 Asymmetrical Tiles)
     ========================================================================= -->
<div class="bento-grid">
    
    <!-- Bento 1: Total Portfolio Valuation -->
    <div class="bento-card col-span-3 bento-card-gradient-1">
        <div class="d-flex justify-content-between align-items-start mb-2">
            <div>
                <span class="text-secondary text-uppercase fw-bold small" style="font-size: 0.72rem;">Consolidated Value</span>
                <h3 class="fw-extrabold text-light mt-1 mb-0"><?php echo format_currency($portfolio['total_current']); ?></h3>
            </div>
            <div class="bento-icon-box bento-icon-indigo mb-0" style="width: 40px; height: 40px;">
                <i class="fa-solid fa-wallet fs-6"></i>
            </div>
        </div>
        <div class="d-flex align-items-center justify-content-between pt-2 border-top border-secondary border-opacity-25 small">
            <div>
                <span class="text-secondary">Cost:</span>
                <span class="text-light fw-semibold ms-1"><?php echo format_currency($portfolio['total_invested']); ?></span>
            </div>
            <div class="<?php echo $portfolio['total_pl'] >= 0 ? 'text-success' : 'text-danger'; ?> fw-bold">
                <i class="fa-solid fa-arrow-trend-<?php echo $portfolio['total_pl'] >= 0 ? 'up' : 'down'; ?> me-1"></i>
                <?php echo ($portfolio['total_pl'] >= 0 ? '+' : '') . number_format($portfolio['total_pl_pct'], 1) . '%'; ?>
            </div>
        </div>
    </div>

<!-- Bento 2: Shareholding Scope & Units -->
    <div class="bento-card bento-card-stats col-span-3">
        <div class="d-flex justify-content-between align-items-start mb-2">
            <div>
                <span class="text-secondary text-uppercase fw-bold small" style="font-size: 0.72rem;">Total Equity Shares</span>
                <h3 class="fw-extrabold text-light mt-1 mb-0"><?php echo number_format($portfolio['total_shares']); ?> <span class="fs-6 text-secondary fw-normal">Units</span></h3>
            </div>
            <div class="bento-icon-box bento-icon-emerald mb-0" style="width: 40px; height: 40px;">
                <i class="fa-solid fa-layer-group fs-6"></i>
            </div>
        </div>
        <div class="d-flex align-items-center justify-content-between pt-2 border-top border-secondary border-opacity-25 small">
            <span class="badge bento-badge-success"><?php echo $portfolio['company_count']; ?> Listed Companies</span>
            <a href="portfolio.php" class="text-emerald text-decoration-none small fw-semibold">View &rarr;</a>
        </div>
    </div>

    <!-- Bento 3: Price Drop & SMS Alert Status -->
    <div class="bento-card bento-card-notification col-span-3">
        <div class="d-flex justify-content-between align-items-start mb-2">
            <div>
                <span class="text-secondary text-uppercase fw-bold small" style="font-size: 0.72rem;">Phone & Email Alerts</span>
                <div class="mt-1">
                    <?php if ($unread_notifications_count > 0): ?>
                        <span class="badge bento-badge-danger"><i class="fa-solid fa-bell me-1"></i><?php echo $unread_notifications_count; ?> Drop Alerts</span>
                    <?php else: ?>
                        <span class="badge bento-badge-success"><i class="fa-solid fa-shield-check me-1"></i>Monitoring Active</span>
                    <?php endif; ?>
                </div>
            </div>
            <div class="bento-icon-box bento-icon-rose mb-0" style="width: 40px; height: 40px;">
                <i class="fa-solid fa-mobile-screen fs-6"></i>
            </div>
        </div>
        <div class="d-flex align-items-center justify-content-between pt-2 border-top border-secondary border-opacity-25 small text-secondary">
            <span>SMS: <strong class="text-light"><?php echo htmlspecialchars($user['phone'] ?? 'Active'); ?></strong></span>
            <a href="notifications.php" class="text-cyan text-decoration-none fw-semibold">Inbox &rarr;</a>
        </div>
    </div>

    <!-- Bento 4: Registrar KYC Status -->
    <div class="bento-card bento-card-nav col-span-3">
        <div class="d-flex justify-content-between align-items-start mb-2">
            <div>
                <span class="text-secondary text-uppercase fw-bold small" style="font-size: 0.72rem;">Depository KYC</span>
                <div class="mt-1">
                    <?php echo render_status_badge($user['kyc_status']); ?>
                </div>
            </div>
            <div class="bento-icon-box bento-icon-amber mb-0" style="width: 40px; height: 40px;">
                <i class="fa-solid fa-id-card-clip fs-6"></i>
            </div>
        </div>
        <div class="pt-2 border-top border-secondary border-opacity-25 small text-secondary">
            <span>PAN: <strong class="text-info"><?php echo htmlspecialchars($user['pan_number'] ?? 'N/A'); ?></strong></span>
        </div>
    </div>
</div>

<!-- =========================================================================
     Middle Bento Row (Asset Allocation Donut + Active E-Voting)
     ========================================================================= -->
<div class="bento-grid">
    
    <!-- Bento 5 (Span 7): Visual Portfolio Asset Allocation -->
    <div class="bento-card col-span-7">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h5 class="fw-bold text-light mb-0"><i class="fa-solid fa-chart-pie text-indigo me-2"></i>Multi-Company Asset Allocation</h5>
                <span class="text-secondary small">Distribution of holdings across all registered companies</span>
            </div>
            <span class="badge bento-badge-indigo">Live CMP</span>
        </div>

        <?php if (!empty($portfolio['holdings'])): ?>
            <div style="height: 240px; position: relative;">
                <canvas id="portfolioChart"></canvas>
            </div>
        <?php else: ?>
            <div class="text-center py-5 text-secondary">
                <i class="fa-solid fa-box-open display-6 mb-2"></i>
                <p class="mb-0">No company shares allocated to your folio yet.</p>
            </div>
        <?php endif; ?>
    </div>

    <!-- Bento 6 (Span 5): Active Resolutions / Quick E-Voting Box -->
    <div class="bento-card col-span-5">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h5 class="fw-bold text-light mb-0"><i class="fa-solid fa-check-to-slot text-cyan me-2"></i>Active Resolutions</h5>
                <span class="text-secondary small">E-Voting open for your companies</span>
            </div>
            <a href="voting.php" class="text-cyan small fw-semibold text-decoration-none">Vote All &rarr;</a>
        </div>

        <?php if (!empty($active_resolutions)): ?>
            <div class="d-flex flex-column gap-2">
                <?php foreach ($active_resolutions as $res): ?>
                    <div class="p-3 rounded-3" style="background: rgba(11, 17, 32, 0.6); border: 1px solid rgba(255,255,255,0.05);">
                        <div class="d-flex justify-content-between align-items-start mb-1">
                            <span class="badge bento-badge-indigo"><?php echo htmlspecialchars($res['symbol']); ?></span>
                            <span class="small text-muted"><i class="fa-regular fa-clock me-1"></i>Ends <?php echo format_date($res['end_date']); ?></span>
                        </div>
                        <div class="fw-semibold text-light small text-truncate mb-2"><?php echo htmlspecialchars($res['title']); ?></div>
                        <div class="d-flex justify-content-between align-items-center">
                            <?php if (!empty($res['vote_choice'])): ?>
                                <span class="badge bento-badge-success"><i class="fa-solid fa-circle-check me-1"></i>You Voted: <?php echo $res['vote_choice']; ?></span>
                            <?php else: ?>
                                <a href="voting.php" class="btn btn-sm btn-bento-primary py-1 px-3">
                                    <i class="fa-solid fa-fingerprint me-1"></i> Cast Vote
                                </a>
                            <?php endif; ?>
                            <span class="badge bento-badge-info"><?php echo $res['resolution_type']; ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="text-center py-4 text-secondary">
                <i class="fa-solid fa-calendar-check fs-2 text-muted mb-2"></i>
                <p class="small mb-0">No pending voting resolutions for your held companies.</p>
            </div>
        <?php endif; ?>
    </div>

</div>

<!-- =========================================================================
     Bottom Bento Row (Consolidated Multi-Company Share Ledger)
     ========================================================================= -->
<div class="bento-card col-span-12">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h5 class="fw-bold text-light mb-1"><i class="fa-solid fa-layer-group text-emerald me-2"></i>All Company Shareholdings in One Portal</h5>
            <span class="text-secondary small">Real-time consolidated portfolio registered under Master Folio: <?php echo htmlspecialchars($user['folio_number'] ?? 'N/A'); ?></span>
        </div>
        <div class="d-flex align-items-center gap-2">
            <div class="input-group input-group-sm" style="max-width: 250px;">
                <span class="input-group-text bg-dark border-secondary text-secondary"><i class="fa-solid fa-search"></i></span>
                <input type="text" class="form-control form-bento-control table-search-input" data-target-table="holdingsTable" placeholder="Search company...">
            </div>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table-bento" id="holdingsTable">
            <thead>
                <tr>
                    <th>Company / Symbol</th>
                    <th>Sector</th>
                    <th class="text-end">Shares Held</th>
                    <th class="text-end">Avg Buy Price</th>
                    <th class="text-end">Current Price</th>
                    <th class="text-end">Current Valuation</th>
                    <th class="text-end">Unrealized P&L</th>
                    <th class="text-center">Certificate</th>
                    <th class="text-center">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($portfolio['holdings'])): ?>
                    <?php foreach ($portfolio['holdings'] as $h): ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="bento-icon-box bento-icon-indigo mb-0" style="width: 36px; height: 36px; font-size: 1rem;">
                                        <?php echo substr($h['symbol'], 0, 2); ?>
                                    </div>
                                    <div>
                                        <div class="fw-bold text-light"><?php echo htmlspecialchars($h['company_name']); ?></div>
                                        <div class="small text-muted"><?php echo htmlspecialchars($h['symbol']); ?> &bull; ISIN: <?php echo htmlspecialchars($h['isin']); ?></div>
                                    </div>
                                </div>
                            </td>
                            <td><span class="badge bento-badge-indigo"><?php echo htmlspecialchars($h['sector'] ?? 'General'); ?></span></td>
                            <td class="text-end fw-bold text-light"><?php echo number_format($h['quantity']); ?></td>
                            <td class="text-end text-secondary"><?php echo format_currency($h['avg_buy_price']); ?></td>
                            <td class="text-end text-light fw-semibold"><?php echo format_currency($h['market_price']); ?></td>
                            <td class="text-end fw-bold text-info"><?php echo format_currency($h['current_value']); ?></td>
                            <td class="text-end <?php echo $h['profit_loss'] >= 0 ? 'text-success' : 'text-danger'; ?> fw-bold">
                                <?php echo ($h['profit_loss'] >= 0 ? '+' : '') . format_currency($h['profit_loss']); ?>
                                <div class="small fw-normal"><?php echo number_format($h['profit_loss_pct'], 1); ?>%</div>
                            </td>
                            <td class="text-center">
                                <a href="portfolio.php?view_cert=<?php echo $h['id']; ?>" class="btn btn-sm btn-bento-secondary py-1 px-2" title="View Certificate">
                                    <i class="fa-solid fa-file-shield text-warning me-1"></i> <?php echo htmlspecialchars($h['certificate_no']); ?>
                                </a>
                            </td>
                            <td class="text-center">
                                <a href="contact.php?company_id=<?php echo $h['company_id']; ?>" class="btn btn-sm btn-bento-secondary py-1 px-2 text-secondary" title="Contact Registrar for this Company">
                                    <i class="fa-solid fa-envelope"></i>
                                </a>
                                <a href="grievances.php?company_id=<?php echo $h['company_id']; ?>" class="btn btn-sm btn-bento-secondary py-1 px-2 text-secondary" title="Lodge Grievance">
                                    <i class="fa-solid fa-triangle-exclamation"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="9" class="text-center py-4 text-secondary">No share records found for this account.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Dynamic Chart Initialization Script -->
<?php if (!empty($portfolio['holdings'])): 
    $labels = [];
    $values = [];
    foreach ($portfolio['holdings'] as $h) {
        $labels[] = $h['symbol'] . ' (' . format_currency($h['current_value']) . ')';
        $values[] = (float)$h['current_value'];
    }
?>
<script>
document.addEventListener('DOMContentLoaded', () => {
    initPortfolioChart(
        'portfolioChart',
        <?php echo json_encode($labels); ?>,
        <?php echo json_encode($values); ?>
    );
});
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
