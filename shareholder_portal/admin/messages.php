<?php
/**
 * Registrar Direct Inquiries & Communication Inbox
 */

$page_title = 'Direct Inquiries Inbox';
$active_nav = 'admin_messages';

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_admin();

// Handle Reply to Message
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_inquiry_reply'])) {
    $msg_id = (int)($_POST['message_id'] ?? 0);
    $reply_text = sanitize($_POST['reply'] ?? '');

    if ($msg_id > 0 && !empty($reply_text)) {
        $stmt = $pdo->prepare("
            UPDATE contact_messages 
            SET reply = ?, status = 'replied', replied_by = ?, replied_at = NOW() 
            WHERE id = ?
        ");
        $stmt->execute([$reply_text, $_SESSION['user_id'], $msg_id]);

        set_flash('success', 'Reply transmitted to shareholder.');
        header("Location: messages.php");
        exit;
    }
}

// Fetch all contact messages
$stmt = $pdo->query("
    SELECT cm.*, 
           u.name AS shareholder_name, u.email AS shareholder_email, u.folio_number,
           c.name AS company_name, c.symbol AS company_symbol,
           rep.name AS replier_name
    FROM contact_messages cm
    JOIN users u ON cm.user_id = u.id
    JOIN companies c ON cm.company_id = c.id
    LEFT JOIN users rep ON cm.replied_by = rep.id
    ORDER BY cm.status ASC, cm.created_at DESC
");
$inquiries = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-4 gap-3">
    <div>
        <h2 class="fw-extrabold text-light mb-1">Direct Inquiries Inbox</h2>
        <p class="text-secondary small mb-0">Shareholder inquiries and official corporate secretarial replies</p>
    </div>
</div>

<!-- Inquiries Bento Card -->
<div class="bento-card">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h5 class="fw-bold text-light mb-0"><i class="fa-solid fa-envelope-open-text text-cyan me-2"></i>Inquiries (<?php echo count($inquiries); ?> Total)</h5>
    </div>

    <div class="d-flex flex-column gap-3">
        <?php if (!empty($inquiries)): ?>
            <?php foreach ($inquiries as $inq): ?>
                <div class="p-4 rounded-3" style="background: rgba(15, 23, 42, 0.6); border: 1px solid rgba(255,255,255,0.06);">
                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-start gap-2 mb-2">
                        <div>
                            <div class="d-flex align-items-center gap-2 mb-1">
                                <span class="badge bento-badge-indigo"><?php echo htmlspecialchars($inq['company_symbol']); ?></span>
                                <h6 class="fw-bold text-light mb-0"><?php echo htmlspecialchars($inq['subject']); ?></h6>
                            </div>
                            <div class="small text-secondary">
                                From: <strong class="text-light"><?php echo htmlspecialchars($inq['shareholder_name']); ?></strong> (<?php echo htmlspecialchars($inq['shareholder_email']); ?>) &bull; Folio: <span class="text-info"><?php echo htmlspecialchars($inq['folio_number'] ?? 'N/A'); ?></span>
                            </div>
                        </div>
                        <div>
                            <?php echo render_status_badge($inq['status']); ?>
                        </div>
                    </div>

                    <p class="text-light small p-3 rounded-3 mb-3" style="background: rgba(30, 41, 59, 0.4); border: 1px solid rgba(255,255,255,0.04);">
                        <?php echo nl2br(htmlspecialchars($inq['message'])); ?>
                    </p>

                    <?php if (!empty($inq['reply'])): ?>
                        <!-- Already Replied Box -->
                        <div class="p-3 rounded-3 bento-card-gradient-2 mb-2">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="badge bento-badge-success small"><i class="fa-solid fa-reply me-1"></i> Sent Reply (by <?php echo htmlspecialchars($inq['replier_name'] ?? 'Registrar'); ?>)</span>
                                <span class="text-muted small"><?php echo format_datetime($inq['replied_at']); ?></span>
                            </div>
                            <div class="text-light small lh-base">
                                <?php echo nl2br(htmlspecialchars($inq['reply'])); ?>
                            </div>
                        </div>
                    <?php else: ?>
                        <!-- Reply Form Accordion / Box -->
                        <form method="POST" action="messages.php" class="pt-2">
                            <input type="hidden" name="message_id" value="<?php echo $inq['id']; ?>">
                            <input type="hidden" name="send_inquiry_reply" value="1">
                            
                            <div class="mb-2">
                                <textarea name="reply" class="form-control form-bento-control" rows="2" placeholder="Type reply to shareholder..." required></textarea>
                            </div>
                            <div class="text-end">
                                <button type="submit" class="btn btn-sm btn-bento-primary">
                                    <i class="fa-solid fa-reply me-1"></i> Send Reply to Shareholder
                                </button>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="text-center py-5 text-secondary">
                <i class="fa-solid fa-inbox display-4 text-muted mb-2"></i>
                <p class="small mb-0">No direct inquiries received yet.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
