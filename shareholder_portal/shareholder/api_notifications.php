<?php
/**
 * Real-time Phone Notifications & Price Drop Alert API Endpoint
 * Handles live polling, status updates, and 1-click share drop simulation.
 */

header('Content-Type: application/json; charset=utf-8');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/notifications.php';

if (!is_logged_in() || !is_shareholder()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$user_id = (int)$_SESSION['user_id'];
$action = $_GET['action'] ?? $_POST['action'] ?? 'poll';

// -------------------------------------------------------------
// Action 1: Poll for Live Notifications & Price Drops
// -------------------------------------------------------------
if ($action === 'poll') {
    $last_id = (int)($_GET['last_id'] ?? 0);

    // Fetch unread or newer notifications
    $stmt = $pdo->prepare("
        SELECT n.*, c.name AS company_name, c.symbol AS company_symbol 
        FROM notifications n 
        LEFT JOIN companies c ON n.company_id = c.id 
        WHERE n.user_id = ? AND (n.id > ? OR n.is_read = 0)
        ORDER BY n.created_at DESC 
        LIMIT 15
    ");
    $stmt->execute([$user_id, $last_id]);
    $items = $stmt->fetchAll();

    $unread_count = get_unread_notifications_count($pdo, $user_id);
    
    // Check if there is any price drop among the recent items
    $has_price_drop = false;
    $latest_drop = null;

    foreach ($items as $item) {
        if ($item['type'] === 'price_drop' && (int)$item['id'] > $last_id) {
            $has_price_drop = true;
            if (!$latest_drop) {
                $latest_drop = $item;
            }
        }
    }

    echo json_encode([
        'success' => true,
        'notifications' => $items,
        'unread_count' => $unread_count,
        'has_price_drop' => $has_price_drop,
        'latest_drop' => $latest_drop,
        'server_time' => date('h:i A'),
    ]);
    exit;
}

// -------------------------------------------------------------
// Action 2: Mark Notification as Read
// -------------------------------------------------------------
if ($action === 'mark_read') {
    $notif_id = (int)($_POST['id'] ?? 0);
    if ($notif_id > 0) {
        $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
        $stmt->execute([$notif_id, $user_id]);
    } else {
        $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
        $stmt->execute([$user_id]);
    }

    $unread_count = get_unread_notifications_count($pdo, $user_id);
    echo json_encode([
        'success' => true,
        'unread_count' => $unread_count,
    ]);
    exit;
}

// -------------------------------------------------------------
// Action 3: Simulate Share Price Drop (Instant Demo Trigger)
// -------------------------------------------------------------
if ($action === 'simulate_drop') {
    // Find a company held by user, or any active company
    $stmt = $pdo->prepare("
        SELECT c.id, c.name, c.symbol, c.market_price, sh.quantity 
        FROM share_holdings sh
        JOIN companies c ON sh.company_id = c.id
        WHERE sh.user_id = ? AND sh.quantity > 0
        ORDER BY (sh.quantity * c.market_price) DESC
        LIMIT 1
    ");
    $stmt->execute([$user_id]);
    $holding = $stmt->fetch();

    if (!$holding) {
        // Fallback to any company
        $stmt = $pdo->query("SELECT id, name, symbol, market_price, 100 AS quantity FROM companies LIMIT 1");
        $holding = $stmt->fetch();
    }

    if (!$holding) {
        echo json_encode(['success' => false, 'error' => 'No companies found to drop price.']);
        exit;
    }

    $company_id = (int)$holding['id'];
    $old_price = (float)$holding['market_price'];
    
    // Drop price by 4% to 8%
    $drop_percent = mt_rand(40, 85) / 10.0; // e.g. 5.5%
    $new_price = round($old_price * (1 - ($drop_percent / 100)), 2);
    if ($new_price <= 0) $new_price = 10.00;

    // Update company price in DB
    $stmt = $pdo->prepare("UPDATE companies SET market_price = ? WHERE id = ?");
    $stmt->execute([$new_price, $company_id]);

    // Trigger price drop alert service
    $alert_res = trigger_price_drop_alerts($pdo, $company_id, $old_price, $new_price);

    // Fetch the newly generated notification for this user
    $stmt = $pdo->prepare("
        SELECT n.*, c.name AS company_name, c.symbol AS company_symbol 
        FROM notifications n
        JOIN companies c ON n.company_id = c.id
        WHERE n.user_id = ? AND n.type = 'price_drop'
        ORDER BY n.id DESC
        LIMIT 1
    ");
    $stmt->execute([$user_id]);
    $new_notif = $stmt->fetch();

    echo json_encode([
        'success' => true,
        'message' => "Simulated {$drop_percent}% price drop on {$holding['symbol']}.",
        'notification' => $new_notif,
        'old_price' => $old_price,
        'new_price' => $new_price,
        'drop_percent' => $drop_percent,
        'unread_count' => get_unread_notifications_count($pdo, $user_id),
    ]);
    exit;
}

echo json_encode(['success' => false, 'error' => 'Invalid action']);
