<?php
declare(strict_types=1);

require_once __DIR__ . '/flash.php';
require_once __DIR__ . '/helpers.php';

$flash = get_flash();
$toastClass = '';
$toastIcon = 'bi-check-circle-fill';

if ($flash !== null) {
    if ($flash['type'] === 'info') {
        $toastClass = ' is-info';
        $toastIcon = 'bi-info-circle-fill';
    } elseif ($flash['type'] === 'danger') {
        $toastClass = ' is-danger';
        $toastIcon = 'bi-exclamation-circle-fill';
    }
}
?>
  </main>

  <?php if ($flash !== null): ?>
    <div class="toast-stack">
      <div class="app-toast<?= e($toastClass) ?>" id="appToast" role="status" aria-live="polite" data-autohide="4000">
        <i class="bi <?= e($toastIcon) ?>" aria-hidden="true"></i>
        <span><?= e($flash['message']) ?></span>
      </div>
    </div>
  <?php endif; ?>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="<?= e(app_url('assets/js/app.js')) ?>"></script>
</body>
</html>
