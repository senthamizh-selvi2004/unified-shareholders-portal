<?php
/**
 * Shareholder Profile, Demat & KYC Verification Details
 */

$page_title = 'Profile & KYC Verification';
$active_nav = 'sh_profile';

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_shareholder();

$user_id = $_SESSION['user_id'];
$user = get_logged_user($pdo);

// Handle Profile Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $phone = sanitize($_POST['phone'] ?? '');
    $address = sanitize($_POST['address'] ?? '');
    $bank_name = sanitize($_POST['bank_name'] ?? '');
    $bank_account_no = sanitize($_POST['bank_account_no'] ?? '');

    $stmt = $pdo->prepare("
        UPDATE users 
        SET phone = ?, address = ?, bank_name = ?, bank_account_no = ? 
        WHERE id = ?
    ");
    $stmt->execute([$phone, $address, $bank_name, $bank_account_no, $user_id]);

    set_flash('success', 'Profile and banking details updated successfully.');
    header("Location: profile.php");
    exit;
}

// Handle KYC Document Upload Simulation / Re-request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_kyc'])) {
    // If a document was uploaded or requested
    $stmt = $pdo->prepare("
        UPDATE users 
        SET kyc_status = 'pending', kyc_notes = 'Document submitted by shareholder. Awaiting Registrar review.' 
        WHERE id = ?
    ");
    $stmt->execute([$user_id]);

    set_flash('info', 'KYC documents submitted to the Registrar. Your verification status is now Pending.');
    header("Location: profile.php");
    exit;
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-4 gap-3">
    <div>
        <div class="d-flex align-items-center gap-2 mb-1">
            <h2 class="fw-extrabold text-light mb-0">Shareholder Identity & KYC</h2>
            <?php echo render_status_badge($user['kyc_status']); ?>
        </div>
        <p class="text-secondary small mb-0">Official depository record for Master Folio: <span class="text-info fw-bold"><?php echo htmlspecialchars($user['folio_number'] ?? 'N/A'); ?></span></p>
    </div>
</div>

<div class="row g-4">
    <!-- Left Column: KYC Status Bento Card -->
    <div class="col-12 col-lg-4">
        <div class="bento-card mb-4 <?php echo $user['kyc_status'] === 'verified' ? 'bento-card-gradient-2' : ($user['kyc_status'] === 'pending' ? 'bento-card-gradient-3' : 'bento-card-gradient-1'); ?>">
            <div class="text-center py-2">
                <div class="bento-icon-box <?php echo $user['kyc_status'] === 'verified' ? 'bento-icon-emerald' : 'bento-icon-amber'; ?> mx-auto mb-3" style="width: 60px; height: 60px;">
                    <i class="fa-solid <?php echo $user['kyc_status'] === 'verified' ? 'fa-user-check' : 'fa-id-card-clip'; ?> fs-3"></i>
                </div>
                <h4 class="fw-bold text-light mb-1">KYC <?php echo ucfirst($user['kyc_status']); ?></h4>
                <p class="small text-secondary mb-3">Registrar Identity Verification</p>

                <div class="p-3 bg-dark bg-opacity-50 rounded-3 text-start small text-light border border-secondary border-opacity-25">
                    <div class="mb-1"><span class="text-secondary">PAN / Tax ID:</span> <strong><?php echo htmlspecialchars($user['pan_number'] ?? 'Not Submitted'); ?></strong></div>
                    <div class="mb-1"><span class="text-secondary">Master Folio:</span> <strong><?php echo htmlspecialchars($user['folio_number'] ?? 'N/A'); ?></strong></div>
                    <div><span class="text-secondary">Registrar Note:</span> <span class="text-muted"><?php echo htmlspecialchars($user['kyc_notes'] ?? 'Standard KYC verification.'); ?></span></div>
                </div>

                <?php if ($user['kyc_status'] !== 'verified'): ?>
                    <form method="POST" action="profile.php" class="mt-3">
                        <input type="hidden" name="submit_kyc" value="1">
                        <button type="submit" class="btn btn-sm btn-bento-primary w-100">
                            <i class="fa-solid fa-arrows-rotate me-1"></i> Request Registrar Re-verification
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <div class="bento-card">
            <h6 class="fw-bold text-light mb-3"><i class="fa-solid fa-shield-halved text-indigo me-2"></i>Investor Security Notice</h6>
            <p class="text-secondary small lh-base mb-0">
                In compliance with corporate regulations, your verified Master Folio links all shares across registered companies into a single unified dashboard under one password.
            </p>
        </div>
    </div>

    <!-- Right Column: Editable Profile Details -->
    <div class="col-12 col-lg-8">
        <div class="bento-card">
            <h5 class="fw-bold text-light mb-4"><i class="fa-solid fa-user-pen text-indigo me-2"></i>Shareholder Information</h5>

            <form method="POST" action="profile.php">
                <input type="hidden" name="update_profile" value="1">

                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label class="form-label text-secondary small fw-bold">Full Legal Name</label>
                        <input type="text" class="form-control form-bento-control" value="<?php echo htmlspecialchars($user['name']); ?>" readonly>
                        <div class="form-text text-muted small">Name registered with Corporate Registrar.</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-secondary small fw-bold">Registered Email</label>
                        <input type="email" class="form-control form-bento-control" value="<?php echo htmlspecialchars($user['email']); ?>" readonly>
                        <div class="form-text text-muted small">Single login email for all portals.</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-secondary small fw-bold">Contact Phone Number</label>
                        <input type="text" name="phone" class="form-control form-bento-control" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" placeholder="+1 (555) 000-0000">
                        <div class="form-text text-warning small" style="font-size: 0.75rem;"><i class="fa-solid fa-shield-halved me-1"></i>Used for Two-Way Authentication (2FA) codes and Share Drop phone notifications.</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-secondary small fw-bold">Registered Address</label>
                        <input type="text" name="address" class="form-control form-bento-control" value="<?php echo htmlspecialchars($user['address'] ?? ''); ?>" placeholder="Postal Address">
                    </div>
                </div>

                <h6 class="text-indigo fw-bold text-uppercase small mb-3 border-top border-secondary border-opacity-25 pt-4">
                    <i class="fa-solid fa-money-bill-transfer me-1"></i> Dividend Direct Bank Mandate
                </h6>
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label class="form-label text-secondary small fw-bold">Bank Name</label>
                        <input type="text" name="bank_name" class="form-control form-bento-control" value="<?php echo htmlspecialchars($user['bank_name'] ?? ''); ?>" placeholder="e.g. Citibank, N.A.">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-secondary small fw-bold">Bank Account Number</label>
                        <input type="text" name="bank_account_no" class="form-control form-bento-control" value="<?php echo htmlspecialchars($user['bank_account_no'] ?? ''); ?>" placeholder="Bank Account Number">
                    </div>
                </div>

                <button type="submit" class="btn btn-bento-primary px-4 py-2">
                    <i class="fa-solid fa-floppy-disk me-1"></i> Save Changes
                </button>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
