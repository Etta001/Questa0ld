<!-- ====== FOOTER ====== -->
<footer class="footer">
    <div class="footer-content">
        <p>&copy; <?php echo date('Y'); ?> Questa - HND Question Bank System. All rights reserved.</p>
        <p class="footer-version">v1.0</p>
    </div>
</footer>

<style>
.footer {
    margin-left: 260px;
    padding: 16px 32px;
    border-top: 1px solid #e9edf4;
    background: #ffffff;
    margin-top: auto;
}

.footer-content {
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 13px;
    color: #94a3b8;
}

.footer-version {
    font-weight: 600;
    color: #64748b;
}

@media (max-width: 768px) {
    .footer {
        margin-left: 0;
        padding: 12px 16px;
    }
    .footer-content {
        font-size: 11px;
        flex-direction: column;
        gap: 4px;
        text-align: center;
    }
}
</style>

<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.0/jquery.min.js"></script>

<script>
    // ==========================================================
    // STICKY TOP BAR - HIDE ON SCROLL DOWN, SHOW ON SCROLL UP
    // ==========================================================
    document.addEventListener('DOMContentLoaded', function() {
        const topBar = document.querySelector('.top-bar');
        if (!topBar) return;

        let lastScrollY = window.scrollY;
        let ticking = false;

        function handleScroll() {
            const currentScrollY = window.scrollY;

            // Add scrolled class for shadow
            if (currentScrollY > 10) {
                topBar.classList.add('scrolled');
            } else {
                topBar.classList.remove('scrolled');
            }

            // Hide on scroll down, show on scroll up
            if (currentScrollY > lastScrollY && currentScrollY > 50) {
                // Scrolling down - hide
                topBar.classList.add('hidden');
            } else {
                // Scrolling up - show
                topBar.classList.remove('hidden');
            }

            lastScrollY = currentScrollY;
            ticking = false;
        }

        // Use requestAnimationFrame for smooth performance
        window.addEventListener('scroll', function() {
            if (!ticking) {
                window.requestAnimationFrame(function() {
                    handleScroll();
                    ticking = false;
                });
                ticking = true;
            }
        });

        // Show top bar when user hovers near the top
        document.addEventListener('mouseenter', function(e) {
            if (e.clientY < 50) {
                topBar.classList.remove('hidden');
            }
        });

        // Show top bar when user touches near the top (mobile)
        document.addEventListener('touchmove', function(e) {
            if (e.touches[0].clientY < 50) {
                topBar.classList.remove('hidden');
            }
        });
    });
</script>

<script>
    // ==========================================================
    // STICKY TOP BAR - HIDE ON SCROLL DOWN, SHOW ON SCROLL UP
    // ==========================================================
    document.addEventListener('DOMContentLoaded', function() {
        const topBar = document.querySelector('.top-bar');
        if (!topBar) return;

        let lastScrollY = window.scrollY;
        let ticking = false;

        function handleScroll() {
            const currentScrollY = window.scrollY;

            // Add scrolled class for shadow
            if (currentScrollY > 10) {
                topBar.classList.add('scrolled');
            } else {
                topBar.classList.remove('scrolled');
            }

            // Hide on scroll down, show on scroll up
            if (currentScrollY > lastScrollY && currentScrollY > 50) {
                // Scrolling down - hide
                topBar.classList.add('hidden');
            } else {
                // Scrolling up - show
                topBar.classList.remove('hidden');
            }

            lastScrollY = currentScrollY;
            ticking = false;
        }

        // Use requestAnimationFrame for smooth performance
        window.addEventListener('scroll', function() {
            if (!ticking) {
                window.requestAnimationFrame(function() {
                    handleScroll();
                    ticking = false;
                });
                ticking = true;
            }
        });

        // Also handle when user hovers near the top
        document.addEventListener('mouseenter', function(e) {
            if (e.clientY < 50) {
                topBar.classList.remove('hidden');
            }
        });
    });
</script>

</body>
</html>