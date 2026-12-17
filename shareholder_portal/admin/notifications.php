<?php
/**
 * Registrar Notification Dispatch Monitor & Broadcast Console
 */

$page_title = 'Notification Dispatch Logs';
$active_nav = 'admin_notifications';

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/notifications.php';
require_admin();

// Handle Manual Broadcast to Shareholders of a Company
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_broadcast'])) {
    $company_id = (int)($_POST['company_id'] ?? 0);
    $type = sanitize($_POST['type'] ?? 'general');
    $title = sanitize($_POST['title'] ?? '');
    $message = sanitize($_POST['message'] ?? '');
    $channel = sanitize($_POST['channel'] ?? 'both');

    if (empty($company_id) || empty($title) || empty($message)) {
        set_flash('danger', 'Please choose a company, title, and alert message.');
    } else {
        // Fetch all shareholders holding shares in that company
        $stmt = $pdo->prepare("
            SELECT sh.quantity, u.id AS user_id, u.name, u.email, u.phone, u.notify_email, u.notify_sms 
            FROM share_holdings sh 
            JOIN users u ON sh.user_id = u.id 
            WHERE sh.company_id = ? AND sh.quantity > 0
        ");
        $stmt->execute([$company_id]);
        $recipients = $stmt->fetchAll();

        $sent_count = 0;
        foreach ($recipients as $r) {
            $stmt_ins = $pdo->prepare("
                INSERT INTO notifications (user_id, company_id, type, channel, recipient_email, recipient_phone, title, message, status, is_read) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'delivered', 0)
            ");
            $stmt_ins->execute([
                $r['user_id'],
                $company_id,
                $type,
                $channel,
                $r['email'],
                $r['phone'],
                $title,
                $message
            ]);

            if ($r['notify_email'] && ($channel === 'email' || $channel === 'both')) {
                dispatch_email($r['email'], $title, nl2br(htmlspecialchars($message)));
            }
            if ($r['notify_sms'] && ($channel === 'sms' || $channel === 'both')) {
                dispatch_sms($r['phone'], "[RTA Alert] " . $title . ": " . $message);
            }
            $sent_count++;
        }

        set_flash('success', "Broadcast successfully dispatched to <strong>{$sent_count}</strong> individual shareholders via <strong>" . strtoupper($channel) . "</strong>.");
        header("Location: notifications.php");
        exit;
    }
}

// Fetch all companies for broadcast dropdown
$companies = $pdo->query("SELECT id, name, symbol FROM companies ORDER BY name ASC")->fetchAll();

// Fetch all notification dispatch logs
$stmt = $pdo->query("
    SELECT n.*, 
           u.name AS shareholder_name, u.folio_number,
           c.name AS company_name, c.symbol AS company_symbol
    FROM notifications n
    JOIN users u ON n.user_id = u.id
    LEFT JOIN companies c ON n.company_id = c.id
    ORDER BY n.created_at DESC
");
$logs = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-4 gap-3">
    <div>
        <h2 class="fw-extrabold text-light mb-1">Email & Phone SMS Dispatch Monitor</h2>
        <p class="text-secondary small mb-0">Audit logs of automated price drop alerts and corporate broadcasts to individual shareholders</p>
    </div>
    <div>
        <button type="button" class="btn btn-bento-primary" data-bs-toggle="modal" data-bs-target="#broadcastModal">
            <i class="fa-solid fa-tower-broadcast me-1"></i> Send Manual Shareholder Broadcast
        </button>
    </div>
</div>

<!-- Dispatch Logs Table Card -->
<div class="bento-card">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <h5 class="fw-bold text-light mb-0"><i class="fa-solid fa-list-check text-indigo me-2"></i>Outbound Notification Logs (<?php echo count($logs); ?> Dispatches)</h5>
        
        <div class="input-group input-group-sm" style="max-width: 250px;">
            <span class="input-group-text bg-dark border-secondary text-secondary"><i class="fa-solid fa-search"></i></span>
            <input type="text" class="form-control form-bento-control table-search-input" data-target-table="dispatchLogsTable" placeholder="Search dispatches...">
        </div>
    </div>

    <div class="table-responsive">
        <table class="table-bento" id="dispatchLogsTable">
            <thead>
                <tr>
                    <th>Shareholder Recipient</th>
                    <th>Contact Channels</th>
                    <th>Company</th>
                    <th>Alert Type</th>
                    <th>Subject / Message</th>
                    <th class="text-end">Drop / Impact</th>
                    <th>Delivered At</th>
                    <th class="text-center">Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($logs)): ?>
                    <?php foreach ($logs as $l): 
                        $is_drop = ($l['type'] === 'price_drop');
                    ?>
                        <tr>
                            <td>
                                <div class="fw-bold text-light"><?php echo htmlspecialchars($l['shareholder_name']); ?></div>
                                <div class="small text-secondary"><?php echo htmlspecialchars($l['folio_number'] ?? 'N/A'); ?></div>
                            </td>
                            <td>
                                <div class="small text-info"><i class="fa-solid fa-envelope me-1"></i><?php echo htmlspecialchars($l['recipient_email']); ?></div>
                                <div class="small text-success"><i class="fa-solid fa-mobile-screen me-1"></i><?php echo htmlspecialchars($l['recipient_phone'] ?? 'N/A'); ?></div>
                            </td>
                            <td>
                                <?php if (!empty($l['company_symbol'])): ?>
                                    <span class="badge bento-badge-indigo"><?php echo htmlspecialchars($l['company_symbol']); ?></span>
                                <?php else: ?>
                                    <span class="text-muted">General</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($is_drop): ?>
                                    <span class="badge bento-badge-danger"><i class="fa-solid fa-arrow-trend-down me-1"></i>Price Drop</span>
                                <?php else: ?>
                                    <span class="badge bento-badge-info"><?php echo ucfirst($l['type']); ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="fw-semibold text-light small text-truncate" style="max-width: 250px;"><?php echo htmlspecialchars($l['title']); ?></div>
                                <div class="small text-secondary text-truncate" style="max-width: 250px;"><?php echo htmlspecialchars($l['message']); ?></div>
                            </td>
                            <td class="text-end">
                                <?php if ($is_drop && $l['drop_percent'] !== null): ?>
                                    <div class="text-danger fw-bold">-<?php echo number_format($l['drop_percent'], 1); ?>%</div>
                                    <div class="small text-muted">-<?php echo format_currency($l['individual_impact_value']); ?></div>
                                <?php else: ?>
                                    <span class="text-muted">&ndash;</span>
                                <?php endif; ?>
                            </td>
                            <td class="small text-secondary"><?php echo format_datetime($l['created_at']); ?></td>
                            <td class="text-center">
                                <span class="badge bento-badge-success"><i class="fa-solid fa-check-double me-1"></i>Delivered</span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8" class="text-center py-4 text-secondary">No notification logs recorded yet.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal: Manual Broadcast -->
<div class="modal fade" id="broadcastModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content bento-modal">
            <form method="POST" action="notifications.php">
                <input type="hidden" name="send_broadcast" value="1">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold text-light"><i class="fa-solid fa-tower-broadcast text-indigo me-2"></i>Send Broadcast to Company Shareholders</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label text-secondary small fw-bold">Select Target Company *</label>
                            <select name="company_id" class="form-select form-bento-select" required>
                                <option value="">-- Choose Company --</option>
                                <?php foreach ($companies as $c): ?>
                                    <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['name']); ?> (<?php echo htmlspecialchars($c['symbol']); ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-secondary small fw-bold">Broadcast Category</label>
                            <select name="type" class="form-select form-bento-select">
                                <option value="general">General Investor Notice</option>
                                <option value="price_drop">Price Volatility Alert</option>
                                <option value="dividend">Dividend Payout Notice</option>
                                <option value="voting">AGM / Voting Reminder</option>
                            </select>
                        </div>
                        <div class="col-md-12">
                            <label class="form-label text-secondary small fw-bold">Dispatch Delivery Channels *</label>
                            <select name="channel" class="form-select form-bento-select">
                                <option value="both" selected>Both Email and Phone SMS Message</option>
                                <option value="email">Email Only</option>
                                <option value="sms">Phone SMS Only</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label text-secondary small fw-bold">Alert Subject / Title *</label>
                            <input type="text" name="title" class="form-control form-bento-control" placeholder="e.g. Dividend Distribution Schedule for FY 2026-27" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label text-secondary small fw-bold">Broadcast Message Body *</label>
                            <textarea name="message" class="form-control form-bento-control" rows="4" placeholder="Detailed message to be sent to all shareholders holding shares in this company..." required></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-bento-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-bento-primary"><i class="fa-solid fa-paper-plane me-1"></i> Dispatch Broadcast</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
