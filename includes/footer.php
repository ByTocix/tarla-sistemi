<?php
// includes/footer.php
?>
        </div> <!-- .container-fluid kapanışı -->

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom JS -->
    <script src="<?php echo SITE_URL; ?>/assets/js/main.js"></script>
    
    <script>
        // Global functions
        function showLoading() {
            $('#loading').removeClass('d-none');
        }
        
        function hideLoading() {
            $('#loading').addClass('d-none');
        }
        
        // AJAX setup
        $(document).ajaxStart(function() {
            showLoading();
        }).ajaxStop(function() {
            hideLoading();
        });
    </script>
</body>
</html>