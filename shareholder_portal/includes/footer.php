    </main>

    <!-- Global Smartphone Notification Widget for Shareholders -->
    <?php 
    if (file_exists(__DIR__ . '/phone_notification_widget.php')) {
        require_once __DIR__ . '/phone_notification_widget.php';
    }
    ?>

    <!-- Bento Footer -->
    <footer class="mt-auto py-4 border-top" style="border-color: var(--border-color) !important; background: rgba(15, 23, 42, 0.9);">
        <div class="container-fluid px-lg-4 d-flex flex-column flex-md-row align-items-center justify-content-between gap-3 text-secondary small">
            <div class="d-flex align-items-center gap-2">
                <span class="pulse-dot online"></span>
                <span>Shareholders Unified Portal & Registrar System &copy; <?php echo date('Y'); ?></span>
            </div>
            <div class="d-flex align-items-center gap-3">
                <span>Multi-Company Share Register</span>
                <span>&bull;</span>
                <span>Weighted E-Voting</span>
                <span>&bull;</span>
                <span>Grievance Desk</span>
                <span>&bull;</span>
                <a href="<?php echo get_base_url(); ?>index.php" class="text-secondary text-decoration-none hover-white">Portal Home</a>
            </div>
        </div>
    </footer>

    <!-- Bootstrap 5 Bundle JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom Interactive App JS -->
    <script src="<?php echo get_base_url(); ?>assets/js/app.js"></script>
</body>
</html>
