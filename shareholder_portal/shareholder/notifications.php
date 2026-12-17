<?php
/**
 * Shareholder Notification Center & Phone SMS Receiver
 * Displays individual price drop alerts, email notifications, and mobile SMS receiver
 */

$page_title = 'Alerts & Phone SMS Notifications';
$active_nav = 'sh_notifications';

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/notifications.php';
require_shareholder();

$user_id = $_SESSION['user_id'];
$user = get_logged_user($pdo);

// Handle Preferences Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_preferences'])) {
    $notify_email = isset($_POST['notify_email']) ? 1 : 0;
    $notify_sms = isset($_POST['notify_sms']) ? 1 : 0;
    $phone = sanitize($_POST['phone'] ?? '');
    $drop_threshold = (float)($_POST['drop_alert_threshold'] ?? 0.00);

    $stmt = $pdo->prepare("
        UPDATE users 
        SET notify_email = ?, notify_sms = ?, phone = ?, drop_alert_threshold = ? 
        WHERE id = ?
    ");
    $stmt->execute([$notify_email, $notify_sms, $phone, $drop_threshold, $user_id]);

    set_flash('success', 'Notification preferences and mobile alert settings saved.');
    header("Location: notifications.php");
    exit;
}

// Handle Mark All as Read
if (isset($_GET['action']) && $_GET['action'] === 'mark_read') {
    $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
    $stmt->execute([$user_id]);

    set_flash('info', 'All notifications marked as read.');
    header("Location: notifications.php");
    exit;
}

// Fetch all notifications for this shareholder
$notifications = get_user_notifications($pdo, $user_id, 50);

require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-4 gap-3">
    <div>
        <div class="d-flex align-items-center gap-2 mb-1">
            <h2 class="fw-extrabold text-light mb-0">Alerts & Mobile SMS Receiver</h2>
            <?php if ($unread_notifications_count > 0): ?>
                <span class="badge bento-badge-danger"><?php echo $unread_notifications_count; ?> New Unread</span>
            <?php else: ?>
                <span class="badge bento-badge-success">All Caught Up</span>
            <?php endif; ?>
        </div>
        <p class="text-secondary small mb-0">Individual price drop alerts dispatched to your registered Email & Mobile Phone</p>
    </div>
    <div class="d-flex align-items-center flex-wrap gap-2">
        <button type="button" class="btn btn-warning btn-sm fw-bold text-dark" onclick="simulateSharePriceDrop(this)">
            <i class="fa-solid fa-bolt me-1"></i> Test Phone Drop Alert
        </button>
        <button type="button" class="btn btn-bento-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#prefModal">
            <i class="fa-solid fa-sliders me-1 text-warning"></i> Alert Settings
        </button>
        <?php if ($unread_notifications_count > 0): ?>
            <a href="notifications.php?action=mark_read" class="btn btn-bento-primary btn-sm">
                <i class="fa-solid fa-check-double me-1"></i> Mark All as Read
            </a>
        <?php endif; ?>
    </div>
</div>

<div class="row g-4">
    
    <!-- Left Column (Span 7): Notification Inbox & Details -->
    <div class="col-12 col-lg-7">
        <div class="bento-card">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h5 class="fw-bold text-light mb-0"><i class="fa-solid fa-inbox text-indigo me-2"></i>Alert Inbox (<?php echo count($notifications); ?>)</h5>
                <div class="small text-secondary">
                    <span class="badge bento-badge-indigo me-1"><i class="fa-solid fa-envelope me-1"></i><?php echo htmlspecialchars($user['email']); ?></span>
                    <span class="badge bento-badge-success"><i class="fa-solid fa-mobile-screen me-1"></i><?php echo htmlspecialchars($user['phone'] ?? 'No Phone'); ?></span>
                </div>
            </div>

            <?php if (!empty($notifications)): ?>
                <div class="d-flex flex-column gap-3">
                    <?php foreach ($notifications as $n): 
                        $is_price_drop = ($n['type'] === 'price_drop');
                        $is_unread = ($n['is_read'] == 0);
                    ?>
                        <div class="p-3 rounded-3 position-relative transition-all" style="background: <?php echo $is_unread ? 'rgba(99, 102, 241, 0.15)' : 'rgba(15, 23, 42, 0.6)'; ?>; border: 1px solid <?php echo $is_unread ? 'var(--accent-indigo)' : 'rgba(255,255,255,0.06)'; ?>;">
                            
                            <!-- Header Strip -->
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div class="d-flex align-items-center gap-2">
                                    <?php if ($is_price_drop): ?>
                                        <div class="bento-icon-box bento-icon-rose mb-0" style="width: 36px; height: 36px; font-size: 1rem;">
                                            <i class="fa-solid fa-arrow-trend-down"></i>
                                        </div>
                                    <?php else: ?>
                                        <div class="bento-icon-box bento-icon-emerald mb-0" style="width: 36px; height: 36px; font-size: 1rem;">
                                            <i class="fa-solid fa-bell"></i>
                                        </div>
                                    <?php endif; ?>
                                    <div>
                                        <h6 class="fw-bold text-light mb-0"><?php echo htmlspecialchars($n['title']); ?></h6>
                                        <div class="small text-muted"><i class="fa-regular fa-clock me-1"></i><?php echo format_datetime($n['created_at']); ?></div>
                                    </div>
                                </div>
                                <div class="text-end">
                                    <span class="badge bento-badge-indigo small"><i class="fa-solid fa-paper-plane me-1"></i><?php echo strtoupper($n['channel']); ?></span>
                                    <?php if ($is_unread): ?>
                                        <span class="badge bg-danger rounded-pill ms-1">New</span>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- Notification Message Body -->
                            <p class="text-light small mb-2 lh-base">
                                <?php echo htmlspecialchars($n['message']); ?>
                            </p>

                            <!-- If Price Drop: Detailed Holding Breakdown Table -->
                            <?php if ($is_price_drop && $n['old_price'] !== null): ?>
                                <div class="p-3 bg-dark bg-opacity-70 rounded-3 mt-2 border border-secondary border-opacity-25 small">
                                    <div class="row g-2 text-center">
                                        <div class="col-3 text-start">
                                            <div class="text-secondary small">Previous CMP</div>
                                            <div class="text-light fw-bold"><?php echo format_currency($n['old_price']); ?></div>
                                        </div>
                                        <div class="col-3 text-center">
                                            <div class="text-secondary small">New CMP</div>
                                            <div class="text-danger fw-bold"><?php echo format_currency($n['new_price']); ?></div>
                                        </div>
                                        <div class="col-3 text-center">
                                            <div class="text-secondary small">Your Shares</div>
                                            <div class="text-light fw-bold"><?php echo number_format($n['individual_shares_held']); ?> Units</div>
                                        </div>
                                        <div class="col-3 text-end">
                                            <div class="text-secondary small">Impact on You</div>
                                            <div class="text-danger fw-bold">-<?php echo format_currency($n['individual_impact_value']); ?></div>
                                        </div>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <!-- Delivery Metadata -->
                            <div class="d-flex justify-content-between align-items-center mt-2 pt-2 border-top border-secondary border-opacity-25 text-secondary small">
                                <div>
                                    <i class="fa-solid fa-at me-1 text-info"></i> To: <?php echo htmlspecialchars($n['recipient_email']); ?>
                                </div>
                                <div>
                                    <i class="fa-solid fa-mobile-screen me-1 text-success"></i> Phone: <?php echo htmlspecialchars($n['recipient_phone'] ?? 'N/A'); ?>
                                </div>
                            </div>

                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="text-center py-5 text-secondary">
                    <i class="fa-solid fa-bell-slash display-4 text-muted mb-2"></i>
                    <h5 class="text-light fw-bold">No Alerts in Inbox</h5>
                    <p class="small mb-0">You will automatically receive Email and SMS notifications here whenever a company share price drops.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Right Column (Span 5): Simulated Mobile Phone SMS Receiver -->
    <div class="col-12 col-lg-5">
        <div class="bento-card sticky-top" style="top: 100px;">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h5 class="fw-bold text-light mb-0"><i class="fa-solid fa-mobile-screen-button text-success me-2"></i>Phone SMS Receiver</h5>
                    <span class="text-secondary small">Live smartphone SMS message simulator</span>
                </div>
                <span class="badge bento-badge-success"><span class="pulse-dot online me-1"></span>Connected</span>
            </div>

            <!-- Realistic Smartphone Frame -->
            <div class="phone-mockup mx-auto shadow-2xl" style="max-width: 340px; background: #000; border-radius: 40px; padding: 12px; border: 4px solid #334155; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.9);">
                
                <!-- Phone Screen -->
                <div class="phone-screen rounded-4 overflow-hidden position-relative d-flex flex-column" style="height: 520px; background: #0b0f19; font-family: -apple-system, BlinkMacSystemFont, 'SF Pro Text', sans-serif;">
                    
                    <!-- Top Dynamic Island / Status Bar -->
                    <div class="d-flex justify-content-between align-items-center px-4 py-2 text-light" style="font-size: 11px; z-index: 10;">
                        <span class="fw-bold"><?php echo date('h:i'); ?></span>
                        <div style="width: 80px; height: 16px; background: #000; border-radius: 20px; margin: 0 auto;"></div>
                        <div class="d-flex gap-1">
                            <i class="fa-solid fa-signal"></i>
                            <i class="fa-solid fa-wifi"></i>
                            <i class="fa-solid fa-battery-full"></i>
                        </div>
                    </div>

                    <!-- SMS Messages App Header -->
                    <div class="px-3 py-2 border-bottom border-secondary border-opacity-25 d-flex align-items-center gap-2 bg-dark">
                        <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center fw-bold" style="width: 32px; height: 32px; font-size: 12px;">
                            RTA
                        </div>
                        <div>
                            <div class="fw-bold text-light small mb-0">Corporate Registrar SMS</div>
                            <div class="text-success" style="font-size: 10px;">Official Verified Sender</div>
                        </div>
                    </div>

                    <!-- Phone Messages Stream -->
                    <div class="flex-grow-1 p-3 overflow-y-auto d-flex flex-column gap-2" style="font-size: 12px;">
                        <div class="text-center text-muted my-1" style="font-size: 10px;">Today, SMS Broadcast</div>
                        
                        <?php 
                        $has_sms = false;
                        foreach ($notifications as $n): 
                            if ($n['channel'] === 'sms' || $n['channel'] === 'both'):
                                $has_sms = true;
                                $is_drop = ($n['type'] === 'price_drop');
                        ?>
                            <div class="d-flex flex-column align-items-start">
                                <div class="p-2 px-3 rounded-4 mb-1" style="background: <?php echo $is_drop ? 'rgba(244, 63, 94, 0.25)' : 'rgba(99, 102, 241, 0.25)'; ?>; border: 1px solid <?php echo $is_drop ? '#fb7185' : '#818cf8'; ?>; color: #f8fafc; border-bottom-left-radius: 4px; max-width: 90%;">
                                    <div class="fw-bold mb-1" style="color: <?php echo $is_drop ? '#fb7185' : '#818cf8'; ?>;">
                                        <i class="fa-solid <?php echo $is_drop ? 'fa-triangle-exclamation' : 'fa-bell'; ?> me-1"></i>
                                        <?php echo htmlspecialchars($n['company_symbol'] ?? 'RTA'); ?>
                                    </div>
                                    <div style="line-height: 1.35;">
                                        <?php echo htmlspecialchars($n['message']); ?>
                                    </div>
                                </div>
                                <span class="text-muted ps-1" style="font-size: 9px;"><?php echo format_datetime($n['created_at']); ?> &bull; Delivered to <?php echo htmlspecialchars($user['phone'] ?? 'Phone'); ?></span>
                            </div>
                        <?php 
                            endif;
                        endforeach; 
                        
                        if (!$has_sms):
                        ?>
                            <div class="text-center text-muted py-5">
                                <i class="fa-solid fa-comment-dots fs-3 mb-2"></i>
                                <div>No SMS received yet.</div>
                                <div class="small">When a company CMP drops, SMS alerts will arrive here.</div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Bottom Home Bar -->
                    <div class="py-2 text-center">
                        <div style="width: 100px; height: 4px; background: #94a3b8; border-radius: 4px; margin: 0 auto;"></div>
                    </div>

                </div>
            </div>

        </div>
    </div>

</div>

<!-- Modal: Alert Preferences -->
<div class="modal fade" id="prefModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content bento-modal">
            <form method="POST" action="notifications.php">
                <input type="hidden" name="update_preferences" value="1">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold text-light"><i class="fa-solid fa-sliders text-warning me-2"></i>Share Drop Alert Preferences</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    
                    <div class="mb-4">
                        <label class="form-label text-secondary small fw-bold">Mobile Phone Number for SMS Alerts *</label>
                        <div class="input-group">
                            <span class="input-group-text bg-dark border-secondary text-secondary"><i class="fa-solid fa-mobile-screen"></i></span>
                            <input type="text" name="phone" class="form-control form-bento-control" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" placeholder="+1 (555) 234-5678" required>
                        </div>
                        <div class="form-text text-muted small">SMS alerts will be sent to this number whenever your company shares drop.</div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label text-secondary small fw-bold">Price Drop Sensitivity Threshold</label>
                        <select name="drop_alert_threshold" class="form-select form-bento-select">
                            <option value="0.00" <?php echo ($user['drop_alert_threshold'] == 0) ? 'selected' : ''; ?>>Notify on Any Drop (> 0%) - Recommended</option>
                            <option value="2.00" <?php echo ($user['drop_alert_threshold'] == 2) ? 'selected' : ''; ?>>Notify only if drop exceeds 2%</option>
                            <option value="5.00" <?php echo ($user['drop_alert_threshold'] == 5) ? 'selected' : ''; ?>>Notify only if drop exceeds 5%</option>
                            <option value="10.00" <?php echo ($user['drop_alert_threshold'] == 10) ? 'selected' : ''; ?>>Notify only if drop exceeds 10%</option>
                        </select>
                    </div>

                    <h6 class="text-indigo fw-bold text-uppercase small mb-3"><i class="fa-solid fa-bell me-1"></i> Active Channels</h6>
                    
                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" name="notify_email" id="chkEmail" <?php echo ($user['notify_email'] == 1) ? 'checked' : ''; ?>>
                        <label class="form-check-label text-light small fw-bold" for="chkEmail">
                            Email Notifications
                            <div class="text-secondary fw-normal">Receive detailed portfolio impact reports at <?php echo htmlspecialchars($user['email']); ?></div>
                        </label>
                    </div>

                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" name="notify_sms" id="chkSms" <?php echo ($user['notify_sms'] == 1) ? 'checked' : ''; ?>>
                        <label class="form-check-label text-light small fw-bold" for="chkSms">
                            Mobile Phone SMS Messages
                            <div class="text-secondary fw-normal">Receive instant SMS text message alerts on your mobile phone</div>
                        </label>
                    </div>

                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-bento-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-bento-primary"><i class="fa-solid fa-floppy-disk me-1"></i> Save Preferences</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
