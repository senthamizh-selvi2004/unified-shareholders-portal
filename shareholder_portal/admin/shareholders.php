<?php
/**
 * Shareholder KYC Verification & Demat Directory
 */

$page_title = 'Shareholder KYC & Accounts';
$active_nav = 'admin_shareholders';

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_admin();

// Handle KYC Status Updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_kyc_status'])) {
    $target_user_id = (int)($_POST['user_id'] ?? 0);
    $new_status = sanitize($_POST['kyc_status'] ?? 'pending');
    $kyc_notes = sanitize($_POST['kyc_notes'] ?? '');

    if ($target_user_id > 0 && in_array($new_status, ['pending', 'verified', 'rejected'])) {
        $stmt = $pdo->prepare("UPDATE users SET kyc_status = ?, kyc_notes = ? WHERE id = ? AND role = 'shareholder'");
        $stmt->execute([$new_status, $kyc_notes, $target_user_id]);

        set_flash('success', "Shareholder KYC status updated to <strong>" . ucfirst($new_status) . "</strong>.");
        header("Location: shareholders.php");
        exit;
    }
}

// Quick 1-click verify from GET action
if (isset($_GET['action']) && $_GET['action'] === 'verify' && isset($_GET['user_id'])) {
    $target_user_id = (int)$_GET['user_id'];
    $stmt = $pdo->prepare("UPDATE users SET kyc_status = 'verified', kyc_notes = 'Verified by Central Registrar Admin' WHERE id = ?");
    $stmt->execute([$target_user_id]);

    set_flash('success', 'Shareholder KYC approved and verified.');
    header("Location: shareholders.php");
    exit;
}

// Filter query
$status_filter = sanitize($_GET['status'] ?? '');
$sql = "
    SELECT u.*,
           COUNT(DISTINCT sh.company_id) AS companies_held_count,
           COALESCE(SUM(sh.quantity), 0) AS total_shares_held
    FROM users u
    LEFT JOIN share_holdings sh ON u.id = sh.user_id
    WHERE u.role = 'shareholder'
";
$params = [];

if (!empty($status_filter)) {
    $sql .= " AND u.kyc_status = ?";
    $params[] = $status_filter;
}

$sql .= " GROUP BY u.id ORDER BY u.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$shareholders = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-4 gap-3">
    <div>
        <h2 class="fw-extrabold text-light mb-1">Shareholder Accounts & KYC</h2>
        <p class="text-secondary small mb-0">Depository verification, Folio linkage, and master identity approvals</p>
    </div>
    <div class="d-flex align-items-center gap-2">
        <a href="shareholders.php" class="btn btn-sm <?php echo empty($status_filter) ? 'btn-bento-primary' : 'btn-bento-secondary'; ?>">All</a>
        <a href="shareholders.php?status=pending" class="btn btn-sm <?php echo $status_filter === 'pending' ? 'btn-bento-primary' : 'btn-bento-secondary'; ?>">
            <i class="fa-solid fa-clock text-warning me-1"></i> Pending Review
        </a>
        <a href="shareholders.php?status=verified" class="btn btn-sm <?php echo $status_filter === 'verified' ? 'btn-bento-primary' : 'btn-bento-secondary'; ?>">
            <i class="fa-solid fa-circle-check text-success me-1"></i> Verified
        </a>
    </div>
</div>

<!-- Search & Table Bento Card -->
<div class="bento-card">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <h5 class="fw-bold text-light mb-0"><i class="fa-solid fa-address-book text-indigo me-2"></i>Master Shareholder Register (<?php echo count($shareholders); ?> Records)</h5>
        <div class="input-group input-group-sm" style="max-width: 280px;">
            <span class="input-group-text bg-dark border-secondary text-secondary"><i class="fa-solid fa-search"></i></span>
            <input type="text" class="form-control form-bento-control table-search-input" data-target-table="shareholdersTable" placeholder="Search name, folio, PAN...">
        </div>
    </div>

    <div class="table-responsive">
        <table class="table-bento" id="shareholdersTable">
            <thead>
                <tr>
                    <th>Shareholder Name</th>
                    <th>Master Folio</th>
                    <th>PAN / Tax ID</th>
                    <th>Bank Details</th>
                    <th class="text-center">Companies</th>
                    <th class="text-end">Total Shares</th>
                    <th class="text-center">KYC Status</th>
                    <th class="text-center">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($shareholders)): ?>
                    <?php foreach ($shareholders as $sh): ?>
                        <tr>
                            <td>
                                <div class="fw-bold text-light"><?php echo htmlspecialchars($sh['name']); ?></div>
                                <div class="small text-secondary"><?php echo htmlspecialchars($sh['email']); ?></div>
                            </td>
                            <td><span class="badge bento-badge-indigo fw-mono"><?php echo htmlspecialchars($sh['folio_number'] ?? 'N/A'); ?></span></td>
                            <td class="text-light fw-mono"><?php echo htmlspecialchars($sh['pan_number'] ?? 'N/A'); ?></td>
                            <td class="small text-secondary">
                                <?php if (!empty($sh['bank_name'])): ?>
                                    <div class="text-light"><?php echo htmlspecialchars($sh['bank_name']); ?></div>
                                    <div class="text-muted">A/c: <?php echo htmlspecialchars($sh['bank_account_no']); ?></div>
                                <?php else: ?>
                                    <span class="text-muted">Not Provided</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center"><span class="badge bento-badge-info"><?php echo $sh['companies_held_count']; ?> Firms</span></td>
                            <td class="text-end fw-bold text-light"><?php echo number_format($sh['total_shares_held']); ?></td>
                            <td class="text-center"><?php echo render_status_badge($sh['kyc_status']); ?></td>
                            <td class="text-center">
                                <div class="d-flex justify-content-center gap-1">
                                    <button type="button" class="btn btn-sm btn-bento-secondary py-1 px-2" onclick="openKycModal(<?php echo htmlspecialchars(json_encode($sh)); ?>)" title="Review & Edit KYC">
                                        <i class="fa-solid fa-user-gear text-info"></i>
                                    </button>
                                    <a href="holdings.php?user_id=<?php echo $sh['id']; ?>" class="btn btn-sm btn-bento-secondary py-1 px-2" title="Manage Shares">
                                        <i class="fa-solid fa-wallet text-emerald"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8" class="text-center py-4 text-secondary">No shareholders matching criteria.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal: Review & Update KYC Status -->
<div class="modal fade" id="kycModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content bento-modal">
            <form method="POST" action="shareholders.php">
                <input type="hidden" name="update_kyc_status" value="1">
                <input type="hidden" name="user_id" id="mKycUserId">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold text-light"><i class="fa-solid fa-user-shield text-warning me-2"></i>KYC Verification Review</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="p-3 bg-dark rounded-3 mb-3 border border-secondary border-opacity-25">
                        <div class="fw-bold text-light fs-6" id="mKycName">John Doe</div>
                        <div class="small text-secondary" id="mKycEmail">john@gmail.com</div>
                        <div class="small text-info mt-1">Master Folio: <span id="mKycFolio" class="fw-bold"></span> &bull; PAN: <span id="mKycPan" class="fw-bold"></span></div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label text-secondary small fw-bold">Verification Decision *</label>
                        <select name="kyc_status" id="mKycStatusSelect" class="form-select form-bento-select" required>
                            <option value="verified">Verified (Approved for E-Voting & Dividends)</option>
                            <option value="pending">Pending (Awaiting Further Review)</option>
                            <option value="rejected">Rejected (Requires Document Resubmission)</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label text-secondary small fw-bold">Registrar Feedback / Audit Notes</label>
                        <textarea name="kyc_notes" id="mKycNotes" class="form-control form-bento-control" rows="3" placeholder="Add verification feedback or reason if rejected"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-bento-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-bento-primary"><i class="fa-solid fa-floppy-disk me-1"></i> Save Decision</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openKycModal(sh) {
    document.getElementById('mKycUserId').value = sh.id;
    document.getElementById('mKycName').innerText = sh.name;
    document.getElementById('mKycEmail').innerText = sh.email;
    document.getElementById('mKycFolio').innerText = sh.folio_number || 'N/A';
    document.getElementById('mKycPan').innerText = sh.pan_number || 'N/A';
    document.getElementById('mKycStatusSelect').value = sh.kyc_status;
    document.getElementById('mKycNotes').value = sh.kyc_notes || '';
    new bootstrap.Modal(document.getElementById('kycModal')).show();
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
