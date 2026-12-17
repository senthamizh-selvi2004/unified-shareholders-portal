<?php
/**
 * Database Connection using PDO
 * XAMPP Default: host=localhost, user=root, pass="", db=shareholder_portal_db
 */

$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'shareholder_portal_db';
$db_port = 3306;

try {
    $dsn = "mysql:host={$db_host};port={$db_port};dbname={$db_name};charset=utf8mb4";
    $pdo = new PDO($dsn, $db_user, $db_pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $e) {
    // If database doesn't exist, provide a helpful UI guidance
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Database Setup Required - Shareholders Portal</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
        <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
        <style>
            body { background: #0b0f19; color: #f3f4f6; font-family: system-ui, -apple-system, sans-serif; }
            .bento-card { background: rgba(30, 41, 59, 0.7); backdrop-filter: blur(12px); border: 1px solid rgba(255,255,255,0.1); border-radius: 1.25rem; }
        </style>
    </head>
    <body class="d-flex align-items-center justify-content-center min-vh-100 p-4">
        <div class="bento-card p-5 max-w-lg shadow-lg text-center" style="max-width: 600px;">
            <div class="mb-4">
                <i class="fa-solid fa-database text-warning display-4"></i>
            </div>
            <h3 class="fw-bold mb-3">Database Connection Required</h3>
            <p class="text-secondary mb-4">
                Could not connect to database <code class="text-info"><?php echo htmlspecialchars($db_name); ?></code>.
                Please ensure MySQL is running in XAMPP and import the provided schema.
            </p>
            <div class="text-start bg-dark p-3 rounded-3 mb-4 text-light small">
                <div class="fw-bold text-success mb-2"><i class="fa-solid fa-terminal me-1"></i> Quick Setup Steps:</div>
                <ol class="ps-3 mb-0 text-secondary">
                    <li>Open XAMPP Control Panel and start <strong>Apache</strong> & <strong>MySQL</strong>.</li>
                    <li>Open <strong>phpMyAdmin</strong> (<a href="http://localhost/phpmyadmin" target="_blank" class="text-info">http://localhost/phpmyadmin</a>).</li>
                    <li>Create database <code>shareholder_portal_db</code>.</li>
                    <li>Import the <code>database.sql</code> file located in this project root.</li>
                </ol>
            </div>
            <p class="text-danger small mb-3"><strong>Error details:</strong> <?php echo htmlspecialchars($e->getMessage()); ?></p>
            <a href="" class="btn btn-primary px-4 py-2 rounded-pill"><i class="fa-solid fa-rotate-right me-2"></i>Retry Connection</a>
        </div>
    </body>
    </html>
    <?php
    exit;
}
