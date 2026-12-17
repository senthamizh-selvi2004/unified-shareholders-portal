<?php
/**
 * Shareholder Direct Contact & Company Registrar Communication
 */

$page_title = 'Contact Company Registrar';
$active_nav = 'sh_contact';

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_shareholder();

$user_id = $_SESSION['user_id'];
$user = get_logged_user($pdo);

// Handle Send Contact Message
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_message'])) {
    $company_id = (int)($_POST['company_id'] ?? 0);
    $subject = sanitize($_POST['subject'] ?? '');
    $message = sanitize($_POST['message'] ?? '');

    if (empty($company_id) || empty($subject) || empty($message)) {
        set_flash('danger', 'Please choose a company and provide subject and message.');
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO contact_messages (user_id, company_id, subject, message, status) 
            VALUES (?, ?, ?, ?, 'unread')
        ");
        $stmt->execute([$user_id, $company_id, $subject, $message]);

        set_flash('success', 'Your inquiry has been transmitted to the Company Registrar. You will receive a reply in this thread.');
        header("Location: contact.php");
        exit;
    }
}

// Fetch companies
$companies = $pdo->query("SELECT id, name, symbol, contact_email FROM companies ORDER BY name ASC")->fetchAll();

// Fetch contact messages
$stmt = $pdo->prepare("
    SELECT cm.*, c.name AS company_name, c.symbol AS company_symbol, u.name AS replied_by_name
    FROM contact_messages cm
    JOIN companies c ON cm.company_id = c.id
    LEFT JOIN users u ON cm.replied_by = u.id
    WHERE cm.user_id = ?
    ORDER BY cm.created_at DESC
");
$stmt->execute([$user_id]);
$inquiries = $stmt->fetchAll();

$preselect_company = isset($_GET['company_id']) ? (int)$_GET['company_id'] : 0;

require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-4 gap-3">
    <div>
        <h2 class="fw-extrabold text-light mb-1">Contact Company & Registrar</h2>
        <p class="text-secondary small mb-0">Direct official communication channel with corporate secretarial desks</p>
    </div>
</div>

<div class="row g-4">
    <!-- Send Inquiry Bento Card -->
    <div class="col-12 col-lg-5">
        <div class="bento-card">
            <h5 class="fw-bold text-light mb-3"><i class="fa-solid fa-paper-plane text-indigo me-2"></i>Send New Message</h5>
            
            <form method="POST" action="contact.php">
                <input type="hidden" name="send_message" value="1">
                
                <div class="mb-3">
                    <label class="form-label text-secondary small fw-bold">Target Company *</label>
                    <select name="company_id" class="form-select form-bento-select" required>
                        <option value="">-- Choose Company --</option>
                        <?php foreach ($companies as $c): ?>
                            <option value="<?php echo $c['id']; ?>" <?php echo $preselect_company === (int)$c['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($c['name']); ?> (<?php echo htmlspecialchars($c['symbol']); ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label text-secondary small fw-bold">Inquiry Subject *</label>
                    <input type="text" name="subject" class="form-control form-bento-control" placeholder="e.g. Q3 Earnings Call Webcast Link" required>
                </div>

                <div class="mb-4">
                    <label class="form-label text-secondary small fw-bold">Message Content *</label>
                    <textarea name="message" class="form-control form-bento-control" rows="5" placeholder="Write your inquiry or question to the Registrar..." required></textarea>
                </div>

                <button type="submit" class="btn btn-bento-primary w-100 py-2">
                    <i class="fa-solid fa-paper-plane me-1"></i> Send Official Message
                </button>
            </form>
        </div>
    </div>

    <!-- Inquiry Log Bento Card -->
    <div class="col-12 col-lg-7">
        <div class="bento-card">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold text-light mb-0"><i class="fa-solid fa-inbox text-cyan me-2"></i>Communication History & Replies</h5>
                <span class="badge bento-badge-indigo"><?php echo count($inquiries); ?> Inquiries</span>
            </div>

            <?php if (!empty($inquiries)): ?>
                <div class="d-flex flex-column gap-3">
                    <?php foreach ($inquiries as $inq): ?>
                        <div class="p-3 rounded-3" style="background: rgba(15, 23, 42, 0.6); border: 1px solid rgba(255,255,255,0.06);">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div>
                                    <span class="badge bento-badge-indigo me-1"><?php echo htmlspecialchars($inq['company_symbol']); ?></span>
                                    <strong class="text-light"><?php echo htmlspecialchars($inq['subject']); ?></strong>
                                </div>
                                <div>
                                    <?php echo render_status_badge($inq['status']); ?>
                                </div>
                            </div>

                            <p class="text-secondary small mb-2 lh-base">
                                <?php echo nl2br(htmlspecialchars($inq['message'])); ?>
                            </p>
                            <div class="text-muted small mb-2"><i class="fa-regular fa-clock me-1"></i> Sent: <?php echo format_datetime($inq['created_at']); ?></div>

                            <!-- Registrar Reply Box if available -->
                            <?php if (!empty($inq['reply'])): ?>
                                <div class="p-3 rounded-3 bento-card-gradient-2 mt-2">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <span class="badge bento-badge-success small"><i class="fa-solid fa-shield-halved me-1"></i> Official Registrar Reply</span>
                                        <span class="text-muted small"><?php echo format_datetime($inq['replied_at']); ?></span>
                                    </div>
                                    <div class="text-light small lh-base">
                                        <?php echo nl2br(htmlspecialchars($inq['reply'])); ?>
                                    </div>
                                </div>
                            <?php else: ?>
                                <div class="text-warning small fst-italic">
                                    <i class="fa-solid fa-hourglass-half me-1"></i> Awaiting Registrar response...
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="text-center py-5 text-secondary">
                    <i class="fa-solid fa-envelope-open-text fs-2 text-muted mb-2"></i>
                    <p class="small mb-0">No messages sent yet. Use the form on the left to send an inquiry.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
