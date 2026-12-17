<?php
/**
 * Registrar Compliance & Certified Audit Reports
 */

$page_title = 'Compliance & Registry Reports';
$active_nav = 'admin_reports';

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_admin();

// Export CSV handler
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $report_type = sanitize($_GET['type'] ?? 'holdings');
    
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=shareholder_portal_' . $report_type . '_' . date('Ymd_His') . '.csv');
    
    $output = fopen('php://output', 'w');

    if ($report_type === 'holdings') {
        fputcsv($output, ['Shareholder Name', 'Master Folio', 'PAN Number', 'Company', 'Symbol', 'Certificate No', 'Quantity', 'Avg Price', 'Allotment Date']);
        $stmt = $pdo->query("
            SELECT u.name, u.folio_number, u.pan_number, c.name AS company_name, c.symbol, sh.certificate_no, sh.quantity, sh.avg_buy_price, sh.allotment_date
            FROM share_holdings sh
            JOIN users u ON sh.user_id = u.id
            JOIN companies c ON sh.company_id = c.id
            ORDER BY c.symbol ASC, u.name ASC
        ");
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            fputcsv($output, $row);
        }
    } elseif ($report_type === 'voting') {
        fputcsv($output, ['Resolution Title', 'Company', 'Resolution Type', 'Voter Name', 'Folio Number', 'Vote Choice', 'Weighted Shares', 'Voted Timestamp']);
        $stmt = $pdo->query("
            SELECT r.title, c.symbol, r.resolution_type, u.name AS voter_name, u.folio_number, v.vote_choice, v.shares_counted, v.voted_at
            FROM votes v
            JOIN resolutions r ON v.resolution_id = r.id
            JOIN companies c ON r.company_id = c.id
            JOIN users u ON v.user_id = u.id
            ORDER BY r.id DESC, v.voted_at ASC
        ");
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            fputcsv($output, $row);
        }
    }
    fclose($output);
    exit;
}

// Fetch Report Aggregates
$stmt = $pdo->query("
    SELECT 
        c.name AS company_name,
        c.symbol,
        c.market_price,
        c.total_shares AS issued_shares,
        COUNT(DISTINCT sh.user_id) AS total_holders,
        COALESCE(SUM(sh.quantity), 0) AS total_held_shares,
        COALESCE(SUM(sh.quantity * c.market_price), 0) AS total_market_value
    FROM companies c
    LEFT JOIN share_holdings sh ON c.id = sh.company_id
    GROUP BY c.id
    ORDER BY total_market_value DESC
");
$company_summaries = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-4 gap-3">
    <div>
        <h2 class="fw-extrabold text-light mb-1">Compliance & Registry Reports</h2>
        <p class="text-secondary small mb-0">Certified depository registers, shareholder statistics, and scrutineer records</p>
    </div>
    <div class="d-flex gap-2">
        <a href="reports.php?export=csv&type=holdings" class="btn btn-bento-secondary btn-sm"><i class="fa-solid fa-file-csv me-1 text-success"></i> Export Holdings CSV</a>
        <a href="reports.php?export=csv&type=voting" class="btn btn-bento-secondary btn-sm"><i class="fa-solid fa-file-csv me-1 text-info"></i> Export Voting Log CSV</a>
        <button onclick="window.print()" class="btn btn-bento-primary btn-sm"><i class="fa-solid fa-print me-1"></i> Print Report</button>
    </div>
</div>

<!-- Company Summary Bento Card -->
<div class="bento-card mb-4">
    <h5 class="fw-bold text-light mb-3"><i class="fa-solid fa-chart-simple text-indigo me-2"></i>Corporate Capitalization & Register Summary</h5>

    <div class="table-responsive">
        <table class="table-bento">
            <thead>
                <tr>
                    <th>Company / Symbol</th>
                    <th class="text-end">Current CMP</th>
                    <th class="text-end">Total Issued Shares</th>
                    <th class="text-center">Registered Holders</th>
                    <th class="text-end">Allotted Units</th>
                    <th class="text-end">Market Capitalization</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($company_summaries as $cs): ?>
                    <tr>
                        <td>
                            <div class="fw-bold text-light"><?php echo htmlspecialchars($cs['company_name']); ?></div>
                            <span class="badge bento-badge-indigo"><?php echo htmlspecialchars($cs['symbol']); ?></span>
                        </td>
                        <td class="text-end text-light"><?php echo format_currency($cs['market_price']); ?></td>
                        <td class="text-end text-secondary"><?php echo number_format($cs['issued_shares']); ?></td>
                        <td class="text-center"><span class="badge bento-badge-info"><?php echo $cs['total_holders']; ?> Holders</span></td>
                        <td class="text-end fw-bold text-light"><?php echo number_format($cs['total_held_shares']); ?></td>
                        <td class="text-end fw-bold text-info"><?php echo format_currency($cs['total_market_value']); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
