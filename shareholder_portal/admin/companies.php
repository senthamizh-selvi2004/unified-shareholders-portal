<?php
/**
 * Company Registry & Corporate Portfolio Management
 */

$page_title = 'Manage Listed Companies';
$active_nav = 'admin_companies';

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/notifications.php';
require_admin();

// Handle Add Company
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_company'])) {
    $name = sanitize($_POST['name'] ?? '');
    $symbol = strtoupper(sanitize($_POST['symbol'] ?? ''));
    $cin = strtoupper(sanitize($_POST['cin'] ?? ''));
    $isin = strtoupper(sanitize($_POST['isin'] ?? ''));
    $face_value = (float)($_POST['face_value'] ?? 10.00);
    $market_price = (float)($_POST['market_price'] ?? 100.00);
    $total_shares = (int)($_POST['total_shares'] ?? 1000000);
    $contact_email = sanitize($_POST['contact_email'] ?? '');
    $sector = sanitize($_POST['sector'] ?? 'Technology');
    $description = sanitize($_POST['description'] ?? '');

    if (empty($name) || empty($symbol) || empty($cin) || empty($isin)) {
        set_flash('danger', 'Please fill in all required company identification fields.');
    } else {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO companies (name, symbol, cin, isin, face_value, market_price, total_shares, contact_email, sector, description) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$name, $symbol, $cin, $isin, $face_value, $market_price, $total_shares, $contact_email, $sector, $description]);

            set_flash('success', "Company <strong>{$name} ({$symbol})</strong> registered into the portal successfully.");
            header("Location: companies.php");
            exit;
        } catch (PDOException $e) {
            set_flash('danger', 'Error adding company: ' . $e->getMessage());
        }
    }
}

// Handle Update Stock Price
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_price'])) {
    $company_id = (int)($_POST['company_id'] ?? 0);
    $new_price = (float)($_POST['new_price'] ?? 0);

    if ($company_id > 0 && $new_price > 0) {
        // Fetch current price before update
        $stmt = $pdo->prepare("SELECT name, symbol, market_price FROM companies WHERE id = ?");
        $stmt->execute([$company_id]);
        $company = $stmt->fetch();

        if ($company) {
            $old_price = (float)$company['market_price'];

            $stmt = $pdo->prepare("UPDATE companies SET market_price = ? WHERE id = ?");
            $stmt->execute([$new_price, $company_id]);

            if ($new_price < $old_price) {
                // Price dropped! Trigger individual shareholder alerts (Email & SMS)
                $alert_result = trigger_price_drop_alerts($pdo, $company_id, $old_price, $new_price);
                $drop_pct = number_format($alert_result['drop_percent'], 2);
                $count = $alert_result['count'];

                set_flash('warning', "Market price for <strong>{$company['symbol']}</strong> lowered from $" . number_format($old_price, 2) . " to $" . number_format($new_price, 2) . " (-{$drop_pct}%). <br><i class='fa-solid fa-bell me-1'></i> <strong>{$count}</strong> individual shareholders notified via <strong>Email & Phone SMS</strong>.");
            } else {
                set_flash('success', "Market price for <strong>{$company['symbol']}</strong> updated to $" . number_format($new_price, 2) . ".");
            }
        }

        header("Location: companies.php");
        exit;
    }
}

// Fetch all companies with stats (total shareholders holding shares in that company, total allocated shares)
$stmt = $pdo->query("
    SELECT c.*,
           COALESCE(COUNT(DISTINCT sh.user_id), 0) AS total_shareholders_count,
           COALESCE(SUM(sh.quantity), 0) AS total_allocated_shares
    FROM companies c
    LEFT JOIN share_holdings sh ON c.id = sh.company_id
    GROUP BY c.id
    ORDER BY c.name ASC
");
$companies = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-4 gap-3">
    <div>
        <h2 class="fw-extrabold text-light mb-1">Company Registry</h2>
        <p class="text-secondary small mb-0">Manage listed companies and corporate master records</p>
    </div>
    <div>
        <button type="button" class="btn btn-bento-primary" data-bs-toggle="modal" data-bs-target="#addCompanyModal">
            <i class="fa-solid fa-plus-circle me-1"></i> Register New Company
        </button>
    </div>
</div>

<!-- Companies Bento Grid -->
<div class="row g-4 mb-4">
    <?php foreach ($companies as $c): 
        $allotment_pct = $c['total_shares'] > 0 ? ($c['total_allocated_shares'] / $c['total_shares']) * 100 : 0;
    ?>
        <div class="col-12 col-md-6 col-xl-6">
            <div class="bento-card h-100 d-flex flex-column justify-content-between">
                <div>
                    <!-- Card Header -->
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div class="d-flex align-items-center gap-2">
                            <div class="bento-icon-box bento-icon-indigo mb-0" style="width: 46px; height: 46px;">
                                <?php echo htmlspecialchars(substr($c['symbol'], 0, 3)); ?>
                            </div>
                            <div>
                                <h5 class="fw-bold text-light mb-0"><?php echo htmlspecialchars($c['name']); ?></h5>
                                <div class="small text-secondary"><?php echo htmlspecialchars($c['symbol']); ?> &bull; <span class="badge bento-badge-indigo"><?php echo htmlspecialchars($c['sector']); ?></span></div>
                            </div>
                        </div>
                        <span class="badge bento-badge-success fs-6"><?php echo format_currency($c['market_price']); ?></span>
                    </div>

                    <div class="p-3 bg-dark bg-opacity-50 rounded-3 mb-3 border border-secondary border-opacity-25 small">
                        <div class="row g-2">
                            <div class="col-6"><span class="text-secondary">CIN:</span> <span class="text-light fw-mono"><?php echo htmlspecialchars($c['cin']); ?></span></div>
                            <div class="col-6"><span class="text-secondary">ISIN:</span> <span class="text-light fw-mono"><?php echo htmlspecialchars($c['isin']); ?></span></div>
                            <div class="col-6"><span class="text-secondary">Face Value:</span> <span class="text-light"><?php echo format_currency($c['face_value']); ?></span></div>
                            <div class="col-6"><span class="text-secondary">Contact:</span> <span class="text-info"><?php echo htmlspecialchars($c['contact_email']); ?></span></div>
                        </div>
                    </div>

                    <!-- Allotment Stats -->
                    <div class="mb-3">
                        <div class="d-flex justify-content-between small text-secondary mb-1">
                            <span>Allocated to Registered Shareholders:</span>
                            <span class="text-light fw-bold"><?php echo number_format($c['total_allocated_shares']); ?> / <?php echo number_format($c['total_shares']); ?></span>
                        </div>
                        <div class="progress" style="height: 6px; background: rgba(255,255,255,0.1);">
                            <div class="progress-bar bg-info" style="width: <?php echo $allotment_pct; ?>%"></div>
                        </div>
                    </div>
                </div>

                <!-- Footer Quick Actions -->
                <div class="d-flex justify-content-between align-items-center pt-3 border-top border-secondary border-opacity-25">
                    <span class="text-secondary small"><i class="fa-solid fa-users me-1 text-emerald"></i><strong><?php echo $c['total_shareholders_count']; ?></strong> Registered Holders</span>
                    
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-sm btn-bento-secondary" onclick="openPriceModal(<?php echo $c['id']; ?>, '<?php echo htmlspecialchars($c['symbol']); ?>', <?php echo $c['market_price']; ?>)">
                            <i class="fa-solid fa-pen-to-square me-1"></i> Update CMP
                        </button>
                        <a href="holdings.php?company_id=<?php echo $c['id']; ?>" class="btn btn-sm btn-bento-primary">
                            <i class="fa-solid fa-layer-group me-1"></i> View Ledger
                        </a>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<!-- Modal: Add Company -->
<div class="modal fade" id="addCompanyModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content bento-modal">
            <form method="POST" action="companies.php">
                <input type="hidden" name="add_company" value="1">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold text-light"><i class="fa-solid fa-building-circle-check text-indigo me-2"></i>Register New Listed Company</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label text-secondary small fw-bold">Company Full Name *</label>
                            <input type="text" name="name" class="form-control form-bento-control" placeholder="e.g. Apex Technologies Limited" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-secondary small fw-bold">Stock Ticker Symbol *</label>
                            <input type="text" name="symbol" class="form-control form-bento-control" placeholder="e.g. APEX" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-secondary small fw-bold">Corporate Identity No. (CIN) *</label>
                            <input type="text" name="cin" class="form-control form-bento-control" placeholder="e.g. L72200MH2010PLC123456" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-secondary small fw-bold">ISIN Number *</label>
                            <input type="text" name="isin" class="form-control form-bento-control" placeholder="e.g. INE123A01019" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-secondary small fw-bold">Face Value ($)</label>
                            <input type="number" step="0.01" name="face_value" class="form-control form-bento-control" value="10.00" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-secondary small fw-bold">Current Market Price ($)</label>
                            <input type="number" step="0.01" name="market_price" class="form-control form-bento-control" value="100.00" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-secondary small fw-bold">Total Issued Shares</label>
                            <input type="number" name="total_shares" class="form-control form-bento-control" value="1000000" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-secondary small fw-bold">Investor Relations Email *</label>
                            <input type="email" name="contact_email" class="form-control form-bento-control" placeholder="investors@company.com" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-secondary small fw-bold">Industry Sector</label>
                            <input type="text" name="sector" class="form-control form-bento-control" placeholder="e.g. Technology, Energy">
                        </div>
                        <div class="col-12">
                            <label class="form-label text-secondary small fw-bold">Company Profile / Description</label>
                            <textarea name="description" class="form-control form-bento-control" rows="3" placeholder="Brief description of the corporate entity"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-bento-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-bento-primary"><i class="fa-solid fa-check me-1"></i> Register Company</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Update Market Price -->
<div class="modal fade" id="priceModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content bento-modal">
            <form method="POST" action="companies.php">
                <input type="hidden" name="update_price" value="1">
                <input type="hidden" name="company_id" id="priceCompanyId">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold text-light"><i class="fa-solid fa-chart-line text-success me-2"></i>Update Market Price (<span id="priceSymbol"></span>)</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <label class="form-label text-secondary small fw-bold">New Current Market Price ($)</label>
                    <input type="number" step="0.01" name="new_price" id="priceInput" class="form-control form-bento-control" required>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-bento-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-bento-success"><i class="fa-solid fa-floppy-disk me-1"></i> Update CMP</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openPriceModal(id, symbol, price) {
    document.getElementById('priceCompanyId').value = id;
    document.getElementById('priceSymbol').innerText = symbol;
    document.getElementById('priceInput').value = price;
    new bootstrap.Modal(document.getElementById('priceModal')).show();
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
