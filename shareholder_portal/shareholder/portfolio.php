<?php
/**
 * Detailed Multi-Company Share Holdings & Digital Certificates
 */

$page_title = 'My Multi-Company Shares & Certificates';
$active_nav = 'sh_portfolio';

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_shareholder();

$user_id = $_SESSION['user_id'];
$portfolio = get_shareholder_portfolio_stats($pdo, $user_id);
$user = get_logged_user($pdo);

// Check if a specific certificate is requested for modal view
$view_cert_id = isset($_GET['view_cert']) ? (int)$_GET['view_cert'] : 0;
$selected_holding = null;

if ($view_cert_id > 0) {
    foreach ($portfolio['holdings'] as $h) {
        if ((int)$h['id'] === $view_cert_id) {
            $selected_holding = $h;
            break;
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-4 gap-3">
    <div>
        <h2 class="fw-extrabold text-light mb-1">Multi-Company Share Portfolio</h2>
        <p class="text-secondary small mb-0">Consolidated share register certificates across all issuing corporations</p>
    </div>
    <div>
        <a href="voting.php" class="btn btn-bento-primary btn-sm"><i class="fa-solid fa-vote-yea me-1"></i> Go to E-Voting</a>
    </div>
</div>

<!-- Bento Grid: Share Holdings Cards -->
<div class="row g-4 mb-4">
    <?php if (!empty($portfolio['holdings'])): ?>
        <?php foreach ($portfolio['holdings'] as $h): ?>
            <div class="col-12 col-md-6 col-xl-4">
                <div class="bento-card h-100 d-flex flex-column justify-content-between">
                    <div>
                        <!-- Header -->
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div class="d-flex align-items-center gap-2">
                                <div class="bento-icon-box bento-icon-indigo mb-0" style="width: 44px; height: 44px;">
                                    <?php echo htmlspecialchars(substr($h['symbol'], 0, 3)); ?>
                                </div>
                                <div>
                                    <h5 class="fw-bold text-light mb-0"><?php echo htmlspecialchars($h['symbol']); ?></h5>
                                    <span class="badge bento-badge-indigo small"><?php echo htmlspecialchars($h['sector']); ?></span>
                                </div>
                            </div>
                            <span class="badge bento-badge-success">Registered</span>
                        </div>

                        <div class="fw-bold text-light fs-6 mb-2"><?php echo htmlspecialchars($h['company_name']); ?></div>
                        <div class="text-secondary small mb-3">
                            CIN: <?php echo htmlspecialchars($h['cin']); ?><br>
                            ISIN: <?php echo htmlspecialchars($h['isin']); ?>
                        </div>

                        <!-- Metrics Bento Tile Inside -->
                        <div class="p-3 rounded-3 mb-3" style="background: rgba(15, 23, 42, 0.7); border: 1px solid rgba(255,255,255,0.06);">
                            <div class="row g-2 text-center">
                                <div class="col-6 text-start">
                                    <div class="text-secondary small">Holding Units</div>
                                    <div class="fw-bold text-light fs-5"><?php echo number_format($h['quantity']); ?> <span class="fs-6 text-secondary fw-normal">Shares</span></div>
                                </div>
                                <div class="col-6 text-end">
                                    <div class="text-secondary small">Market Value</div>
                                    <div class="fw-bold text-info fs-5"><?php echo format_currency($h['current_value']); ?></div>
                                </div>
                                <div class="col-6 text-start border-top border-secondary border-opacity-25 pt-2">
                                    <div class="text-secondary small">Avg Buy Price</div>
                                    <div class="text-light small fw-semibold"><?php echo format_currency($h['avg_buy_price']); ?></div>
                                </div>
                                <div class="col-6 text-end border-top border-secondary border-opacity-25 pt-2">
                                    <div class="text-secondary small">Live CMP</div>
                                    <div class="text-light small fw-semibold"><?php echo format_currency($h['market_price']); ?></div>
                                </div>
                            </div>
                        </div>

                        <!-- Certificate Info -->
                        <div class="d-flex justify-content-between align-items-center small text-secondary mb-3">
                            <div><i class="fa-solid fa-file-contract text-warning me-1"></i> Cert #: <strong><?php echo htmlspecialchars($h['certificate_no']); ?></strong></div>
                            <div>Allotted: <?php echo format_date($h['allotment_date']); ?></div>
                        </div>
                    </div>

                    <!-- Card Actions -->
                    <div class="d-flex gap-2 pt-2 border-top border-secondary border-opacity-25">
                        <button type="button" class="btn btn-sm btn-bento-secondary flex-grow-1" onclick="openCertModal(<?php echo htmlspecialchars(json_encode($h)); ?>, <?php echo htmlspecialchars(json_encode($user)); ?>)">
                            <i class="fa-solid fa-certificate text-warning me-1"></i> View Certificate
                        </button>
                        <a href="contact.php?company_id=<?php echo $h['company_id']; ?>" class="btn btn-sm btn-bento-secondary px-3" title="Contact Registrar">
                            <i class="fa-solid fa-envelope"></i>
                        </a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="col-12">
            <div class="bento-card text-center py-5">
                <i class="fa-solid fa-folder-open display-4 text-secondary mb-3"></i>
                <h4 class="text-light fw-bold">No Shares Registered</h4>
                <p class="text-secondary">Your account currently has no shares allocated. The Registrar of Companies will link your holdings once KYC is verified.</p>
                <a href="profile.php" class="btn btn-bento-primary"><i class="fa-solid fa-id-card me-1"></i> Complete Profile & KYC</a>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Digital Share Certificate Modal -->
<div class="modal fade" id="certModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content bento-modal">
            <div class="modal-header">
                <h5 class="modal-title fw-bold text-light"><i class="fa-solid fa-award text-warning me-2"></i>Official Digital Share Certificate</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4" id="printableCertArea">
                <div class="cert-frame shadow">
                    <div class="cert-watermark"><i class="fa-solid fa-shield"></i></div>
                    <div class="text-center mb-4">
                        <div class="text-warning text-uppercase fw-bold letter-spacing-2 small mb-1">Authenticated Share Register Certificate</div>
                        <h2 class="fw-extrabold text-light mb-1" id="mCompanyName">Apex Technologies Limited</h2>
                        <div class="text-secondary small">CIN: <span id="mCin">L72200MH2010PLC123456</span> &bull; ISIN: <span id="mIsin">INE123A01019</span></div>
                    </div>

                    <div class="p-3 bg-dark rounded-3 mb-4 text-center border border-secondary border-opacity-25">
                        <div class="row g-2">
                            <div class="col-4">
                                <div class="text-secondary small">Certificate Number</div>
                                <div class="fw-bold text-warning" id="mCertNo">CERT-001</div>
                            </div>
                            <div class="col-4">
                                <div class="text-secondary small">Master Folio Number</div>
                                <div class="fw-bold text-info" id="mFolioNo">FOL-001</div>
                            </div>
                            <div class="col-4">
                                <div class="text-secondary small">Number of Shares</div>
                                <div class="fw-bold text-success fs-5" id="mQuantity">500</div>
                            </div>
                        </div>
                    </div>

                    <p class="text-light lh-lg text-center px-3 mb-4">
                        This is to certify that <strong><span id="mHolderName">John Doe</span></strong> (PAN: <span id="mPan">ABCDE1234F</span>) is the registered holder of <strong id="mQuantityWords">Five Hundred</strong> fully paid-up Equity Shares of Face Value <strong>$<span id="mFaceValue">10.00</span></strong> each in the above named Company, subject to the Memorandum and Articles of Association of the Company.
                    </p>

                    <div class="row pt-4 border-top border-secondary border-opacity-50 align-items-center text-center">
                        <div class="col-4">
                            <div class="small text-secondary">Allotment Date</div>
                            <div class="fw-semibold text-light" id="mAllotDate">2026-01-01</div>
                        </div>
                        <div class="col-4">
                            <div class="badge bento-badge-success p-2">
                                <i class="fa-solid fa-certificate me-1"></i> RTA VERIFIED
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="small text-secondary">Registrar of Companies</div>
                            <div class="fw-bold text-light">Central RTA Authority</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-bento-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-bento-primary" onclick="printCertificate('printableCertArea')">
                    <i class="fa-solid fa-print me-1"></i> Print / Download Certificate
                </button>
            </div>
        </div>
    </div>
</div>

<script>
function openCertModal(holding, user) {
    document.getElementById('mCompanyName').innerText = holding.company_name;
    document.getElementById('mCin').innerText = holding.cin;
    document.getElementById('mIsin').innerText = holding.isin;
    document.getElementById('mCertNo').innerText = holding.certificate_no;
    document.getElementById('mFolioNo').innerText = holding.folio_number || user.folio_number;
    document.getElementById('mQuantity').innerText = Number(holding.quantity).toLocaleString();
    document.getElementById('mHolderName').innerText = user.name;
    document.getElementById('mPan').innerText = user.pan_number || 'N/A';
    document.getElementById('mFaceValue').innerText = Number(holding.face_value).toFixed(2);
    document.getElementById('mAllotDate').innerText = holding.allotment_date;

    const modal = new bootstrap.Modal(document.getElementById('certModal'));
    modal.show();
}

<?php if ($selected_holding): ?>
document.addEventListener('DOMContentLoaded', () => {
    openCertModal(<?php echo json_encode($selected_holding); ?>, <?php echo json_encode($user); ?>);
});
<?php endif; ?>
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
