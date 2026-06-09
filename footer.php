<?php
// footer.php
?>
<?php if (basename($_SERVER['PHP_SELF']) != 'login.php'): ?>
        </main>
        
        <!-- Bottom Footer -->
        <footer class="mt-auto py-4 px-4 bg-white border-t text-muted" style="font-size: 12px;">
            <div class="container-fluid d-flex flex-col flex-sm-row justify-content-between align-items-center gap-2">
                <div>© 2024 PAUD Management System. All rights reserved.</div>
                <div class="d-flex gap-3">
                    <a href="#" class="text-decoration-none text-muted">Syarat & Ketentuan</a>
                    <a href="#" class="text-decoration-none text-muted">Kebijakan Privasi</a>
                    <a href="#" class="text-decoration-none text-muted">Bantuan</a>
                </div>
            </div>
        </footer>
    </div>
</div>
<?php endif; ?>

<!-- Bootstrap 5 JS Bundle (with Popper.js) -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<!-- General Scripts for Mobile Toggling & Interactions -->
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Mobile Sidebar Toggle
        const sidebarToggle = document.getElementById('sidebarToggle');
        const paudSidebar = document.getElementById('paudSidebar');
        
        if (sidebarToggle && paudSidebar) {
            sidebarToggle.addEventListener('click', function(e) {
                e.stopPropagation();
                paudSidebar.classList.toggle('show');
            });
            
            // Close sidebar when clicking outside on mobile
            document.addEventListener('click', function(e) {
                if (window.innerWidth < 992) {
                    if (!paudSidebar.contains(e.target) && e.target !== sidebarToggle) {
                        paudSidebar.classList.remove('show');
                    }
                }
            });
        }

        // Micro-interactions and subtle click effects
        document.querySelectorAll('.btn, .nav-link, .dropdown-item').forEach(el => {
            el.addEventListener('click', (e) => {
                if (el.tagName === 'A' && el.getAttribute('href') === '#') {
                    e.preventDefault();
                }
                
                // Add click active effect scale
                el.style.transform = 'scale(0.98)';
                setTimeout(() => el.style.transform = 'scale(1)', 150);
            });
        });

        // Soft entry animation for cards
        const cards = document.querySelectorAll('.paud-card');
        cards.forEach((card, index) => {
            card.style.opacity = '0';
            card.style.transform = 'translateY(12px)';
            setTimeout(() => {
                card.style.transition = 'all 0.4s cubic-bezier(0.16, 1, 0.3, 1)';
                card.style.opacity = '1';
                card.style.transform = 'translateY(0)';
            }, index * 60);
        });
    });
</script>
</body>
</html>
