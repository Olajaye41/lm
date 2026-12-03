    <footer class="footer mt-5 py-4 border-top bg-white text-center text-muted small">
        <div class="container">
            <p class="mb-0">&copy; <?= date('Y') ?> <strong>Mane LMS</strong> &mdash; All rights reserved.</p>
        </div>
    </footer>

    <!-- Mobile drawer overlay backdrop -->
    <div class="drawer-overlay" id="drawer-overlay" aria-hidden="true"></div>

    <!-- Bootstrap 5 Bundle JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/js/app.js"></script>
    <script nonce="<?= \App\Middleware\SecurityHeadersMiddleware::getNonce() ?>">
        // Collapsible Course Index Drawer Controller
        document.addEventListener('DOMContentLoaded', () => {
            const toggleBtn = document.getElementById('drawer-toggle');
            const drawer = document.getElementById('course-index-drawer');
            const contentWrapper = document.getElementById('page-content-wrapper');
            const overlay = document.getElementById('drawer-overlay');

            function closeDrawer() {
                drawer.classList.add('closed');
                contentWrapper.classList.add('drawer-closed');
                overlay.classList.remove('active');
            }

            if (toggleBtn && drawer && contentWrapper) {
                toggleBtn.addEventListener('click', () => {
                    const isClosing = !drawer.classList.contains('closed');
                    drawer.classList.toggle('closed');
                    contentWrapper.classList.toggle('drawer-closed');
                    if (overlay) {
                        overlay.classList.toggle('active', !isClosing && window.innerWidth < 768);
                    }
                });
            }

            if (overlay) {
                overlay.addEventListener('click', closeDrawer);
            }

            window.addEventListener('resize', () => {
                if (window.innerWidth >= 768 && overlay) {
                    overlay.classList.remove('active');
                }
            });
        });
    </script>
</body>
</html>
