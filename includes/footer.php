<?php

?>
            <footer class="footer-note">Keep going, you can do everything.</footer>
        </main>

        <!-- ===== MENU BAWAH (tampil di HP) ===== -->
        <nav class="bottom-nav" aria-label="Main navigation">
            <?php foreach (($menuItems ?? []) as $menuPage => $menu): ?>
                <?php $isActive = $menuPage === ($activePage ?? null); ?>
                <a class="bottom-nav-link <?= $isActive ? 'active' : '' ?>" href="<?= e($menuPage . '.php') ?>" <?= $isActive ? 'aria-current="page"' : '' ?>><span class="bottom-nav-icon" aria-hidden="true"><?= e($menu['icon'] ?? '') ?></span><span><?= e($menu['shortLabel'] ?? '') ?></span></a>
            <?php endforeach; ?>
        </nav>
    </div>

    <?php if (isset($pageScript)): ?>
        <script>
            // Data dari PHP yang dibutuhkan JavaScript halaman ini.
              window.studyAnalyzer = <?= json_encode(
                array_replace($jsData ?? [], ['csrfToken' => $csrfToken ?? '']),
                JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
            ) ?>;
                window.appData = window.studyAnalyzer;
        </script>
        <script src="<?= e(asset('assets/js/api.js')) ?>"></script>
        <script src="<?= e(asset('assets/js/' . $pageScript)) ?>"></script>
    <?php endif; ?>
</body>
</html>
