<?php
/**
 * Master Share Register & Multi-Company Allotments
 */

$page_title = 'Share Allotments & Holdings Ledger';
$active_nav = 'admin_holdings';

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_admin();

// Handle Issue / Allot New Shares
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['allot_shares'])) {
    $user_id = (int)($_POST['user_id'] ?? 0);
    $company_id = (int)($_POST['company_id'] ?? 0);
    $quantity = (int)($_POST['quantity'] ?? 0);
    $avg_buy_price = (float)($_POST['avg_buy_price'] ?? 0);
    $allotment_date = sanitize($_POST['allotment_date'] ?? date('Y-m-d'));

    if ($user_id <= 0 || $company_id <= 0 || $quantity <= 0) {
        set_flash('danger', 'Please choose a shareholder, company, and specify valid share quantity.');
    } else {
        // Fetch shareholder folio and company symbol
        $stmt = $pdo->prepare("SELECT folio_number FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $sh = $stmt->fetch();

        $stmt = $pdo->prepare("SELECT symbol FROM companies WHERE id = ?");
        $stmt->execute([$company_id]);
        $comp = $stmt->fetch();

        $folio_number = $sh['folio_number'] ?? ('FOL-' . rand(10000, 99999));
        $certificate_no = 'CERT-' . ($comp['symbol'] ?? 'SEC') . '-' . sprintf('%05d', rand(1, 99999));

        // Check if user already holds shares in this company - update or insert
        $stmt = $pdo->prepare("SELECT id, quantity, avg_buy_price FROM share_holdings WHERE user_id = ? AND company_id = ?");
        $stmt->execute([$user_id, $company_id]);
        $existing = $stmt->fetch();

        if ($existing) {
            // Update quantity & recalculate weighted average buy price
            $total_qty = $existing['quantity'] + $quantity;
            $new_avg = (($existing['quantity'] * $existing['avg_buy_price']) + ($quantity * $avg_buy_price)) / $total_qty;

            $stmt = $pdo->prepare("UPDATE share_holdings SET quantity = ?, avg_buy_price = ?, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$total_qty, $new_avg, $existing['id']]);
            set_flash('success', "Added {$quantity} shares to existing holding. Total is now {$total_qty} shares.");
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO share_holdings (user_id, company_id, folio_number, quantity, avg_buy_price, certificate_no, allotment_date) 
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$user_id, $company_id, $folio_number, $quantity, $avg_buy_price, $certificate_no, $allotment_date]);
            set_flash('success', "Allotted {$quantity} shares with Certificate <strong>{$certificate_no}</strong>.");
        }

        header("Location: holdings.php");
        exit;
    }
}

// Handle Delete / Revoke Allotment
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $holding_id = (int)$_GET['id'];
    $stmt = $pdo->prepare("DELETE FROM share_holdings WHERE id = ?");
    $stmt->execute([$holding_id]);

    set_flash('info', 'Shareholding record removed from ledger.');
    header("Location: holdings.php");
    exit;
}

// Dropdown data
$all_shareholders = $pdo->query("SELECT id, name, email, folio_number FROM users WHERE role = 'shareholder' ORDER BY name ASC")->fetchAll();
$all_companies = $pdo->query("SELECT id, name, symbol, market_price FROM companies ORDER BY name ASC")->fetchAll();

// Filter parameters
$filter_company = (int)($_GET['company_id'] ?? 0);
$filter_user = (int)($_GET['user_id'] ?? 0);

$sql = "
    SELECT sh.*, 
           u.name AS shareholder_name, u.email AS shareholder_email, u.pan_number,
           c.name AS company_name, c.symbol, c.market_price,
           (sh.quantity * c.market_price) AS current_valuation
    FROM share_holdings sh
    JOIN users u ON sh.user_id = u.id
    JOIN companies c ON sh.company_id = c.id
    WHERE 1=1
";
$params = [];

if ($filter_company > 0) {
    $sql .= " AND sh.company_id = ?";
    $params[] = $filter_company;
}
if ($filter_user > 0) {
    $sql .= " AND sh.user_id = ?";
    $params[] = $filter_user;
}

$sql .= " ORDER BY sh.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$holdings = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-4 gap-3">
    <div>
        <h2 class="fw-extrabold text-light mb-1">Master Share Allotments</h2>
        <p class="text-secondary small mb-0">Cross-corporate share allocations and certified holdings ledger</p>
    </div>
    <div>
        <button type="button" class="btn btn-bento-primary" data-bs-toggle="modal" data-bs-target="#allotModal">
            <i class="fa-solid fa-plus-circle me-1"></i> Allot / Issue Shares
        </button>
    </div>
</div>

<!-- Ledger Bento Card -->
<div class="bento-card bento-card-dashboard">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <h5 class="fw-bold text-light mb-0"><i class="fa-solid fa-book-bookmark text-emerald me-2"></i>Holdings Register (<?php echo count($holdings); ?> Entries)</h5>
        
        <div class="d-flex gap-2">
            <div class="input-group input-group-sm" style="max-width: 250px;">
                <span class="input-group-text bg-dark border-secondary text-secondary"><i class="fa-solid fa-search"></i></span>
                <input type="text" class="form-control form-bento-control table-search-input" data-target-table="holdingsLedgerTable" placeholder="Search ledger...">
            </div>
            <?php if ($filter_company > 0 || $filter_user > 0): ?>
                <a href="holdings.php" class="btn btn-sm btn-bento-secondary"><i class="fa-solid fa-xmark me-1"></i> Clear Filter</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table-bento" id="holdingsLedgerTable">
            <thead>
                <tr>
                    <th>Shareholder</th>
                    <th>Company</th>
                    <th>Certificate No.</th>
                    <th class="text-end">Quantity</th>
                    <th class="text-end">Avg Buy Price</th>
                    <th class="text-end">Current Valuation</th>
                    <th>Allotment Date</th>
                    <th class="text-center">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($holdings)): ?>
                    <?php foreach ($holdings as $h): ?>
                        <tr>
                            <td>
                                <div class="fw-bold text-light"><?php echo htmlspecialchars($h['shareholder_name']); ?></div>
                                <div class="small text-secondary"><?php echo htmlspecialchars($h['folio_number']); ?></div>
                            </td>
                            <td>
                                <div class="badge bento-badge-indigo"><?php echo htmlspecialchars($h['symbol']); ?></div>
                                <div class="small text-muted"><?php echo htmlspecialchars($h['company_name']); ?></div>
                            </td>
                            <td><span class="badge bento-badge-warning fw-mono"><?php echo htmlspecialchars($h['certificate_no']); ?></span></td>
                            <td class="text-end fw-bold text-light"><?php echo number_format($h['quantity']); ?></td>
                            <td class="text-end text-secondary"><?php echo format_currency($h['avg_buy_price']); ?></td>
                            <td class="text-end fw-bold text-info"><?php echo format_currency($h['current_valuation']); ?></td>
                            <td class="small text-secondary"><?php echo format_date($h['allotment_date']); ?></td>
                            <td class="text-center">
                                <a href="holdings.php?action=delete&id=<?php echo $h['id']; ?>" class="btn btn-sm btn-outline-danger py-1 px-2" onclick="return confirm('Are you sure you want to remove this share allocation?');" title="Remove Entry">
                                    <i class="fa-solid fa-trash"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8" class="text-center py-4 text-secondary">No share allocations found matching filters.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal: Allot Shares -->
<div class="modal fade" id="allotModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content bento-modal">
            <form method="POST" action="holdings.php">
                <input type="hidden" name="allot_shares" value="1">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold text-light"><i class="fa-solid fa-stamp text-emerald me-2"></i>Issue / Allot Shares</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label text-secondary small fw-bold">Select Shareholder *</label>
                            <select name="user_id" class="form-select form-bento-select" required>
                                <option value="">-- Choose Shareholder --</option>
                                <?php foreach ($all_shareholders as $s): ?>
                                    <option value="<?php echo $s['id']; ?>"><?php echo htmlspecialchars($s['name']); ?> (<?php echo htmlspecialchars($s['folio_number'] ?? $s['email']); ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-secondary small fw-bold">Select Issuing Company *</label>
                            <select name="company_id" id="allotCompanySelect" class="form-select form-bento-select" required>
                                <option value="">-- Choose Company --</option>
                                <?php foreach ($all_companies as $c): ?>
                                    <option value="<?php echo $c['id']; ?>" data-price="<?php echo $c['market_price']; ?>"><?php echo htmlspecialchars($c['name']); ?> (<?php echo htmlspecialchars($c['symbol']); ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-secondary small fw-bold">Quantity (Shares) *</label>
                            <input type="number" name="quantity" class="form-control form-bento-control" placeholder="e.g. 500" min="1" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-secondary small fw-bold">Purchase / Issue Price ($) *</label>
                            <input type="number" step="0.01" name="avg_buy_price" id="allotPriceInput" class="form-control form-bento-control" placeholder="100.00" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-secondary small fw-bold">Allotment Date *</label>
                            <input type="date" name="allotment_date" class="form-control form-bento-control" value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-bento-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-bento-success"><i class="fa-solid fa-check me-1"></i> Confirm Share Allotment</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.getElementById('allotCompanySelect')?.addEventListener('change', function() {
    const selectedOption = this.options[this.selectedIndex];
    const price = selectedOption.getAttribute('data-price');
    if (price) {
        document.getElementById('allotPriceInput').value = price;
    }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
