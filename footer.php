<?php
// footer.php
?>
</div> <!-- /container -->

<!-- ========== FOOTER ========== -->
<footer class="bg-dark text-white mt-5 p-3 text-center">
    &copy; <?= date('Y'); ?> Supermarket Management System. All Rights Reserved.
</footer>

<!-- Back to top button -->
<button onclick="topFunction()" id="backToTopBtn" title="Go to top"
        class="btn btn-primary position-fixed" style="bottom:20px; right:20px; display:none;">
    ↑ Top
</button>

<!-- ========== SCRIPTS ========== -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
// Back to Top functionality
let backToTopBtn = document.getElementById("backToTopBtn");

window.onscroll = function() {
    if (document.body.scrollTop > 100 || document.documentElement.scrollTop > 100) {
        backToTopBtn.style.display = "block";
    } else {
        backToTopBtn.style.display = "none";
    }
};

function topFunction() {
    document.body.scrollTop = 0; // For Safari
    document.documentElement.scrollTop = 0; // For Chrome, Firefox, IE, Opera
}
</script>
</body>
</html>
