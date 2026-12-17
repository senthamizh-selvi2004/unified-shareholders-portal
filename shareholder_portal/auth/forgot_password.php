<?php
/**
 * Forgot Password with Two-Way Authentication (2FA SMS/WhatsApp OTP)
 * Secure identity verification and mobile challenge before password reset.
 */

$page_title = 'Forgot Password - Two-Way Authentication';
$active_nav = 'login';

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/sms.php';
require_once __DIR__ . '/../includes/auth.php';

if (is_logged_in()) {
    if (is_admin()) {
        header('Location: ../admin/index.php');
    } else {
        header('Location: ../shareholder/index.php');
    }
    exit;
}

$step = $_GET['step'] ?? 'request';
$message = '';
$message_type = 'danger';
$phone = '';
$email = sanitize($_GET['email'] ?? '');
$otp = '';
$new_password = '';

function generateOtp() {
    return str_pad((string)random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
}

function clearExpiredOtps($pdo, $user_id) {
    $stmt = $pdo->prepare("DELETE FROM password_reset_tokens WHERE user_id = ? AND expires_at < NOW()");
    $stmt->execute([$user_id]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['send_otp'])) {
        $email = sanitize($_POST['email'] ?? '');
        $phone = sanitize($_POST['phone'] ?? '');

        if (empty($email)) {
            $message = 'Please enter your registered email address.';
        } else {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            $phoneInputDigits = preg_replace('/\D/', '', $phone);
            $userPhoneDigits = $user ? preg_replace('/\D/', '', $user['phone'] ?? '') : '';

            $phoneMatches = false;
            if ($user) {
                if (empty($phone)) {
                    $phoneMatches = true;
                    $phone = $user['phone'] ?? '';
                } elseif (!empty($user['phone'])) {
                    if ($user['phone'] === $phone || $phoneInputDigits === $userPhoneDigits) {
                        $phoneMatches = true;
                    } elseif (strlen($phoneInputDigits) >= 7 && (substr($userPhoneDigits, -strlen($phoneInputDigits)) === $phoneInputDigits || substr($phoneInputDigits, -strlen($userPhoneDigits)) === $userPhoneDigits)) {
                        $phoneMatches = true;
                    }
                }
            }

            if ($user && $phoneMatches) {
                clearExpiredOtps($pdo, $user['id']);
                $otp = generateOtp();
                $expires_at = date('Y-m-d H:i:s', strtotime('+10 minutes'));

                $stmt = $pdo->prepare("INSERT INTO password_reset_tokens (user_id, phone, otp, expires_at) VALUES (?, ?, ?, ?)");
                $stmt->execute([$user['id'], $user['phone'] ?: $phone, $otp, $expires_at]);

                $sms_text = 'Your Shareholders Portal Two-Way Authentication password reset OTP is ' . $otp . '. Valid for 10 minutes.';
                $smsSent = send_sms_message($user['phone'] ?: $phone, $sms_text);

                if ($smsSent === false) {
                    $message = 'Two-Way Authentication code generated! (Demo local mode: your OTP is: <strong class="fs-5 text-warning font-monospace">' . htmlspecialchars($otp) . '</strong>)';
                    $message_type = 'warning';
                } else {
                    $message = 'Two-Way Authentication code sent successfully to your registered mobile ending with ' . substr(preg_replace('/\D/', '', $user['phone']), -4) . '.';
                    $message_type = 'success';
                }

                $step = 'verify';
                $_SESSION['reset_user_id'] = $user['id'];
                $_SESSION['reset_phone'] = $user['phone'] ?: $phone;
                $_SESSION['reset_otp'] = $otp;
            } else {
                $message = 'No matching account found with that email and mobile number. Please check your credentials.';
            }
        }
    } elseif (isset($_POST['verify_otp'])) {
        $otp = sanitize($_POST['otp'] ?? '');
        $user_id = (int)($_SESSION['reset_user_id'] ?? 0);

        if ($user_id <= 0) {
            $message = 'Please request a reset OTP again.';
        } else {
            $stmt = $pdo->prepare("SELECT otp, expires_at, used_at FROM password_reset_tokens WHERE user_id = ? ORDER BY created_at DESC LIMIT 1");
            $stmt->execute([$user_id]);
            $token = $stmt->fetch();

            if (!$token) {
                $message = 'Two-Way Authentication code not found. Please request a new one.';
            } elseif ($token['used_at'] !== null) {
                $message = 'This Two-Way Authentication code has already been used. Please request a new one.';
            } elseif ($token['expires_at'] < date('Y-m-d H:i:s')) {
                $message = 'This Two-Way Authentication code has expired. Please request a new one.';
            } elseif ($token['otp'] !== $otp) {
                $message = 'The Two-Way Authentication code entered is incorrect.';
            } else {
                $stmt = $pdo->prepare("UPDATE password_reset_tokens SET used_at = NOW() WHERE user_id = ? ORDER BY created_at DESC LIMIT 1");
                $stmt->execute([$user_id]);

                $_SESSION['reset_verified'] = true;
                $step = 'reset';
                $message = 'Two-Way Authentication verified! Please create your new secure password.';
                $message_type = 'success';
            }
        }
    } elseif (isset($_POST['reset_password'])) {
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        $user_id = (int)($_SESSION['reset_user_id'] ?? 0);

        if (!isset($_SESSION['reset_verified']) || $_SESSION['reset_verified'] !== true || $user_id <= 0) {
            $message = 'Please verify your Two-Way Authentication code before resetting your password.';
            $step = 'verify';
        } elseif (strlen($new_password) < 6) {
            $message = 'Password must be at least 6 characters long.';
        } elseif ($new_password !== $confirm_password) {
            $message = 'Passwords do not match.';
        } else {
            $hash = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->execute([$hash, $user_id]);

            unset($_SESSION['reset_user_id'], $_SESSION['reset_phone'], $_SESSION['reset_otp'], $_SESSION['reset_verified']);
            set_flash('success', 'Password reset successfully via Two-Way Authentication. Please sign in with your new credentials.');
            header('Location: login.php');
            exit;
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="row justify-content-center align-items-center py-4">
    <div class="col-12 col-md-8 col-lg-6 col-xl-5">
        <div class="bento-card p-4 p-md-5">
            
            <!-- Header & Step Pills -->
            <div class="text-center mb-4">
                <div class="bento-icon-box bento-icon-violet mx-auto" style="width: 56px; height: 56px;">
                    <i class="fa-solid fa-shield-halved fs-4 text-warning"></i>
                </div>
                <div class="d-inline-flex align-items-center gap-1 badge bento-badge-indigo px-3 py-1 mb-2">
                    <i class="fa-solid fa-lock text-warning me-1"></i> Two-Way Authentication (2FA) Recovery
                </div>
                <h3 class="fw-bold text-light mb-1">Forgot Password</h3>
                <p class="text-secondary small mb-3">Reset account access via 2-Way Mobile Phone verification</p>

                <!-- 3-Step Visual Progress Breadcrumb -->
                <div class="d-flex justify-content-center align-items-center gap-2 small">
                    <span class="badge <?php echo $step === 'request' ? 'bg-primary text-light' : 'bg-dark text-secondary border border-secondary'; ?> rounded-pill px-2 py-1">
                        1. Identity Check
                    </span>
                    <span class="text-secondary">&rarr;</span>
                    <span class="badge <?php echo $step === 'verify' ? 'bg-warning text-dark fw-bold' : ($step === 'reset' ? 'bg-success text-light' : 'bg-dark text-secondary border border-secondary'); ?> rounded-pill px-2 py-1">
                        2. 2-Way OTP
                    </span>
                    <span class="text-secondary">&rarr;</span>
                    <span class="badge <?php echo $step === 'reset' ? 'bg-primary text-light' : 'bg-dark text-secondary border border-secondary'; ?> rounded-pill px-2 py-1">
                        3. New Password
                    </span>
                </div>
            </div>

            <?php if (!empty($message)): ?>
                <div class="alert alert-<?php echo htmlspecialchars($message_type); ?> bento-card border-0 py-3 mb-4 d-flex align-items-center">
                    <i class="fa-solid fa-circle-<?php echo $message_type === 'success' ? 'check' : ($message_type === 'warning' ? 'triangle-exclamation' : 'circle-exclamation'); ?> me-2 fs-5"></i>
                    <div><?php echo $message; ?></div>
                </div>
            <?php endif; ?>

            <?php if ($step === 'request'): ?>
                <!-- STEP 1: Identification Factor -->
                <form method="POST" action="forgot_password.php">
                    <div class="mb-3">
                        <label class="form-label text-secondary small fw-bold">Factor 1: Registered Email Address *</label>
                        <div class="input-group">
                            <span class="input-group-text bg-dark border-secondary text-secondary"><i class="fa-solid fa-envelope"></i></span>
                            <input type="email" name="email" id="reset_email" class="form-control form-bento-control" value="<?php echo htmlspecialchars($email); ?>" placeholder="e.g. john.shareholder@gmail.com" required>
                        </div>
                    </div>
                    <div class="mb-4">
                        <label class="form-label text-secondary small fw-bold">Factor 2: Registered Mobile Phone Number</label>
                        <div class="input-group">
                            <span class="input-group-text bg-dark border-secondary text-secondary"><i class="fa-solid fa-mobile-screen"></i></span>
                            <input type="text" name="phone" id="reset_phone" class="form-control form-bento-control" value="<?php echo htmlspecialchars($phone); ?>" placeholder="+1 (555) 234-5678">
                        </div>
                        <div class="form-text text-muted small" style="font-size: 0.75rem;">Enter the mobile phone linked to your Folio, or leave blank to match registered account.</div>
                    </div>
                    <button type="submit" name="send_otp" class="btn btn-bento-primary w-100 py-3 mb-3">
                        <i class="fa-solid fa-paper-plane me-2"></i> Send Two-Way Authentication OTP
                    </button>

                    <!-- Quick Fill Test Accounts -->
                    <div class="bg-dark bg-opacity-50 p-3 rounded-3 border border-secondary border-opacity-25 mt-3">
                        <div class="text-secondary small fw-bold mb-2" style="font-size: 0.75rem;">
                            <i class="fa-solid fa-flask-vial text-warning me-1"></i> Test Account Quick-Fill:
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            <button type="button" class="btn btn-sm btn-dark border-secondary text-secondary py-1 px-2" style="font-size: 0.75rem;" onclick="fillResetCreds('john.shareholder@gmail.com', '+1 (555) 234-5678')">
                                John Doe
                            </button>
                            <button type="button" class="btn btn-sm btn-dark border-secondary text-secondary py-1 px-2" style="font-size: 0.75rem;" onclick="fillResetCreds('sarah.investor@gmail.com', '+1 (555) 987-6543')">
                                Sarah Jenkins
                            </button>
                            <button type="button" class="btn btn-sm btn-dark border-secondary text-secondary py-1 px-2" style="font-size: 0.75rem;" onclick="fillResetCreds('admin@registrar.com', '+1 (800) 555-0199')">
                                Admin (RTA)
                            </button>
                        </div>
                    </div>
                </form>

            <?php elseif ($step === 'verify'): ?>
                <!-- STEP 2: Two-Way Authentication Code Verification -->
                <form method="POST" action="forgot_password.php">
                    <div class="mb-4">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label text-secondary small fw-bold mb-0">Enter 6-Digit Two-Way OTP Code</label>
                            <?php if (!empty($_SESSION['reset_otp'])): ?>
                                <button type="button" class="btn btn-link text-warning p-0 small text-decoration-none fw-semibold" style="font-size: 0.8rem;" onclick="document.getElementById('otp_input').value='<?php echo htmlspecialchars($_SESSION['reset_otp']); ?>'">
                                    <i class="fa-solid fa-wand-magic-sparkles me-1"></i>Auto-Fill OTP
                                </button>
                            <?php endif; ?>
                        </div>
                        <div class="input-group">
                            <span class="input-group-text bg-dark border-secondary text-secondary"><i class="fa-solid fa-key"></i></span>
                            <input type="text" name="otp" id="otp_input" class="form-control form-bento-control text-center fs-3 font-monospace tracking-wide" maxlength="6" placeholder="000000" autofocus required>
                        </div>
                        <div class="form-text text-muted small mt-2">
                            <i class="fa-regular fa-clock me-1"></i>Check your phone SMS inbox. Valid for 10 minutes.
                        </div>
                    </div>
                    <button type="submit" name="verify_otp" class="btn btn-bento-primary w-100 py-3 mb-3">
                        <i class="fa-solid fa-shield-check me-2"></i> Verify Two-Way Authentication Code
                    </button>
                    <button type="button" class="btn btn-bento-secondary w-100" onclick="window.location.href='forgot_password.php'">
                        <i class="fa-solid fa-rotate-left me-2"></i> Re-enter Email & Mobile
                    </button>
                </form>

            <?php elseif ($step === 'reset'): ?>
                <!-- STEP 3: Password Update -->
                <form method="POST" action="forgot_password.php">
                    <div class="mb-3">
                        <label class="form-label text-secondary small fw-bold">New Password</label>
                        <div class="input-group">
                            <span class="input-group-text bg-dark border-secondary text-secondary"><i class="fa-solid fa-lock"></i></span>
                            <input type="password" name="new_password" class="form-control form-bento-control" placeholder="Enter at least 6 characters" required>
                        </div>
                    </div>
                    <div class="mb-4">
                        <label class="form-label text-secondary small fw-bold">Confirm New Password</label>
                        <div class="input-group">
                            <span class="input-group-text bg-dark border-secondary text-secondary"><i class="fa-solid fa-lock-open"></i></span>
                            <input type="password" name="confirm_password" class="form-control form-bento-control" placeholder="Re-enter new password" required>
                        </div>
                    </div>
                    <button type="submit" name="reset_password" class="btn btn-bento-success w-100 py-3">
                        <i class="fa-solid fa-circle-check me-2"></i> Update Password & Sign In
                    </button>
                </form>
            <?php endif; ?>

            <div class="d-flex justify-content-between align-items-center text-secondary small mt-4 pt-3 border-top border-secondary border-opacity-25">
                <a href="login.php" class="text-indigo text-decoration-none fw-semibold">
                    <i class="fa-solid fa-arrow-left me-1"></i> Back to sign in
                </a>
                <a href="login.php?step=2fa" class="text-secondary text-decoration-none hover-white">
                    <i class="fa-solid fa-shield-halved text-warning me-1"></i> Two-Way Sign In
                </a>
            </div>
        </div>
    </div>
</div>

<script>
function fillResetCreds(email, phone) {
    const emailField = document.getElementById('reset_email');
    const phoneField = document.getElementById('reset_phone');
    if (emailField) emailField.value = email;
    if (phoneField) phoneField.value = phone;
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
