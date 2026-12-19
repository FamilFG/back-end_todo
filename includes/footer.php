<?php

?>
    </main>

    <footer class="site-footer">
        <div class="container footer-inner">
            <p>
                <strong><?= e(APP_NAME) ?></strong> &copy; <?= date('Y') ?> —
                Built with PHP (OOP), PDO &amp; MySQL
            </p>
            <p class="footer-note">
                UFAZ L2 Back-End Task Manager Project
            </p>
        </div>
    </footer>

    <?php if (!empty($extraScripts)): ?>
        <?= $extraScripts ?>
    <?php endif; ?>
</body>
</html>
