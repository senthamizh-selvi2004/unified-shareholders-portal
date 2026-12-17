<?php
/**
 * Shareholder E-Voting Portal & Weighted Resolution Voting
 */

$page_title = 'Shareholder E-Voting Center';
$active_nav = 'sh_voting';

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_shareholder();

$user_id = $_SESSION['user_id'];
$user = get_logged_user($pdo);

// Process Vote Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cast_vote'])) {
    $resolution_id = (int)($_POST['resolution_id'] ?? 0);
    $vote_choice = strtoupper(sanitize($_POST['vote_choice'] ?? ''));

    if (!in_array($vote_choice, ['FOR', 'AGAINST', 'ABSTAIN'])) {
        set_flash('danger', 'Invalid vote option selected.');
    } else {
        // Verify resolution is active and get company_id
        $stmt = $pdo->prepare("SELECT * FROM resolutions WHERE id = ? AND status = 'active'");
        $stmt->execute([$resolution_id]);
        $resolution = $stmt->fetch();

        if (!$resolution) {
            set_flash('danger', 'Resolution is not active or does not exist.');
        } else {
            // Check shareholder KYC status
            if ($user['kyc_status'] !== 'verified') {
                set_flash('warning', 'Your KYC status is pending verification by the Registrar. You must be verified before casting votes.');
            } else {
                // Check user's shareholding quantity in this company
                $stmt = $pdo->prepare("SELECT quantity FROM share_holdings WHERE user_id = ? AND company_id = ?");
                $stmt->execute([$user_id, $resolution['company_id']]);
                $holding = $stmt->fetch();
                $shares_counted = $holding ? (int)$holding['quantity'] : 0;

                if ($shares_counted <= 0) {
                    set_flash('danger', 'You do not hold shares in this company and are not eligible to vote.');
                } else {
                    // Check if already voted
                    $stmt = $pdo->prepare("SELECT id FROM votes WHERE resolution_id = ? AND user_id = ?");
                    $stmt->execute([$resolution_id, $user_id]);
                    if ($stmt->fetch()) {
                        set_flash('warning', 'You have already cast your vote for this resolution.');
                    } else {
                        // Cast the vote
                        $ip_address = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
                        $stmt = $pdo->prepare("
                            INSERT INTO votes (resolution_id, user_id, vote_choice, shares_counted, ip_address) 
                            VALUES (?, ?, ?, ?, ?)
                        ");
                        $stmt->execute([$resolution_id, $user_id, $vote_choice, $shares_counted, $ip_address]);

                        set_flash('success', "Vote <strong>{$vote_choice}</strong> successfully recorded! Weighted voting power: <strong>" . number_format($shares_counted) . " shares</strong>.");
                        header("Location: voting.php");
                        exit;
                    }
                }
            }
        }
    }
}

// Fetch all resolutions for companies where this user owns shares
$portfolio = get_shareholder_portfolio_stats($pdo, $user_id);
$company_ids = array_column($portfolio['holdings'], 'company_id');

$resolutions = [];
if (!empty($company_ids)) {
    $in_placeholders = implode(',', array_fill(0, count($company_ids), '?'));
    $stmt = $pdo->prepare("
        SELECT 
            r.*, 
            c.name AS company_name, 
            c.symbol, 
            c.isin,
            sh.quantity AS user_shares,
            v.id AS vote_id,
            v.vote_choice,
            v.shares_counted,
            v.voted_at
        FROM resolutions r
        JOIN companies c ON r.company_id = c.id
        JOIN share_holdings sh ON (sh.company_id = c.id AND sh.user_id = ?)
        LEFT JOIN votes v ON (r.id = v.resolution_id AND v.user_id = ?)
        WHERE r.company_id IN ($in_placeholders)
        ORDER BY r.status ASC, r.end_date ASC
    ");
    $params = array_merge([$user_id, $user_id], $company_ids);
    $stmt->execute($params);
    $resolutions = $stmt->fetchAll();
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-4 gap-3">
    <div>
        <h2 class="fw-extrabold text-light mb-1">Corporate E-Voting Center</h2>
        <p class="text-secondary small mb-0">Cast weighted votes on AGM / EGM resolutions across all your held companies</p>
    </div>
    <div>
        <span class="badge bento-badge-indigo p-2">
            <i class="fa-solid fa-scale-balanced me-1"></i> 1 Share = 1 Vote Weight
        </span>
    </div>
</div>

<?php if ($user['kyc_status'] !== 'verified'): ?>
    <div class="bento-card bento-card-gradient-3 p-4 mb-4 border-0">
        <div class="d-flex align-items-center gap-3">
            <i class="fa-solid fa-triangle-exclamation text-warning display-6"></i>
            <div>
                <h5 class="fw-bold text-light mb-1">KYC Verification Pending</h5>
                <p class="text-secondary small mb-0">Your account is currently undergoing verification by the Registrar. E-Voting privileges will become active once your PAN & Bank details are approved.</p>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- Resolutions Bento Grid -->
<div class="row g-4">
    <?php if (!empty($resolutions)): ?>
        <?php foreach ($resolutions as $res): 
            $is_voted = !empty($res['vote_choice']);
            $is_active = $res['status'] === 'active' && strtotime($res['end_date']) > time();
        ?>
            <div class="col-12 col-lg-6">
                <div class="bento-card h-100 d-flex flex-column justify-content-between <?php echo $is_voted ? 'border-success' : ''; ?>">
                    <div>
                        <!-- Header -->
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge bento-badge-indigo fs-6"><?php echo htmlspecialchars($res['symbol']); ?></span>
                                <span class="badge <?php echo $res['resolution_type'] === 'Special' ? 'bento-badge-danger' : 'bento-badge-info'; ?>">
                                    <?php echo htmlspecialchars($res['resolution_type']); ?> Resolution
                                </span>
                            </div>
                            <div>
                                <?php if ($is_voted): ?>
                                    <span class="badge bento-badge-success"><i class="fa-solid fa-circle-check me-1"></i> Voted</span>
                                <?php elseif ($is_active): ?>
                                    <span class="badge bento-badge-warning"><i class="fa-solid fa-hourglass-start me-1"></i> Open</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Closed</span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <h5 class="fw-bold text-light mb-2"><?php echo htmlspecialchars($res['title']); ?></h5>
                        <div class="text-secondary small mb-3"><?php echo htmlspecialchars($res['company_name']); ?></div>
                        
                        <p class="text-light small lh-base p-3 rounded-3 mb-3" style="background: rgba(15, 23, 42, 0.6); border: 1px solid rgba(255,255,255,0.05);">
                            <?php echo nl2br(htmlspecialchars($res['description'])); ?>
                        </p>

                        <div class="d-flex justify-content-between align-items-center small text-secondary mb-3">
                            <div><i class="fa-regular fa-calendar-check me-1 text-indigo"></i> Period: <?php echo format_date($res['start_date']); ?> &ndash; <?php echo format_date($res['end_date']); ?></div>
                            <div><i class="fa-solid fa-layer-group me-1 text-emerald"></i> Your Weight: <strong class="text-light"><?php echo number_format($res['user_shares']); ?></strong> shares</div>
                        </div>
                    </div>

                    <!-- Voting Action / Receipt -->
                    <div class="pt-3 border-top border-secondary border-opacity-25">
                        <?php if ($is_voted): ?>
                            <div class="p-3 rounded-3 bento-card-gradient-2 text-center">
                                <div class="small text-secondary mb-1">Your Vote Confirmation Receipt</div>
                                <div class="d-flex justify-content-center align-items-center gap-3">
                                    <span class="fs-5 fw-bold text-light">Choice:</span>
                                    <?php echo render_status_badge($res['vote_choice']); ?>
                                    <span class="small text-light ms-2">Weighted: <strong><?php echo number_format($res['shares_counted']); ?></strong> Votes</span>
                                </div>
                                <div class="text-muted small mt-1">Recorded on <?php echo format_datetime($res['voted_at']); ?></div>
                            </div>
                        <?php elseif ($is_active): ?>
                            <?php if ($user['kyc_status'] === 'verified'): ?>
                                <form method="POST" action="voting.php" onsubmit="return confirm('Are you sure you want to cast this vote? Your decision is final and recorded on the company ledger.');">
                                    <input type="hidden" name="resolution_id" value="<?php echo $res['id']; ?>">
                                    <input type="hidden" name="cast_vote" value="1">

                                    <div class="d-flex gap-2">
                                        <button type="submit" name="vote_choice" value="FOR" class="btn btn-bento-success flex-grow-1 py-2">
                                            <i class="fa-solid fa-thumbs-up me-1"></i> FOR (Approve)
                                        </button>
                                        <button type="submit" name="vote_choice" value="AGAINST" class="btn btn-danger flex-grow-1 py-2 rounded-3">
                                            <i class="fa-solid fa-thumbs-down me-1"></i> AGAINST
                                        </button>
                                        <button type="submit" name="vote_choice" value="ABSTAIN" class="btn btn-bento-secondary py-2 px-3">
                                            <i class="fa-solid fa-minus me-1"></i> Abstain
                                        </button>
                                    </div>
                                </form>
                            <?php else: ?>
                                <button class="btn btn-bento-secondary w-100 py-2" disabled>
                                    <i class="fa-solid fa-lock me-1"></i> KYC Verification Required to Vote
                                </button>
                            <?php endif; ?>
                        <?php else: ?>
                            <div class="text-center text-muted small py-2">
                                <i class="fa-solid fa-lock me-1"></i> Voting period for this resolution has concluded.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="col-12">
            <div class="bento-card text-center py-5">
                <i class="fa-solid fa-check-to-slot display-4 text-secondary mb-3"></i>
                <h4 class="text-light fw-bold">No Resolutions Available</h4>
                <p class="text-secondary">There are currently no active corporate voting resolutions scheduled for the companies in your portfolio.</p>
                <a href="portfolio.php" class="btn btn-bento-secondary"><i class="fa-solid fa-vault me-1"></i> Check Share Holdings</a>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
