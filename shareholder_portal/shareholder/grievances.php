<?php
/**
 * Shareholder Grievance Redressal & Two-Way Ticket Resolution
 */

$page_title = 'Grievance Redressal Desk';
$active_nav = 'sh_grievances';

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_shareholder();

$user_id = $_SESSION['user_id'];
$user = get_logged_user($pdo);

// Handle New Grievance Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_grievance'])) {
    $company_id = (int)($_POST['company_id'] ?? 0);
    $category = sanitize($_POST['category'] ?? 'General');
    $priority = sanitize($_POST['priority'] ?? 'medium');
    $subject = sanitize($_POST['subject'] ?? '');
    $message = sanitize($_POST['message'] ?? '');

    if (empty($company_id) || empty($subject) || empty($message)) {
        set_flash('danger', 'Please select a company and provide a subject and description.');
    } else {
        $ticket_number = 'TKT-' . date('Y') . '-' . strtoupper(substr(uniqid(), -6));
        
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("
                INSERT INTO grievances (user_id, company_id, ticket_number, category, subject, status, priority) 
                VALUES (?, ?, ?, ?, ?, 'open', ?)
            ");
            $stmt->execute([$user_id, $company_id, $ticket_number, $category, $subject, $priority]);
            $grievance_id = $pdo->lastInsertId();

            // Insert initial message
            $stmt = $pdo->prepare("
                INSERT INTO grievance_messages (grievance_id, sender_id, sender_role, message) 
                VALUES (?, ?, 'shareholder', ?)
            ");
            $stmt->execute([$grievance_id, $user_id, $message]);

            $pdo->commit();
            set_flash('success', "Grievance ticket <strong>{$ticket_number}</strong> registered. The Registrar will review and reply.");
            header("Location: grievances.php?ticket={$grievance_id}");
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            set_flash('danger', 'Error submitting grievance: ' . $e->getMessage());
        }
    }
}

// Handle Shareholder Reply to Existing Grievance
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reply_grievance'])) {
    $grievance_id = (int)($_POST['grievance_id'] ?? 0);
    $reply_message = sanitize($_POST['reply_message'] ?? '');

    if (!empty($reply_message) && $grievance_id > 0) {
        // Verify ownership
        $stmt = $pdo->prepare("SELECT id FROM grievances WHERE id = ? AND user_id = ?");
        $stmt->execute([$grievance_id, $user_id]);
        if ($stmt->fetch()) {
            $stmt = $pdo->prepare("
                INSERT INTO grievance_messages (grievance_id, sender_id, sender_role, message) 
                VALUES (?, ?, 'shareholder', ?)
            ");
            $stmt->execute([$grievance_id, $user_id, $reply_message]);

            // If ticket was resolved, reopening or keeping in_progress
            $stmt = $pdo->prepare("UPDATE grievances SET status = 'in_progress', updated_at = NOW() WHERE id = ?");
            $stmt->execute([$grievance_id]);

            set_flash('success', 'Your reply has been sent to the Registrar.');
            header("Location: grievances.php?ticket={$grievance_id}");
            exit;
        }
    }
}

// Fetch all registered companies for dropdown
$companies = $pdo->query("SELECT id, name, symbol FROM companies ORDER BY name ASC")->fetchAll();

// Fetch shareholder's grievances
$stmt = $pdo->prepare("
    SELECT g.*, c.name AS company_name, c.symbol AS company_symbol,
           (SELECT COUNT(*) FROM grievance_messages gm WHERE gm.grievance_id = g.id) AS msg_count
    FROM grievances g
    JOIN companies c ON g.company_id = c.id
    WHERE g.user_id = ?
    ORDER BY g.updated_at DESC
");
$stmt->execute([$user_id]);
$grievances = $stmt->fetchAll();

// Check if a specific ticket is opened for conversation view
$selected_ticket_id = isset($_GET['ticket']) ? (int)$_GET['ticket'] : (count($grievances) > 0 ? $grievances[0]['id'] : 0);
$selected_grievance = null;
$messages = [];

if ($selected_ticket_id > 0) {
    $stmt = $pdo->prepare("
        SELECT g.*, c.name AS company_name, c.symbol AS company_symbol, c.contact_email
        FROM grievances g
        JOIN companies c ON g.company_id = c.id
        WHERE g.id = ? AND g.user_id = ?
    ");
    $stmt->execute([$selected_ticket_id, $user_id]);
    $selected_grievance = $stmt->fetch();

    if ($selected_grievance) {
        $stmt = $pdo->prepare("
            SELECT gm.*, u.name AS sender_name 
            FROM grievance_messages gm 
            JOIN users u ON gm.sender_id = u.id 
            WHERE gm.grievance_id = ? 
            ORDER BY gm.created_at ASC
        ");
        $stmt->execute([$selected_ticket_id]);
        $messages = $stmt->fetchAll();
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-4 gap-3">
    <div>
        <h2 class="fw-extrabold text-light mb-1">Shareholder Grievance Desk</h2>
        <p class="text-secondary small mb-0">Direct resolution & inquiry tracking with the Company Registrar (RTA)</p>
    </div>
    <div>
        <button type="button" class="btn btn-bento-primary" data-bs-toggle="modal" data-bs-target="#newGrievanceModal">
            <i class="fa-solid fa-plus-circle me-1"></i> Lodge New Grievance
        </button>
    </div>
</div>

<div class="row g-4 grievance-layout">
    <!-- Left Column: Tickets List -->
    <div class="col-12 col-lg-5 col-xl-4">
        <div class="bento-card p-3">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold text-light mb-0"><i class="fa-solid fa-list-check me-2 text-indigo"></i>My Service Tickets</h6>
                <span class="badge bento-badge-indigo"><?php echo count($grievances); ?> Tickets</span>
            </div>

            <?php if (!empty($grievances)): ?>
                <div class="d-flex flex-column gap-2" style="max-height: 600px; overflow-y: auto;">
                    <?php foreach ($grievances as $g): 
                        $is_active = ($selected_ticket_id === (int)$g['id']);
                    ?>
                        <a href="grievances.php?ticket=<?php echo $g['id']; ?>" class="text-decoration-none">
                            <div class="grievance-ticket-item <?php echo $is_active ? 'active' : ''; ?>">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <span class="badge bento-badge-indigo small"><?php echo htmlspecialchars($g['company_symbol']); ?></span>
                                    <?php echo render_status_badge($g['status']); ?>
                                </div>
                                <div class="fw-bold text-light small mb-2 grievance-ticket-title"><?php echo htmlspecialchars($g['subject']); ?></div>
                                <div class="d-flex justify-content-between align-items-center small text-secondary">
                                    <span><?php echo htmlspecialchars($g['ticket_number']); ?></span>
                                    <span><i class="fa-solid fa-comments me-1"></i><?php echo $g['msg_count']; ?></span>
                                </div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="text-center py-4 text-secondary">
                    <i class="fa-solid fa-headset fs-2 text-muted mb-2"></i>
                    <p class="small mb-0">No grievances filed yet.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Right Column: Conversation Thread -->
    <div class="col-12 col-lg-7 col-xl-8">
        <?php if ($selected_grievance): ?>
            <div class="bento-card d-flex flex-column" style="min-height: 600px;">
                <!-- Header -->
                <div class="grievance-thread-header">
                    <div>
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <h5 class="fw-bold text-light mb-0"><?php echo htmlspecialchars($selected_grievance['subject']); ?></h5>
                            <?php echo render_status_badge($selected_grievance['status']); ?>
                        </div>
                        <div class="text-secondary small">
                            Ticket: <strong class="text-info"><?php echo htmlspecialchars($selected_grievance['ticket_number']); ?></strong> &bull;
                            Company: <strong class="text-light"><?php echo htmlspecialchars($selected_grievance['company_name']); ?></strong> (<?php echo htmlspecialchars($selected_grievance['company_symbol']); ?>) &bull;
                            Category: <span class="badge bento-badge-indigo"><?php echo htmlspecialchars($selected_grievance['category']); ?></span>
                        </div>
                    </div>
                </div>

                <!-- Messages Stream -->
                <div class="grievance-thread-list">
                    <?php foreach ($messages as $msg): 
                        $isAdminMsg = ($msg['sender_role'] === 'admin');
                    ?>
                        <div class="d-flex flex-column <?php echo $isAdminMsg ? 'align-items-end' : 'align-items-start'; ?>">
                            <div class="small text-secondary mb-1">
                                <?php if ($isAdminMsg): ?>
                                    <span class="badge bento-badge-success me-1"><i class="fa-solid fa-shield-halved"></i> Registrar Reply</span>
                                <?php else: ?>
                                    <span class="badge bento-badge-indigo me-1"><i class="fa-solid fa-user"></i> You</span>
                                <?php endif; ?>
                                <span class="text-muted"><?php echo format_datetime($msg['created_at']); ?></span>
                            </div>
                            <div class="chat-bubble <?php echo $isAdminMsg ? 'chat-bubble-admin' : 'chat-bubble-shareholder'; ?>">
                                <?php echo nl2br(htmlspecialchars($msg['message'])); ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Reply Input -->
                <?php if ($selected_grievance['status'] !== 'closed'): ?>
                    <form method="POST" action="grievances.php" class="grievance-reply-form">
                        <input type="hidden" name="grievance_id" value="<?php echo $selected_grievance['id']; ?>">
                        <input type="hidden" name="reply_grievance" value="1">

                        <div class="input-group">
                            <textarea name="reply_message" class="form-control form-bento-control" rows="2" placeholder="Type your follow-up message to the Registrar..." required></textarea>
                            <button type="submit" class="btn btn-bento-primary px-4">
                                <i class="fa-solid fa-paper-plane me-1"></i> Send Reply
                            </button>
                        </div>
                    </form>
                <?php else: ?>
                    <div class="alert alert-secondary bento-card py-2 text-center small text-secondary">
                        <i class="fa-solid fa-lock me-1"></i> This grievance ticket is marked as Closed.
                    </div>
                <?php endif; ?>

            </div>
        <?php else: ?>
            <div class="bento-card text-center py-5 d-flex flex-column align-items-center justify-content-center" style="min-height: 500px;">
                <i class="fa-solid fa-comments display-4 text-secondary mb-3"></i>
                <h4 class="text-light fw-bold">Select a Grievance Ticket</h4>
                <p class="text-secondary">Click any ticket on the left or lodge a new service request.</p>
                <button type="button" class="btn btn-bento-primary" data-bs-toggle="modal" data-bs-target="#newGrievanceModal">
                    <i class="fa-solid fa-plus-circle me-1"></i> Lodge New Grievance
                </button>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal: Lodge New Grievance -->
<div class="modal fade" id="newGrievanceModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content bento-modal">
            <form method="POST" action="grievances.php">
                <input type="hidden" name="submit_grievance" value="1">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold text-light"><i class="fa-solid fa-file-circle-plus text-indigo me-2"></i>Lodge Grievance with Registrar</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label text-secondary small fw-bold">Select Concerned Company *</label>
                            <select name="company_id" class="form-select form-bento-select" required>
                                <option value="">-- Choose Company --</option>
                                <?php foreach ($companies as $c): ?>
                                    <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['name']); ?> (<?php echo htmlspecialchars($c['symbol']); ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-secondary small fw-bold">Grievance Category *</label>
                            <select name="category" class="form-select form-bento-select" required>
                                <option value="Dividend">Dividend Non-receipt / Correction</option>
                                <option value="Share Transfer">Share Transfer / Transmission</option>
                                <option value="Dematerialisation">Dematerialisation (Physical to Demat)</option>
                                <option value="Annual Report">Annual Report & Notices</option>
                                <option value="Address Change">Bank Mandate / Address Change</option>
                                <option value="General" selected>General Investor Query</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-secondary small fw-bold">Priority Level</label>
                            <select name="priority" class="form-select form-bento-select">
                                <option value="low">Low</option>
                                <option value="medium" selected>Medium</option>
                                <option value="high">High / Urgent</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-secondary small fw-bold">Master Folio Reference</label>
                            <input type="text" class="form-control form-bento-control" value="<?php echo htmlspecialchars($user['folio_number'] ?? 'N/A'); ?>" readonly>
                        </div>
                        <div class="col-12">
                            <label class="form-label text-secondary small fw-bold">Subject / Summary *</label>
                            <input type="text" name="subject" class="form-control form-bento-control" placeholder="e.g. Non-credit of interim dividend for Q3" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label text-secondary small fw-bold">Detailed Explanation *</label>
                            <textarea name="message" class="form-control form-bento-control" rows="4" placeholder="Describe the issue, bank transaction reference, certificate numbers, etc." required></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-bento-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-bento-primary"><i class="fa-solid fa-paper-plane me-1"></i> Submit Grievance</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
