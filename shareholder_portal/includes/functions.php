<?php
/**
 * Helper Functions & Business Logic Utilities
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Sanitize string input
 */
function sanitize($data) {
    return htmlspecialchars(trim($data ?? ''), ENT_QUOTES, 'UTF-8');
}

/**
 * Format currency with 2 decimal places
 */
function format_currency($amount, $currency = '$') {
    return $currency . number_format((float)$amount, 2);
}

/**
 * Format date nicely
 */
function format_date($datetime, $format = 'M d, Y') {
    if (!$datetime) return 'N/A';
    return date($format, strtotime($datetime));
}

/**
 * Format date and time
 */
function format_datetime($datetime) {
    if (!$datetime) return 'N/A';
    return date('M d, Y h:i A', strtotime($datetime));
}

/**
 * Set flash alert message in session
 */
function set_flash($type, $message) {
    $_SESSION['flash'] = [
        'type' => $type, // 'success', 'danger', 'warning', 'info'
        'message' => $message
    ];
}

/**
 * Render flash alert message if available
 */
function display_flash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        $icon = 'info-circle';
        if ($flash['type'] === 'success') $icon = 'check-circle';
        if ($flash['type'] === 'danger') $icon = 'exclamation-circle';
        if ($flash['type'] === 'warning') $icon = 'triangle-exclamation';

        echo '<div class="alert alert-' . htmlspecialchars($flash['type']) . ' alert-dismissible fade show bento-card border-0 shadow-sm mb-4" role="alert">
                <div class="d-flex align-items-center">
                    <i class="fa-solid fa-' . $icon . ' me-2 fs-5"></i>
                    <div>' . htmlspecialchars($flash['message']) . '</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
              </div>';
    }
}

/**
 * Calculate comprehensive shareholder portfolio statistics
 */
function get_shareholder_portfolio_stats($pdo, $user_id) {
    $stmt = $pdo->prepare("
        SELECT 
            sh.*,
            c.name AS company_name,
            c.symbol,
            c.isin,
            c.cin,
            c.market_price,
            c.face_value,
            c.sector,
            c.contact_email,
            (sh.quantity * c.market_price) AS current_value,
            (sh.quantity * sh.avg_buy_price) AS invested_value,
            ((sh.quantity * c.market_price) - (sh.quantity * sh.avg_buy_price)) AS profit_loss,
            CASE 
                WHEN (sh.quantity * sh.avg_buy_price) > 0 THEN 
                    (((sh.quantity * c.market_price) - (sh.quantity * sh.avg_buy_price)) / (sh.quantity * sh.avg_buy_price)) * 100 
                ELSE 0 
            END AS profit_loss_pct
        FROM share_holdings sh
        JOIN companies c ON sh.company_id = c.id
        WHERE sh.user_id = ?
        ORDER BY current_value DESC
    ");
    $stmt->execute([$user_id]);
    $holdings = $stmt->fetchAll();

    $total_invested = 0;
    $total_current = 0;
    $total_shares = 0;
    $company_count = count($holdings);

    foreach ($holdings as $h) {
        $total_invested += (float)$h['invested_value'];
        $total_current += (float)$h['current_value'];
        $total_shares += (int)$h['quantity'];
    }

    $total_pl = $total_current - $total_invested;
    $total_pl_pct = $total_invested > 0 ? ($total_pl / $total_invested) * 100 : 0;

    return [
        'holdings' => $holdings,
        'total_invested' => $total_invested,
        'total_current' => $total_current,
        'total_pl' => $total_pl,
        'total_pl_pct' => $total_pl_pct,
        'total_shares' => $total_shares,
        'company_count' => $company_count
    ];
}

/**
 * Return status badge HTML
 */
function render_status_badge($status) {
    $status = strtolower($status ?? '');
    switch ($status) {
        case 'verified':
        case 'resolved':
        case 'active':
        case 'for':
        case 'replied':
            return '<span class="badge bento-badge-success"><i class="fa-solid fa-circle-check me-1"></i>' . ucfirst($status) . '</span>';
        case 'pending':
        case 'in_progress':
        case 'ordinary':
            return '<span class="badge bento-badge-warning"><i class="fa-solid fa-clock me-1"></i>' . ucwords(str_replace('_', ' ', $status)) . '</span>';
        case 'rejected':
        case 'closed':
        case 'against':
            return '<span class="badge bento-badge-danger"><i class="fa-solid fa-circle-xmark me-1"></i>' . ucfirst($status) . '</span>';
        case 'special':
        case 'abstain':
        case 'open':
        case 'unread':
            return '<span class="badge bento-badge-info"><i class="fa-solid fa-circle-info me-1"></i>' . ucfirst($status) . '</span>';
        default:
            return '<span class="badge bg-secondary">' . htmlspecialchars(ucfirst($status)) . '</span>';
    }
}
