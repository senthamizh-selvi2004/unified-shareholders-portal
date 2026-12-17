<?php
/**
 * Individual Shareholder Notification & Price Drop Alert Service
 * Handles Email dispatch, Phone SMS messaging, and In-App alert logs.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/sms.php';
require_once __DIR__ . '/functions.php';

/**
 * Dispatch Email to Shareholder
 */
function dispatch_email($to_email, $subject, $html_body) {
    if (empty($to_email)) return false;

    $headers  = "MIME-Version: 1.0\r\n";
    $headers .= "Content-type: text/html; charset=utf-8\r\n";
    $headers .= "From: Corporate Registrar <no-reply@registrar-portal.com>\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion();

    // Standard PHP mail() execution (silenced to avoid warnings if local sendmail is unconfigured)
    @mail($to_email, $subject, $html_body, $headers);
    return true;
}

/**
 * Dispatch SMS Message to Shareholder Phone
 * Routes through Twilio Gateway if configured or sends to Simulated Phone Receiver
 */
function dispatch_sms($to_phone, $sms_text) {
    if (empty($to_phone)) return false;

    // Send via Twilio if configured, otherwise local simulation logs it
    return send_sms_message($to_phone, $sms_text);
}

/**
 * Trigger Price Drop Alerts for all Shareholders of a given Company
 * Called when Admin updates Current Market Price (CMP) downwards or on simulated drop
 */
function trigger_price_drop_alerts($pdo, $company_id, $old_price, $new_price) {
    $old_price = (float)$old_price;
    $new_price = (float)$new_price;
    $drop_amount = $old_price - $new_price;

    if ($drop_amount <= 0 || $old_price <= 0) {
        return ['count' => 0, 'drop_percent' => 0];
    }

    $drop_percent = ($drop_amount / $old_price) * 100;

    // Fetch company info
    $stmt = $pdo->prepare("SELECT * FROM companies WHERE id = ?");
    $stmt->execute([$company_id]);
    $company = $stmt->fetch();
    if (!$company) return ['count' => 0, 'drop_percent' => 0];

    // Find all shareholders holding shares in this company
    $stmt = $pdo->prepare("
        SELECT sh.quantity, sh.folio_number,
               u.id AS user_id, u.name AS user_name, u.email, u.phone, 
               u.notify_email, u.notify_sms, u.drop_alert_threshold
        FROM share_holdings sh
        JOIN users u ON sh.user_id = u.id
        WHERE sh.company_id = ? AND sh.quantity > 0
    ");
    $stmt->execute([$company_id]);
    $holders = $stmt->fetchAll();

    $alert_count = 0;

    foreach ($holders as $h) {
        // Check if user threshold is satisfied
        $threshold = (float)($h['drop_alert_threshold'] ?? 0);
        if ($drop_percent < $threshold) {
            continue;
        }

        $shares_held = (int)$h['quantity'];
        $individual_impact = $shares_held * $drop_amount;
        $channel = 'both';
        if ($h['notify_email'] && !$h['notify_sms']) $channel = 'email';
        elseif (!$h['notify_email'] && $h['notify_sms']) $channel = 'sms';
        elseif (!$h['notify_email'] && !$h['notify_sms']) continue;

        $title = "PRICE ALERT: " . $company['symbol'] . " Dropped by -" . number_format($drop_percent, 1) . "%";
        
        $message_text = "Market price of " . $company['name'] . " (" . $company['symbol'] . ") dropped from $" . number_format($old_price, 2) . " to $" . number_format($new_price, 2) . " (-" . number_format($drop_percent, 2) . "%). ";
        $message_text .= "For your " . number_format($shares_held) . " shares held under Folio " . $h['folio_number'] . ", your holding valuation changed by -$" . number_format($individual_impact, 2) . ".";

        $sms_text = "[RTA ALERT] " . $company['symbol'] . " price dropped -" . number_format($drop_percent, 1) . "% ($" . number_format($old_price, 2) . " -> $" . number_format($new_price, 2) . "). Your " . number_format($shares_held) . " shares impact: -$" . number_format($individual_impact, 2) . ". View: http://localhost/shareholder_portal";

        $html_email = "
        <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; background: #0f172a; color: #f8fafc; padding: 24px; border-radius: 12px; border: 1px solid #334155;'>
            <div style='text-align: center; margin-bottom: 20px;'>
                <span style='background: rgba(244, 63, 94, 0.2); color: #fb7185; padding: 6px 16px; border-radius: 20px; font-weight: bold; font-size: 12px; text-transform: uppercase;'>
                    Market Price Drop Alert
                </span>
                <h2 style='color: #ffffff; margin-top: 12px; margin-bottom: 4px;'>{$company['name']} ({$company['symbol']})</h2>
                <p style='color: #94a3b8; font-size: 14px; margin: 0;'>Dear {$h['user_name']}, a price drop was recorded for your held shares.</p>
            </div>
            <div style='background: rgba(30, 41, 59, 0.7); padding: 18px; border-radius: 8px; margin-bottom: 20px;'>
                <table style='width: 100%; border-collapse: collapse; font-size: 14px;'>
                    <tr><td style='color: #94a3b8; padding: 6px 0;'>Previous Market Price:</td><td style='text-align: right; color: #f8fafc; font-weight: bold;'>$" . number_format($old_price, 2) . "</td></tr>
                    <tr><td style='color: #94a3b8; padding: 6px 0;'>Current Updated Price:</td><td style='text-align: right; color: #fb7185; font-weight: bold;'>$" . number_format($new_price, 2) . "</td></tr>
                    <tr><td style='color: #94a3b8; padding: 6px 0;'>Price Drop Percentage:</td><td style='text-align: right; color: #fb7185; font-weight: bold;'>-" . number_format($drop_percent, 2) . "%</td></tr>
                    <tr style='border-top: 1px solid #334155;'><td style='color: #94a3b8; padding: 8px 0;'>Your Shares Held:</td><td style='text-align: right; color: #ffffff; font-weight: bold;'>" . number_format($shares_held) . " Units</td></tr>
                    <tr><td style='color: #94a3b8; padding: 6px 0;'>Individual Valuation Impact:</td><td style='text-align: right; color: #fb7185; font-weight: bold; font-size: 16px;'>-$" . number_format($individual_impact, 2) . "</td></tr>
                </table>
            </div>
            <div style='text-align: center; margin-top: 24px;'>
                <a href='http://localhost/shareholder_portal/shareholder/index.php' style='background: #6366f1; color: #ffffff; padding: 12px 24px; text-decoration: none; border-radius: 8px; font-weight: bold; display: inline-block;'>
                    Open My Shareholder Portfolio
                </a>
            </div>
        </div>
        ";

        // Insert into notifications log
        $stmt_ins = $pdo->prepare("
            INSERT INTO notifications (user_id, company_id, type, channel, recipient_email, recipient_phone, title, message, old_price, new_price, drop_percent, individual_shares_held, individual_impact_value, status, is_read) 
            VALUES (?, ?, 'price_drop', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'delivered', 0)
        ");
        $stmt_ins->execute([
            $h['user_id'],
            $company_id,
            $channel,
            $h['email'],
            $h['phone'],
            $title,
            $message_text,
            $old_price,
            $new_price,
            $drop_percent,
            $shares_held,
            $individual_impact
        ]);

        // Trigger email & SMS dispatches
        if ($h['notify_email']) {
            dispatch_email($h['email'], $title, $html_email);
        }
        if ($h['notify_sms']) {
            dispatch_sms($h['phone'], $sms_text);
        }

        $alert_count++;
    }

    return ['count' => $alert_count, 'drop_percent' => $drop_percent];
}

/**
 * Get count of unread notifications for a user
 */
function get_unread_notifications_count($pdo, $user_id) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmt->execute([$user_id]);
    return (int)$stmt->fetchColumn();
}

/**
 * Fetch notifications for user
 */
function get_user_notifications($pdo, $user_id, $limit = 30) {
    $stmt = $pdo->prepare("
        SELECT n.*, c.name AS company_name, c.symbol AS company_symbol 
        FROM notifications n 
        LEFT JOIN companies c ON n.company_id = c.id 
        WHERE n.user_id = ? 
        ORDER BY n.created_at DESC 
        LIMIT ?
    ");
    $stmt->bindValue(1, $user_id, PDO::PARAM_INT);
    $stmt->bindValue(2, $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}
