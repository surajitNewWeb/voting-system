<?php
// includes/footer.php - Common footer for all pages
?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?php echo BASE_URL; ?>assets/js/main.js"></script>
    <div id="toastContainer" class="toast-container"></div>
    <?php if (isset($_SESSION['success'])): ?>
    <script>
        ToastManager.show('<?php echo $_SESSION['success']; ?>', 'success');
    </script>
    <?php unset($_SESSION['success']); endif; ?>
    <?php if (isset($_SESSION['error'])): ?>
    <script>
        ToastManager.show('<?php echo $_SESSION['error']; ?>', 'error');
    </script>
    <?php unset($_SESSION['error']); endif; ?>
</body>
</html>