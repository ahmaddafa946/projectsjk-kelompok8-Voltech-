<?php
declare(strict_types=1);

$hideWorkspaceFooterBar = !empty($hideWorkspaceFooterBar);
$extraScripts = isset($extraScripts) && is_array($extraScripts) ? $extraScripts : [];
?>
  <?php if (!$hideWorkspaceFooterBar): ?>
  <footer class="ws-footer">
    <div class="ws-footer__inner">
      <span class="ws-footer__brand">ChargeKita &middot; Voltech Operational Platform</span>
      <span class="ws-footer__meta">Wilayah Operasi D.I. Yogyakarta</span>
    </div>
  </footer>
  <?php endif; ?>

  <script src="assets/js/theme.js?v=1" defer></script>
  <script src="assets/js/workspace.js?v=1" defer></script>
  <script src="assets/js/forms.js?v=1" defer></script>
  <?php foreach ($extraScripts as $src): ?>
  <script src="<?= e((string) $src) ?>" defer></script>
  <?php endforeach; ?>
</body>
</html>
