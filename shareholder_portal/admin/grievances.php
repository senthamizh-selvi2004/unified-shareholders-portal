<?php
/**
 * Registrar Grievance Redressal & Two-Way Reply Desk
 */

$page_title = 'Registrar Grievances Desk';
$active_nav = 'admin_grievances';

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_admin();

// Handle Admin Reply to Grievance
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_reply'])) {
    $grievance_id = (int)($_POST['grievance_id'] ?? 0);
    $reply_message = sanitize($_POST['reply_message'] ?? '');
    $update_status = sanitize($_POST['update_status'] ?? '');

    if (!empty($reply_message) && $grievance_id > 0) {
        $stmt = $pdo->prepare("
            INSERT INTO grievance_messages (grievance_id, sender_id, sender_role, message) 
            VALUES (?, ?, 'admin', ?)
        ");
        $stmt->execute([$grievance_id, $_SESSION['user_id'], $reply_message]);

        // Update status if selected
        if (!empty($update_status)) {
            $stmt = $pdo->prepare("UPDATE grievances SET status = ?, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$update_status, $grievance_id]);
        }

        set_flash('success', 'Official Registrar reply dispatched to shareholder.');
        header("Location: grievances.php?ticket={$grievance_id}");
        exit;
    }
}

// Handle Quick Status Change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_status'])) {
    $grievance_id = (int)($_POST['grievance_id'] ?? 0);
    $new_status = sanitize($_POST['status'] ?? 'open');

    if ($grievance_id > 0) {
        $stmt = $pdo->prepare("UPDATE grievances SET status = ?, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$new_status, $grievance_id]);

        set_flash('info', "Ticket status updated to " . ucfirst(str_replace('_', ' ', $new_status)));
        header("Location: grievances.php?ticket={$grievance_id}");
        exit;
    }
}

// Filter tickets
$status_filter = sanitize($_GET['status'] ?? '');
$sql = "
    SELECT g.*, 
           u.name AS shareholder_name, u.email AS shareholder_email, u.folio_number,
           c.name AS company_name, c.symbol AS company_symbol,
           (SELECT COUNT(*) FROM grievance_messages gm WHERE gm.grievance_id = g.id) AS msg_count
    FROM grievances g
    JOIN users u ON g.user_id = u.id
    JOIN companies c ON g.company_id = c.id
    WHERE 1=1
";
$params = [];

if (!empty($status_filter)) {
    $sql .= " AND g.status = ?";
    $params[] = $status_filter;
}

$sql .= " ORDER BY g.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$grievances = $stmt->fetchAll();

// Check if a specific ticket is selected
$selected_ticket_id = isset($_GET['ticket']) ? (int)$_GET['ticket'] : (count($grievances) > 0 ? $grievances[0]['id'] : 0);
$selected_grievance = null;
$messages = [];

if ($selected_ticket_id > 0) {
    $stmt = $pdo->prepare("
        SELECT g.*, 
               u.name AS shareholder_name, u.email AS shareholder_email, u.phone AS shareholder_phone, u.folio_number, u.pan_number,
               c.name AS company_name, c.symbol AS company_symbol
        FROM grievances g
        JOIN users u ON g.user_id = u.id
        JOIN companies c ON g.company_id = c.id
        WHERE g.id = ?
    ");
    $stmt->execute([$selected_ticket_id]);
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
        <h2 class="fw-extrabold text-light mb-1">Registrar Grievance Redressal Desk</h2>
        <p class="text-secondary small mb-0">Investor dispute resolution, dividend reconciliation, and official response center</p>
    </div>
    <div class="d-flex align-items-center gap-2 flex-wrap">
        <a href="grievances.php" class="btn <?php echo empty($status_filter) ? 'btn-bento-primary' : 'btn-bento-secondary'; ?>">All</a>
        <a href="grievances.php?status=open" class="btn <?php echo $status_filter === 'open' ? 'btn-bento-primary' : 'btn-bento-secondary'; ?>">Open</a>
        <a href="grievances.php?status=in_progress" class="btn <?php echo $status_filter === 'in_progress' ? 'btn-bento-primary' : 'btn-bento-secondary'; ?>">In Progress</a>
        <a href="grievances.php?status=resolved" class="btn <?php echo $status_filter === 'resolved' ? 'btn-bento-primary' : 'btn-bento-secondary'; ?>">Resolved</a>
    </div>
</div>

<!-- Bento Grid: Grievance Tickets & Conversation -->
<div class="grievance-shell">
    <!-- Left Column: Tickets Queue -->
    <div class="grievance-sidebar">
        <div class="bento-card bento-card-notification">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold text-light mb-0"><i class="fa-solid fa-inbox me-2 text-indigo"></i>Tickets Queue</h6>
                <span class="badge bento-badge-indigo"><?php echo count($grievances); ?> Tickets</span>
            </div>

            <?php if (!empty($grievances)): ?>
                <div class="grievance-ticket-list">
                    <?php foreach ($grievances as $g): 
                        $is_active = ($selected_ticket_id === (int)$g['id']);
                    ?>
                        <a href="grievances.php?ticket=<?php echo $g['id']; ?>&status=<?php echo urlencode($status_filter); ?>" class="text-decoration-none">
                            <div class="grievance-ticket-item <?php echo $is_active ? 'active' : ''; ?>">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <span class="badge bento-badge-indigo small"><?php echo htmlspecialchars($g['company_symbol']); ?></span>
                                    <?php echo render_status_badge($g['status']); ?>
                                </div>
                                <div class="fw-bold text-light small mb-2 grievance-ticket-title"><?php echo htmlspecialchars($g['subject']); ?></div>
                                <div class="small text-secondary mb-2">From: <strong class="text-light"><?php echo htmlspecialchars($g['shareholder_name']); ?></strong></div>
                                <div class="d-flex justify-content-between align-items-center small text-muted">
                                    <span><?php echo htmlspecialchars($g['ticket_number']); ?></span>
                                    <span><i class="fa-solid fa-comments me-1"></i><?php echo $g['msg_count']; ?></span>
                                </div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="text-center py-4 text-secondary">
                    <p class="small mb-0">No tickets found.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Right Column: Conversation Desk -->
    <div class="grievance-panel">
        <?php if ($selected_grievance): ?>
            <div class="bento-card bento-card-feature">
                
                <!-- Ticket Header & Quick Status Switch -->
                <div class="grievance-thread-header">
                    <div>
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <h5 class="fw-bold text-light mb-0"><?php echo htmlspecialchars($selected_grievance['subject']); ?></h5>
                            <?php echo render_status_badge($selected_grievance['status']); ?>
                        </div>
                        <div class="text-secondary small">
                            Ticket: <strong class="text-info"><?php echo htmlspecialchars($selected_grievance['ticket_number']); ?></strong> &bull;
                            Company: <strong class="text-light"><?php echo htmlspecialchars($selected_grievance['company_name']); ?></strong> &bull;
                            Category: <span class="badge bento-badge-indigo"><?php echo htmlspecialchars($selected_grievance['category']); ?></span>
                        </div>
                    </div>

                    <!-- Status Change Dropdown -->
                    <form method="POST" action="grievances.php" class="d-flex align-items-center gap-2">
                        <input type="hidden" name="grievance_id" value="<?php echo $selected_grievance['id']; ?>">
                        <input type="hidden" name="change_status" value="1">
                        <select name="status" class="form-select form-select-sm form-bento-select" onchange="this.form.submit()">
                            <option value="open" <?php echo $selected_grievance['status'] === 'open' ? 'selected' : ''; ?>>Status: Open</option>
                            <option value="in_progress" <?php echo $selected_grievance['status'] === 'in_progress' ? 'selected' : ''; ?>>Status: In Progress</option>
                            <option value="resolved" <?php echo $selected_grievance['status'] === 'resolved' ? 'selected' : ''; ?>>Status: Resolved</option>
                            <option value="closed" <?php echo $selected_grievance['status'] === 'closed' ? 'selected' : ''; ?>>Status: Closed</option>
                        </select>
                    </form>
                </div>

                <!-- Shareholder Meta Strip -->
                <div class="grievance-meta-strip">
                    <div><i class="fa-solid fa-user me-1 text-info"></i> <strong class="text-light"><?php echo htmlspecialchars($selected_grievance['shareholder_name']); ?></strong> (<?php echo htmlspecialchars($selected_grievance['shareholder_email']); ?>)</div>
                    <div>Folio: <strong class="text-info"><?php echo htmlspecialchars($selected_grievance['folio_number'] ?? 'N/A'); ?></strong> &bull; PAN: <strong class="text-light"><?php echo htmlspecialchars($selected_grievance['pan_number'] ?? 'N/A'); ?></strong></div>
                </div>

                <!-- Messages Stream -->
                <div class="grievance-thread-list">
                    <?php foreach ($messages as $msg): 
                        $isAdminMsg = ($msg['sender_role'] === 'admin');
                    ?>
                        <div class="d-flex flex-column <?php echo $isAdminMsg ? 'align-items-end' : 'align-items-start'; ?>">
                            <div class="small text-secondary mb-1">
                                <?php if ($isAdminMsg): ?>
                                    <span class="badge bento-badge-success me-1"><i class="fa-solid fa-shield-halved"></i> Registrar (You)</span>
                                <?php else: ?>
                                    <span class="badge bento-badge-indigo me-1"><i class="fa-solid fa-user"></i> Shareholder</span>
                                <?php endif; ?>
                                <span class="text-muted"><?php echo format_datetime($msg['created_at']); ?></span>
                            </div>
                            <div class="chat-bubble <?php echo $isAdminMsg ? 'chat-bubble-admin' : 'chat-bubble-shareholder'; ?>">
                                <?php echo nl2br(htmlspecialchars($msg['message'])); ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Reply Composer -->
                <form method="POST" action="grievances.php" class="grievance-reply-form">
                    <input type="hidden" name="grievance_id" value="<?php echo $selected_grievance['id']; ?>">
                    <input type="hidden" name="send_reply" value="1">

                    <div class="mb-2">
                        <textarea name="reply_message" class="form-control form-bento-control" rows="3" placeholder="Write official Registrar reply / resolution instructions..." required></textarea>
                    </div>

                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                        <div class="d-flex align-items-center gap-2">
                            <label class="text-secondary small">Update Status to:</label>
                            <select name="update_status" class="form-select form-select-sm form-bento-select" style="width: auto;">
                                <option value="in_progress">In Progress</option>
                                <option value="resolved" selected>Resolved</option>
                                <option value="closed">Closed</option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-bento-primary">
                            <i class="fa-solid fa-paper-plane me-1"></i> Send Official Reply
                        </button>
                    </div>
                </form>

            </div>
        <?php else: ?>
            <div class="bento-card bento-card-notification text-center py-5">
                <i class="fa-solid fa-headset display-4 text-secondary mb-3"></i>
                <h4 class="text-light fw-bold">Select a Grievance Ticket</h4>
                <p class="text-secondary">Click on any ticket in the queue on the left to read conversation and send reply.</p>
            </div>
        <?php endif; ?>
    </div>
</div>
