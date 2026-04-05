    <?php if (isset($_SESSION['user_id']) && basename($_SERVER['PHP_SELF']) != 'login.php' && basename($_SERVER['PHP_SELF']) != 'register.php' && basename($_SERVER['PHP_SELF']) != 'index.php'): ?>
        </main>
    </div>
    <?php endif; ?>
</body>
</html>