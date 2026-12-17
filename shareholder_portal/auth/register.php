<?php
/**
 * Shareholder Account Registration & Folio Submission
 */

$page_title = 'Register as Shareholder';
$active_nav = 'register';

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

if (is_logged_in()) {
    header("Location: ../shareholder/index.php");
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize($_POST['name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $phone = sanitize($_POST['phone'] ?? '');
    $pan_number = strtoupper(sanitize($_POST['pan_number'] ?? ''));
    $address = sanitize($_POST['address'] ?? '');
    $bank_name = sanitize($_POST['bank_name'] ?? '');
    $bank_account_no = sanitize($_POST['bank_account_no'] ?? '');

    if (empty($name) || empty($email) || empty($password) || empty($pan_number)) {
        $error = 'Please fill in all mandatory fields (Name, Email, Password, PAN/Tax ID).';
    } else {
        // Check if email already exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $error = 'An account with this email address already exists. Please sign in.';
        } else {
            // Generate a unique Folio Number for the new shareholder
            $folio_number = 'FOL-' . strtoupper(substr(preg_replace('/[^a-zA-Z]/', '', $name), 0, 3)) . '-' . rand(10000, 99999);
            $password_hash = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $pdo->prepare("
                INSERT INTO users (name, email, password, role, phone, folio_number, pan_number, address, bank_name, bank_account_no, kyc_status) 
                VALUES (?, ?, ?, 'shareholder', ?, ?, ?, ?, ?, ?, 'pending')
            ");
            
            try {
                $stmt->execute([
                    $name,
                    $email,
                    $password_hash,
                    $phone,
                    $folio_number,
                    $pan_number,
                    $address,
                    $bank_name,
                    $bank_account_no
                ]);

                set_flash('success', "Registration successful! Your Master Folio is <strong>{$folio_number}</strong>. Please log in.");
                header("Location: login.php");
                exit;
            } catch (PDOException $e) {
                $error = 'Registration failed: ' . $e->getMessage();
            }
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="row justify-content-center py-4">
    <div class="col-12 col-lg-8">
        
        <!-- Bento Registration Card -->
        <div class="bento-card p-4 p-md-5">
            <div class="text-center mb-4">
                <div class="bento-icon-box bento-icon-emerald mx-auto" style="width: 56px; height: 56px;">
                    <i class="fa-solid fa-user-plus fs-4"></i>
                </div>
                <h3 class="fw-bold text-light mb-1">Create Shareholder Account</h3>
                <p class="text-secondary small">Access all your company shareholdings under a single unified login</p>
            </div>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger bento-card border-0 py-3 mb-4 d-flex align-items-center">
                    <i class="fa-solid fa-circle-exclamation me-2 fs-5"></i>
                    <div><?php echo htmlspecialchars($error); ?></div>
                </div>
            <?php endif; ?>

            <form method="POST" action="register.php">
                <h6 class="text-indigo fw-bold text-uppercase small mb-3"><i class="fa-solid fa-user me-1"></i> Personal Information</h6>
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label class="form-label text-secondary small fw-bold">Full Legal Name *</label>
                        <input type="text" name="name" class="form-control form-bento-control" placeholder="e.g. Robert Smith" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-secondary small fw-bold">Email Address *</label>
                        <input type="email" name="email" class="form-control form-bento-control" placeholder="e.g. robert@domain.com" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-secondary small fw-bold">Account Password *</label>
                        <input type="password" name="password" class="form-control form-bento-control" placeholder="Create a secure password" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-secondary small fw-bold">Phone Number</label>
                        <input type="text" name="phone" class="form-control form-bento-control" placeholder="+1 (555) 000-0000">
                    </div>
                </div>

                <h6 class="text-indigo fw-bold text-uppercase small mb-3"><i class="fa-solid fa-id-card me-1"></i> Tax & Depository KYC Details</h6>
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label class="form-label text-secondary small fw-bold">PAN / Tax ID Number *</label>
                        <input type="text" name="pan_number" class="form-control form-bento-control" placeholder="e.g. ABCDE1234F" required>
                        <div class="form-text text-muted small">Used by Registrar to verify share allocations.</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-secondary small fw-bold">Residential Address</label>
                        <input type="text" name="address" class="form-control form-bento-control" placeholder="Street, City, Postal Code">
                    </div>
                </div>

                <h6 class="text-indigo fw-bold text-uppercase small mb-3"><i class="fa-solid fa-building-columns me-1"></i> Dividend Bank Mandate</h6>
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label class="form-label text-secondary small fw-bold">Bank Name</label>
                        <input type="text" name="bank_name" class="form-control form-bento-control" placeholder="e.g. JPMorgan Chase">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-secondary small fw-bold">Bank Account Number</label>
                        <input type="text" name="bank_account_no" class="form-control form-bento-control" placeholder="Account Number for ECS Dividends">
                    </div>
                </div>

                <div class="bento-card bento-card-gradient-1 p-3 mb-4 border-0 text-secondary small">
                    <i class="fa-solid fa-shield-halved text-success me-1"></i>
                    Upon registration, your account status will be set to <strong>Pending Verification</strong>. The Company Registrar will verify your KYC before voting and dividend disbursements are activated.
                </div>

                <button type="submit" class="btn btn-bento-success w-100 py-3 mb-3 fs-6">
                    <i class="fa-solid fa-circle-check me-2"></i> Register Shareholder Account
                </button>

                <div class="text-center text-secondary small">
                    Already registered? <a href="login.php" class="text-indigo text-decoration-none fw-semibold">Sign in here</a>
                </div>
            </form>
        </div>

    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
