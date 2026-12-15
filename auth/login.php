<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/flash.php';
require_once __DIR__ . '/../includes/helpers.php';

if (is_logged_in()) {
    redirect(app_url('index.php'));
}

$username = '';
$authError = '';
$infoNotice = '';
$fieldErrors = [];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $flash = get_flash();
    if ($flash !== null) {
        if ($flash['type'] === 'danger') {
            $authError = (string)$flash['message'];
        } else {
            $infoNotice = (string)$flash['message'];
        }
    }

    if (isset($_GET['logged_out']) && $_GET['logged_out'] === '1') {
        $infoNotice = 'Anda telah keluar dari akun.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $csrfToken = isset($_POST['csrf_token']) ? (string)$_POST['csrf_token'] : null;

    if (!verify_csrf($csrfToken)) {
        $authError = 'Sesi formulir tidak valid. Silakan coba lagi.';
    } else {
        if ($username === '') {
            $fieldErrors['username'] = 'Username wajib diisi.';
        }
        if ($password === '') {
            $fieldErrors['password'] = 'Password wajib diisi.';
        }

        if (empty($fieldErrors)) {
            try {
                $pdo = get_db();
                $stmt = $pdo->prepare('SELECT id, username, password_hash, name FROM admins WHERE username = :username LIMIT 1');
                $stmt->execute(['username' => $username]);
                $admin = $stmt->fetch();

                if ($admin && password_verify($password, (string)$admin['password_hash'])) {
                    login_admin($admin);
                    set_flash('Selamat datang kembali, ' . $admin['name'] . '!', 'success');
                    redirect(app_url('index.php'));
                }

                $authError = 'Username atau password tidak sesuai.';
            } catch (Throwable $e) {
                $authError = 'Gagal terhubung ke database. Pastikan MySQL aktif dan konfigurasi sudah sesuai.';
            }
        }
    }
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Masuk — pecelLele Inventaris</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:wght@400;500;600;700;800&family=Varela+Round&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="<?= e(app_url('assets/css/style.css')) ?>" rel="stylesheet">
</head>
<body>
  <a class="skip-link" href="#main">Langsung ke konten utama</a>

  <main class="login-page" id="main" tabindex="-1">
    <section class="login-card view" aria-labelledby="loginTitle">
      <div class="login-brand">
        <span class="brand-mark"><i class="bi bi-box-seam" aria-hidden="true"></i></span>
        <span class="brand-copy">
          <span class="brand-name">pecelLele</span>
          <span class="brand-sub">Inventaris</span>
        </span>
        <h1 id="loginTitle">Masuk ke Inventaris</h1>
        <p class="login-subtitle">Masuk menggunakan akun admin untuk mengelola barang, kategori, dan supplier pecelLele.</p>
      </div>

      <?php if ($infoNotice !== ''): ?>
        <div class="login-alert is-info" role="status" aria-live="polite">
          <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
          <span><?= e($infoNotice) ?></span>
        </div>
      <?php endif; ?>

      <?php if ($authError !== ''): ?>
        <div class="login-alert" role="alert">
          <i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i>
          <span><?= e($authError) ?></span>
        </div>
      <?php endif; ?>

      <form method="post" action="<?= e(app_url('auth/login.php')) ?>" data-validate="true" novalidate>
        <?= csrf_field() ?>

        <div class="error-summary" id="loginSummary" data-error-summary role="alert" tabindex="-1"<?= empty($fieldErrors) ? ' hidden' : '' ?>>
          <strong>Ada kolom yang perlu diperbaiki</strong>
          <ul data-error-summary-list>
            <?php foreach ($fieldErrors as $fieldId => $message): ?>
              <li><a href="#<?= e($fieldId) ?>"><?= e($message) ?></a></li>
            <?php endforeach; ?>
          </ul>
        </div>

        <div class="mb-3">
          <label class="form-label" for="username">Username <span class="req" aria-hidden="true">*</span></label>
          <input
            type="text"
            class="form-control-pastel"
            id="username"
            name="username"
            value="<?= e($username) ?>"
            maxlength="50"
            autocomplete="username"
            placeholder="Masukkan username admin"
            aria-describedby="username-error"
            data-validate-field
            data-label="Username"<?= isset($fieldErrors['username']) ? ' aria-invalid="true"' : '' ?>
            required
          >
          <p class="field-error" id="username-error"<?= isset($fieldErrors['username']) ? '' : ' hidden' ?>>
            <i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i>
            <span><?= e($fieldErrors['username'] ?? '') ?></span>
          </p>
        </div>

        <div class="mb-4">
          <label class="form-label" for="password">Password <span class="req" aria-hidden="true">*</span></label>
          <div class="password-wrap">
            <input
              type="password"
              class="form-control-pastel"
              id="password"
              name="password"
              autocomplete="current-password"
              placeholder="Masukkan password"
              aria-describedby="password-error"
              data-validate-field
              data-label="Password"<?= isset($fieldErrors['password']) ? ' aria-invalid="true"' : '' ?>
              required
            >
            <button
              type="button"
              class="password-toggle"
              data-toggle-password="#password"
              aria-label="Tampilkan password"
              aria-pressed="false"
            >
              <i class="bi bi-eye" aria-hidden="true"></i>
            </button>
          </div>
          <p class="field-error" id="password-error"<?= isset($fieldErrors['password']) ? '' : ' hidden' ?>>
            <i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i>
            <span><?= e($fieldErrors['password'] ?? '') ?></span>
          </p>
        </div>

        <button type="submit" class="btn-primary-pastel w-100">
          <i class="bi bi-box-arrow-in-right" aria-hidden="true"></i> Masuk
        </button>
      </form>
    </section>
  </main>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="<?= e(app_url('assets/js/app.js')) ?>"></script>
</body>
</html>
