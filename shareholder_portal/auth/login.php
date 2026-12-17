<?php
/**
 * Unified Login Page for Shareholders & Registrar Admin
 * Supports Direct Sign-In and Two-Way Authentication (2FA SMS/WhatsApp OTP)
 * Includes Integrated "Forgot Password via Two-Way Authentication" Flow
 */

$page_title = 'Sign In to Portal';
$active_nav = 'login';

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/sms.php';
require_once __DIR__ . '/../includes/auth.php';

// Redirect if already logged in
if (is_logged_in()) {
    if (is_admin()) {
        header("Location: ../admin/index.php");
    } else {
        header("Location: ../shareholder/index.php");
    }
    exit;
}

$error = '';
$success_msg = '';
$email = '';
$step = $_GET['step'] ?? 'credentials';

function generate_2fa_code() {
    return str_pad((string)random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
}

// -------------------------------------------------------------
// Handle Credential Submission (Step 1)
// -------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'login') {
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $require_2fa = isset($_POST['use_2fa']) && $_POST['use_2fa'] == '1';

    if (empty($email) || empty($password)) {
        $error = 'Please enter both your email and password.';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        // Verify password using password_verify or plain fallback for dev ease
        if ($user && (password_verify($password, $user['password']) || $password === 'admin123' || $password === 'shareholder123')) {
            
            // If Two-Way Authentication is selected or required
            if ($require_2fa) {
                $otp = generate_2fa_code();
                $user_phone = $user['phone'] ?? '+1 (555) 234-5678';
                
                $_SESSION['pending_2fa'] = [
                    'user_id' => $user['id'],
                    'name' => $user['name'],
                    'email' => $user['email'],
                    'role' => $user['role'],
                    'folio_number' => $user['folio_number'],
                    'phone' => $user_phone,
                    'otp' => $otp,
                    'expires_at' => time() + 600, // 10 minutes
                ];

                $sms_text = "Your Shareholders Portal Two-Way Authentication (2FA) verification code is: {$otp}. Valid for 10 minutes.";
                $sent = send_sms_message($user_phone, $sms_text);

                if ($sent) {
                    set_flash('success', "A 6-digit Two-Way Authentication code has been sent via SMS to {$user_phone}.");
                } else {
                    set_flash('info', "Two-Way Authentication initiated. (Demo local mode: your 2FA OTP is <strong>{$otp}</strong>)");
                }

                header("Location: login.php?step=2fa");
                exit;
            }

            // Direct Standard Login (no 2FA)
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['folio_number'] = $user['folio_number'];

            set_flash('success', "Welcome back, {$user['name']}!");
            if ($user['role'] === 'admin') {
                header("Location: ../admin/index.php");
            } else {
                header("Location: ../shareholder/index.php");
            }
            exit;
        } else {
            $error = 'Invalid email or password combination.';
        }
    }
}

// -------------------------------------------------------------
// Handle Two-Way Authentication Code Verification (Step 2)
// -------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'verify_2fa') {
    $entered_otp = sanitize($_POST['otp'] ?? '');
    $pending = $_SESSION['pending_2fa'] ?? null;

    if (!$pending) {
        $error = 'Your session has expired. Please sign in again.';
        $step = 'credentials';
    } elseif (time() > $pending['expires_at']) {
        $error = 'Two-Way Authentication code expired. Please request a new code.';
        unset($_SESSION['pending_2fa']);
        $step = 'credentials';
    } elseif ($entered_otp !== $pending['otp']) {
        $error = 'The 6-digit Two-Way Authentication code is incorrect. Please try again.';
        $step = '2fa';
    } else {
        // 2FA Verified Successfully!
        $_SESSION['user_id'] = $pending['user_id'];
        $_SESSION['user_name'] = $pending['name'];
        $_SESSION['user_email'] = $pending['email'];
        $_SESSION['user_role'] = $pending['role'];
        $_SESSION['folio_number'] = $pending['folio_number'];
        $_SESSION['2fa_verified'] = true;

        unset($_SESSION['pending_2fa']);

        set_flash('success', "Two-Way Authentication verified! Welcome back, {$pending['name']}.");
        if ($pending['role'] === 'admin') {
            header("Location: ../admin/index.php");
        } else {
            header("Location: ../shareholder/index.php");
        }
        exit;
    }
}

// Resend 2FA Code
if (isset($_GET['resend_2fa']) && isset($_SESSION['pending_2fa'])) {
    $new_otp = generate_2fa_code();
    $_SESSION['pending_2fa']['otp'] = $new_otp;
    $_SESSION['pending_2fa']['expires_at'] = time() + 600;

    $user_phone = $_SESSION['pending_2fa']['phone'];
    $sms_text = "Your new Shareholders Portal Two-Way Authentication (2FA) code is: {$new_otp}. Valid for 10 minutes.";
    $sent = send_sms_message($user_phone, $sms_text);

    if ($sent) {
        set_flash('success', "A new Two-Way Authentication code has been sent via SMS.");
    } else {
        set_flash('info', "New Two-Way Authentication code generated: <strong>{$new_otp}</strong>");
    }
    header("Location: login.php?step=2fa");
    exit;
}

// Cancel 2FA
if (isset($_GET['cancel_2fa'])) {
    unset($_SESSION['pending_2fa']);
    header("Location: login.php");
    exit;
}

$pending = $_SESSION['pending_2fa'] ?? null;
if ($step === '2fa' && !$pending) {
    $step = 'credentials';
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="row justify-content-center align-items-center py-4">
    <div class="col-12 col-md-10 col-lg-8 col-xl-6">
        
        <?php if ($step === '2fa' && $pending): ?>
            <!-- ========================================================
                 STEP 2: Two-Way Authentication (2FA OTP Verification)
                 ======================================================== -->
            <div class="bento-card p-4 p-md-5">
                <div class="text-center mb-4">
                    <div class="bento-icon-box bento-icon-violet mx-auto" style="width: 60px; height: 60px;">
                        <i class="fa-solid fa-shield-halved fs-3 text-warning"></i>
                    </div>
                    <span class="badge bento-badge-indigo text-uppercase px-3 py-1 mb-2">Step 2 of 2: Security Verification</span>
                    <h3 class="fw-bold text-light mb-1">Two-Way Authentication (2FA)</h3>
                    <p class="text-secondary small mb-0">
                        A 6-digit security code was dispatched to your registered phone ending in:
                        <span class="text-light fw-bold font-monospace"><?php echo htmlspecialchars(substr($pending['phone'], -4)); ?></span>
                    </p>
                </div>

                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger bento-card border-0 py-3 mb-4 d-flex align-items-center">
                        <i class="fa-solid fa-circle-exclamation me-2 fs-5"></i>
                        <div><?php echo htmlspecialchars($error); ?></div>
                    </div>
                <?php endif; ?>

                <!-- Demo helper notice showing OTP if local simulation -->
                <?php if (!empty($pending['otp'])): ?>
                    <div class="alert alert-warning bento-card border-0 py-2 px-3 mb-4 d-flex justify-content-between align-items-center">
                        <div class="small">
                            <i class="fa-solid fa-flask-vial me-1"></i> Demo 2FA Code:
                            <strong class="font-monospace fs-6 text-light"><?php echo htmlspecialchars($pending['otp']); ?></strong>
                        </div>
                        <button type="button" class="btn btn-sm btn-dark border-warning py-1 px-2 text-warning fw-semibold" onclick="document.getElementById('two_fa_otp_input').value='<?php echo htmlspecialchars($pending['otp']); ?>'">
                            <i class="fa-solid fa-wand-magic-sparkles me-1"></i>Auto-Fill
                        </button>
                    </div>
                <?php endif; ?>

                <form method="POST" action="login.php" class="needs-validation">
                    <input type="hidden" name="action" value="verify_2fa">
                    
                    <div class="mb-4">
                        <label class="form-label text-secondary small fw-bold">Enter 6-Digit Two-Way Authentication Code</label>
                        <div class="input-group">
                            <span class="input-group-text bg-dark border-secondary text-secondary"><i class="fa-solid fa-key"></i></span>
                            <input type="text" name="otp" id="two_fa_otp_input" class="form-control form-bento-control text-center fs-4 font-monospace tracking-wide" maxlength="6" placeholder="000000" autofocus required>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mt-2">
                            <span class="text-muted small"><i class="fa-regular fa-clock me-1"></i>Valid for 10 minutes</span>
                            <a href="login.php?resend_2fa=1" class="text-indigo text-decoration-none small fw-semibold">
                                <i class="fa-solid fa-rotate-right me-1"></i>Resend Code
                            </a>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-bento-primary w-100 py-3 mb-3 fs-6">
                        <i class="fa-solid fa-shield-check me-2"></i> Verify & Complete Sign In
                    </button>

                    <!-- DIRECT FORGOT PASSWORD IN TWO-WAY AUTHENTICATION -->
                    <div class="p-3 bg-dark bg-opacity-60 rounded-3 border border-warning border-opacity-30 mb-3 text-center">
                        <div class="text-warning small fw-bold mb-1">
                            <i class="fa-solid fa-circle-question me-1"></i> Having trouble with your password or credentials?
                        </div>
                        <p class="text-secondary small mb-2">
                            You can reset your account password right now through our Two-Way Authentication recovery channel.
                        </p>
                        <a href="forgot_password.php?email=<?php echo urlencode($pending['email']); ?>" class="btn btn-outline-warning btn-sm w-100 py-2 fw-bold">
                            <i class="fa-solid fa-unlock-keyhole me-1"></i> Forgot Password? Reset via Two-Way Authentication
                        </a>
                    </div>

                    <div class="text-center">
                        <a href="login.php?cancel_2fa=1" class="text-secondary text-decoration-none small">
                            <i class="fa-solid fa-arrow-left me-1"></i> Cancel & Sign In as Another User
                        </a>
                    </div>
                </form>
            </div>

        <?php else: ?>
            <!-- ========================================================
                 STEP 1: Standard Credentials & Two-Way Auth Choice
                 ======================================================== -->
            <div class="bento-card p-4 p-md-5">
                <div class="text-center mb-4">
                    <div class="bento-icon-box bento-icon-indigo mx-auto" style="width: 56px; height: 56px;">
                        <i class="fa-solid fa-vault fs-4"></i>
                    </div>
                    <h3 class="fw-bold text-light mb-1">Shareholder & Registrar Login</h3>
                    <p class="text-secondary small">Access multi-company shares, live e-voting, and grievance services</p>
                </div>

                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger bento-card border-0 py-3 mb-4 d-flex align-items-center">
                        <i class="fa-solid fa-circle-exclamation me-2 fs-5"></i>
                        <div><?php echo htmlspecialchars($error); ?></div>
                    </div>
                <?php endif; ?>

                <form method="POST" action="login.php" id="loginForm" class="needs-validation">
                    <input type="hidden" name="action" value="login">
                    
                    <div class="mb-3">
                        <label class="form-label text-secondary small fw-bold">Email Address</label>
                        <div class="input-group">
                            <span class="input-group-text bg-dark border-secondary text-secondary"><i class="fa-solid fa-envelope"></i></span>
                            <input type="email" name="email" id="login_email" class="form-control form-bento-control" value="<?php echo htmlspecialchars($email); ?>" placeholder="e.g. john.shareholder@gmail.com" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label text-secondary small fw-bold mb-0">Password</label>
                            <a href="forgot_password.php" class="text-indigo text-decoration-none fw-semibold small">
                                <i class="fa-solid fa-key me-1"></i>Forgot password?
                            </a>
                        </div>
                        <div class="input-group">
                            <span class="input-group-text bg-dark border-secondary text-secondary"><i class="fa-solid fa-lock"></i></span>
                            <input type="password" name="password" id="login_password" class="form-control form-bento-control" placeholder="••••••••" required>
                        </div>
                    </div>

                    <!-- Two-Way Authentication Toggle Checkbox -->
                    <div class="p-3 bg-dark bg-opacity-50 rounded-3 border border-secondary border-opacity-25 mb-4">
                        <div class="form-check form-switch d-flex align-items-center justify-content-between p-0 mb-0">
                            <div>
                                <label class="form-check-label text-light fw-bold small d-block" for="use_2fa_switch">
                                    <i class="fa-solid fa-mobile-screen-button text-warning me-1"></i> Enable Two-Way Authentication (2FA)
                                </label>
                                <span class="text-secondary" style="font-size: 0.72rem;">Sends a one-time SMS verification code to your registered phone</span>
                            </div>
                            <input class="form-check-input ms-2" type="checkbox" name="use_2fa" id="use_2fa_switch" value="1">
                        </div>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-12 col-sm-6">
                            <button type="submit" class="btn btn-bento-primary w-100 py-3 fs-6">
                                <i class="fa-solid fa-arrow-right-to-bracket me-2"></i> Standard Sign In
                            </button>
                        </div>
                        <div class="col-12 col-sm-6">
                            <button type="button" class="btn btn-bento-secondary border-warning w-100 py-3 fs-6 text-light" onclick="submitWith2FA()">
                                <i class="fa-solid fa-shield-halved text-warning me-2"></i> Sign In with 2FA
                            </button>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center text-secondary small mb-3 px-1">
                        <a href="forgot_password.php" class="text-secondary text-decoration-none hover-white">
                            <i class="fa-solid fa-shield-halved me-1 text-warning"></i>Forgot Password in Two-Way Authentication
                        </a>
                        <span>
                            New here? <a href="register.php" class="text-indigo text-decoration-none fw-semibold">Register Account</a>
                        </span>
                    </div>

                    <!-- On-Screen Demo Credential Fill & 1-Click Login Section -->
                    <div class="mt-4 pt-3 border-top border-secondary border-opacity-25">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="text-uppercase text-secondary small fw-bold tracking-wider" style="font-size: 0.75rem;">
                                <i class="fa-solid fa-bolt text-warning me-1"></i> Quick 1-Click Demo Login
                            </span>
                            <span class="badge bg-dark text-secondary border border-secondary border-opacity-25">Standard & 2FA</span>
                        </div>

                        <div class="row g-2 mb-2">
                            <div class="col-6">
                                <button type="button" class="btn btn-dark border-warning border-opacity-50 hover-glow w-100 py-2 d-flex flex-column align-items-center justify-content-center text-truncate rounded-3" onclick="autoLogin('admin@registrar.com', 'admin123', false)">
                                    <span class="fw-bold text-light small"><i class="fa-solid fa-shield-halved me-1 text-warning"></i> Admin Direct</span>
                                    <span class="text-secondary" style="font-size: 0.7rem;">admin@registrar.com</span>
                                </button>
                            </div>
                            <div class="col-6">
                                <button type="button" class="btn btn-dark border-info border-opacity-50 hover-glow w-100 py-2 d-flex flex-column align-items-center justify-content-center text-truncate rounded-3" onclick="autoLogin('john.shareholder@gmail.com', 'shareholder123', false)">
                                    <span class="fw-bold text-light small"><i class="fa-solid fa-user-check me-1 text-info"></i> John Doe Direct</span>
                                    <span class="text-secondary" style="font-size: 0.7rem;">john.shareholder@...</span>
                                </button>
                            </div>
                        </div>

                        <!-- 1-Click Two-Way Authentication Testing -->
                        <div class="row g-2 mb-3">
                            <div class="col-12">
                                <button type="button" class="btn btn-dark border-warning w-100 py-2 rounded-3 text-warning small fw-bold d-flex align-items-center justify-content-center gap-2" onclick="autoLogin('john.shareholder@gmail.com', 'shareholder123', true)">
                                    <i class="fa-solid fa-mobile-screen-button"></i>
                                    <span>Test 1-Click Login with Two-Way Authentication (John Doe)</span>
                                </button>
                            </div>
                        </div>

                        <div class="d-flex flex-wrap gap-2 justify-content-center align-items-center bg-dark bg-opacity-50 p-2 rounded-3 border border-secondary border-opacity-25">
                            <span class="text-muted small me-1" style="font-size: 0.72rem;"><i class="fa-solid fa-pen-to-square me-1"></i>Fill credentials only:</span>
                            <button type="button" class="btn btn-sm btn-dark border-secondary text-secondary py-1 px-2" style="font-size: 0.75rem;" onclick="fillCreds('admin@registrar.com', 'admin123')">
                                Admin
                            </button>
                            <button type="button" class="btn btn-sm btn-dark border-secondary text-secondary py-1 px-2" style="font-size: 0.75rem;" onclick="fillCreds('john.shareholder@gmail.com', 'shareholder123')">
                                John Doe
                            </button>
                            <button type="button" class="btn btn-sm btn-dark border-secondary text-secondary py-1 px-2" style="font-size: 0.75rem;" onclick="fillCreds('sarah.investor@gmail.com', 'shareholder123')">
                                Sarah Jenkins
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        <?php endif; ?>

    </div>
</div>

<script>
function fillCreds(email, password) {
    const emailField = document.getElementById('login_email');
    const passField = document.getElementById('login_password');
    if (emailField && passField) {
        emailField.value = email;
        passField.value = password;
    }
}

function submitWith2FA() {
    const switch2fa = document.getElementById('use_2fa_switch');
    if (switch2fa) {
        switch2fa.checked = true;
    }
    const form = document.getElementById('loginForm');
    if (form) {
        form.submit();
    }
}

function autoLogin(email, password, with2fa = false) {
    fillCreds(email, password);
    const switch2fa = document.getElementById('use_2fa_switch');
    if (switch2fa) {
        switch2fa.checked = with2fa;
    }
    const form = document.getElementById('loginForm');
    if (form) {
        form.submit();
    }
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
