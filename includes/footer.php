<?php

?>
            </main>

            <footer class="site-footer">
                <div class="footer-inner">
                    <p><strong><?= e(APP_NAME) ?></strong> &copy; <?= date('Y') ?></p>
                    <p>UFAZ L2 Back-End Task Manager</p>
                </div>
            </footer>
        </div>
    </div>

    <?php if (!empty($extraScripts)): ?>
        <?= $extraScripts ?>
    <?php endif; ?>
</body>
</html>
