<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/flash.php';
require_once __DIR__ . '/../includes/helpers.php';

require_admin();

$pdo = get_db();

$formErrors  = [];
$reopenModal = false;
$modalMode   = 'create';
$formData    = [
    'id'          => '',
    'name'        => '',
    'description' => '',
];

$fieldIdMap = [
    'name'        => 'categoryName',
    'description' => 'categoryDescription',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        set_flash('Sesi formulir tidak valid. Silakan coba lagi.', 'danger');
        redirect('categories.php');
    }

    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'delete') {
        $deleteId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if (!$deleteId || $deleteId <= 0) {
            set_flash('Data kategori tidak valid.', 'danger');
            redirect('categories.php');
        }

        $findStmt = $pdo->prepare('SELECT id, name FROM categories WHERE id = :id LIMIT 1');
        $findStmt->execute([':id' => $deleteId]);
        $existing = $findStmt->fetch();

        if (!$existing) {
            set_flash('Kategori tidak ditemukan.', 'danger');
            redirect('categories.php');
        }

        $usageStmt = $pdo->prepare('SELECT COUNT(*) FROM items WHERE category_id = :category_id');
        $usageStmt->execute([':category_id' => $deleteId]);
        $usedCount = (int) $usageStmt->fetchColumn();

        if ($usedCount > 0) {
            set_flash(
                'Kategori "' . $existing['name'] . '" tidak dapat dihapus karena masih digunakan oleh ' . format_number($usedCount) . ' barang.',
                'danger'
            );
            redirect('categories.php');
        }

        try {
            $delStmt = $pdo->prepare('DELETE FROM categories WHERE id = :id');
            $delStmt->execute([':id' => $deleteId]);
            set_flash('Kategori "' . $existing['name'] . '" berhasil dihapus.', 'success');
        } catch (PDOException $e) {
            set_flash('Kategori tidak dapat dihapus karena masih digunakan oleh barang.', 'danger');
        }

        redirect('categories.php');
    }

    if ($action === 'create' || $action === 'update') {
        $modalMode = $action;
        $formData = [
            'id'          => trim((string) ($_POST['id'] ?? '')),
            'name'        => trim((string) ($_POST['name'] ?? '')),
            'description' => trim((string) ($_POST['description'] ?? '')),
        ];

        $updateId = null;
        if ($action === 'update') {
            $updateId = filter_var($formData['id'], FILTER_VALIDATE_INT);
            if (!$updateId || $updateId <= 0) {
                set_flash('Data kategori yang akan diubah tidak valid.', 'danger');
                redirect('categories.php');
            }
            $existsStmt = $pdo->prepare('SELECT id FROM categories WHERE id = :id LIMIT 1');
            $existsStmt->execute([':id' => $updateId]);
            if (!$existsStmt->fetch()) {
                set_flash('Kategori tidak ditemukan.', 'danger');
                redirect('categories.php');
            }
        }

        // Validate name (required, 2..80 chars, unique)
        $nameLen = mb_strlen($formData['name'], 'UTF-8');
        if ($formData['name'] === '') {
            $formErrors['name'] = 'Nama kategori wajib diisi.';
        } elseif ($nameLen < 2) {
            $formErrors['name'] = 'Nama kategori minimal 2 karakter.';
        } elseif ($nameLen > 80) {
            $formErrors['name'] = 'Nama kategori maksimal 80 karakter.';
        } else {
            if ($action === 'create') {
                $dupStmt = $pdo->prepare('SELECT id FROM categories WHERE name = :name LIMIT 1');
                $dupStmt->execute([':name' => $formData['name']]);
            } else {
                $dupStmt = $pdo->prepare('SELECT id FROM categories WHERE name = :name AND id <> :id LIMIT 1');
                $dupStmt->execute([
                    ':name' => $formData['name'],
                    ':id'   => $updateId,
                ]);
            }
            if ($dupStmt->fetch()) {
                $formErrors['name'] = 'Nama kategori sudah digunakan. Gunakan nama lain.';
            }
        }

        // Validate description (optional, max 255 chars)
        if (mb_strlen($formData['description'], 'UTF-8') > 255) {
            $formErrors['description'] = 'Deskripsi maksimal 255 karakter.';
        }

        if (empty($formErrors)) {
            $descriptionVal = $formData['description'] !== '' ? $formData['description'] : null;

            try {
                if ($action === 'create') {
                    $insertStmt = $pdo->prepare(
                        'INSERT INTO categories (name, description) VALUES (:name, :description)'
                    );
                    $insertStmt->execute([
                        ':name'        => $formData['name'],
                        ':description' => $descriptionVal,
                    ]);
                    set_flash('Kategori "' . $formData['name'] . '" berhasil ditambahkan.', 'success');
                } else {
                    $updateStmt = $pdo->prepare(
                        'UPDATE categories SET name = :name, description = :description WHERE id = :id'
                    );
                    $updateStmt->execute([
                        ':name'        => $formData['name'],
                        ':description' => $descriptionVal,
                        ':id'          => $updateId,
                    ]);
                    set_flash('Kategori "' . $formData['name'] . '" berhasil diperbarui.', 'success');
                }

                redirect('categories.php');
            } catch (PDOException $e) {
                if ((string) $e->getCode() === '23000') {
                    $formErrors['name'] = 'Nama kategori sudah digunakan. Gunakan nama lain.';
                } else {
                    throw $e;
                }
            }
        }

        $reopenModal = true;
    } else {
        set_flash('Aksi tidak dikenali.', 'danger');
        redirect('categories.php');
    }
}

// Search query
$q        = trim((string) ($_GET['q'] ?? ''));
$whereSql = '';
$likeTerm = '';
if ($q !== '') {
    $whereSql = "WHERE c.name LIKE :q1 OR COALESCE(c.description, '') LIKE :q2";
    $likeTerm = '%' . $q . '%';
}

$listSql = "SELECT c.id, c.name, c.description,
                   COUNT(i.id) AS item_count,
                   COALESCE(SUM(i.stock), 0) AS total_stock
            FROM categories c
            LEFT JOIN items i ON i.category_id = c.id
            $whereSql
            GROUP BY c.id, c.name, c.description
            ORDER BY c.name ASC";
$listStmt = $pdo->prepare($listSql);
if ($q !== '') {
    $listStmt->bindValue(':q1', $likeTerm, PDO::PARAM_STR);
    $listStmt->bindValue(':q2', $likeTerm, PDO::PARAM_STR);
}
$listStmt->execute();
$categories      = $listStmt->fetchAll();
$totalCategories = count($categories);

$isUpdateMode    = $modalMode === 'update';
$modalTitleText  = $isUpdateMode ? 'Ubah Kategori' : 'Tambah Kategori';
$modalDescText   = $isUpdateMode
    ? 'Perbarui data kategori. Kolom bertanda * wajib diisi.'
    : 'Buat kategori baru untuk mengelompokkan barang inventaris.';
$modalSubmitText = $isUpdateMode ? 'Simpan Perubahan' : 'Simpan Kategori';

$pageTitle = 'Kategori — pecelLele Inventaris';
$activeNav = 'categories';

require_once __DIR__ . '/../includes/header.php';
?>

<section class="view" aria-labelledby="categoriesTitle">
  <div class="page-head">
    <div>
      <span class="section-eyebrow plain">Pengelompokan</span>
      <h1 id="categoriesTitle">Kategori</h1>
      <p class="lead-text">Kelompok barang yang memudahkan pencarian dan pelaporan stok.</p>
    </div>
    <div class="page-head-actions">
      <button
        type="button"
        class="btn-primary-pastel"
        data-bs-toggle="modal"
        data-bs-target="#modalCategory"
        data-modal-mode="create"
        data-create-title="Tambah Kategori"
        data-create-desc="Buat kategori baru untuk mengelompokkan barang inventaris."
        data-create-submit="Simpan Kategori"
      >
        <i class="bi bi-plus-lg" aria-hidden="true"></i> Tambah Kategori
      </button>
    </div>
  </div>

  <div class="toolbar">
    <form method="get" action="categories.php" class="search-group" role="search">
      <label class="field-label" for="searchCategory">Cari kategori</label>
      <div class="search-field">
        <i class="bi bi-search search-icon" aria-hidden="true"></i>
        <input
          type="search"
          id="searchCategory"
          name="q"
          value="<?= e($q) ?>"
          data-search-input
          placeholder="Nama atau deskripsi kategori..."
          autocomplete="off"
          enterkeyhint="search"
        >
        <button
          type="button"
          class="search-clear"
          data-search-clear
          aria-label="Hapus pencarian"<?= $q === '' ? ' hidden' : '' ?>
        >
          <i class="bi bi-x-circle-fill" aria-hidden="true"></i>
        </button>
      </div>
    </form>
    <span class="result-pill" aria-live="polite">
      <i class="bi bi-tags" aria-hidden="true"></i>
      <span><?= e(format_number($totalCategories)) ?> kategori</span>
    </span>
  </div>

  <?php if ($totalCategories > 0): ?>
    <div class="card-grid">
      <?php foreach ($categories as $category): ?>
        <?php
          $catId      = (int) $category['id'];
          $itemCount  = (int) $category['item_count'];
          $totalStock = (int) $category['total_stock'];
          $recordJson = json_encode([
              'id'          => (string) $catId,
              'name'        => (string) $category['name'],
              'description' => $category['description'] !== null ? (string) $category['description'] : '',
          ], JSON_UNESCAPED_UNICODE);
          $deleteNote = $itemCount > 0
              ? 'Kategori ini masih digunakan oleh ' . format_number($itemCount) . ' barang sehingga tidak dapat dihapus sebelum barang dipindahkan ke kategori lain.'
              : '';
        ?>
        <article class="info-card">
          <div class="info-card-head">
            <span class="icon-tile <?= e(category_tone_class($catId)) ?>">
              <i class="bi <?= e(category_icon_class($catId)) ?>" aria-hidden="true"></i>
            </span>
          </div>
          <div>
            <h2><?= e($category['name']) ?></h2>
            <p class="info-meta">
              <?= e(format_number($itemCount)) ?> jenis barang · total stok <?= e(format_number($totalStock)) ?>
            </p>
          </div>
          <?php if ($category['description'] !== null && $category['description'] !== ''): ?>
            <p class="info-desc"><?= e($category['description']) ?></p>
          <?php endif; ?>
          <div class="info-card-footer">
            <div class="info-card-actions">
              <button
                type="button"
                class="icon-btn"
                data-modal-mode="edit"
                data-bs-target="#modalCategory"
                data-record="<?= e($recordJson ?: '{}') ?>"
                data-edit-title="Ubah Kategori"
                data-edit-desc="Perbarui data kategori. Kolom bertanda * wajib diisi."
                data-edit-submit="Simpan Perubahan"
                aria-label="Ubah <?= e($category['name']) ?>"
                title="Ubah"
              >
                <i class="bi bi-pencil-fill" aria-hidden="true"></i>
              </button>
              <button
                type="button"
                class="icon-btn icon-btn-danger"
                data-delete-modal="#modalDelete"
                data-delete-id="<?= e((string) $catId) ?>"
                data-delete-name="<?= e($category['name']) ?>"<?= $deleteNote !== '' ? ' data-delete-note="' . e($deleteNote) . '"' : '' ?>
                aria-label="Hapus <?= e($category['name']) ?>"
                title="Hapus"
              >
                <i class="bi bi-trash3" aria-hidden="true"></i>
              </button>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <div class="empty-state">
      <span class="empty-icon">
        <i class="bi <?= $q !== '' ? 'bi-search' : 'bi-tags' ?>" aria-hidden="true"></i>
      </span>
      <?php if ($q !== ''): ?>
        <h2>Kategori tidak ditemukan</h2>
        <p>Tidak ada kategori yang cocok dengan “<?= e($q) ?>”. Coba kata kunci lain atau hapus pencarian.</p>
        <a href="categories.php" class="btn-pastel">
          <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i> Hapus pencarian
        </a>
      <?php else: ?>
        <h2>Belum ada kategori</h2>
        <p>Tambahkan kategori pertama untuk mengelompokkan barang inventaris pecelLele.</p>
        <button
          type="button"
          class="btn-primary-pastel"
          data-bs-toggle="modal"
          data-bs-target="#modalCategory"
          data-modal-mode="create"
          data-create-title="Tambah Kategori"
          data-create-desc="Buat kategori baru untuk mengelompokkan barang inventaris."
          data-create-submit="Simpan Kategori"
        >
          <i class="bi bi-plus-lg" aria-hidden="true"></i> Tambah Kategori
        </button>
      <?php endif; ?>
    </div>
  <?php endif; ?>
</section>

<!-- ================= MODAL TAMBAH / UBAH KATEGORI ================= -->
<div
  class="modal fade"
  id="modalCategory"
  tabindex="-1"
  aria-labelledby="modalCategoryTitle"
  aria-describedby="modalCategoryDesc"<?= $reopenModal ? ' data-reopen="true"' : '' ?>
>
  <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content">
      <form method="post" action="categories.php" id="formCategory" data-validate="true" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="<?= e($modalMode) ?>">
        <input type="hidden" name="id" value="<?= e($formData['id']) ?>">

        <div class="modal-header">
          <span class="modal-icon tone-mint"><i class="bi bi-tags" aria-hidden="true"></i></span>
          <div>
            <h2 id="modalCategoryTitle" data-modal-title><?= e($modalTitleText) ?></h2>
            <p id="modalCategoryDesc" data-modal-desc><?= e($modalDescText) ?></p>
          </div>
          <button type="button" class="btn-close-pastel" data-bs-dismiss="modal" aria-label="Tutup dialog">
            <i class="bi bi-x-lg" aria-hidden="true"></i>
          </button>
        </div>

        <div class="modal-body">
          <div class="error-summary" data-error-summary role="alert" tabindex="-1"<?= empty($formErrors) ? ' hidden' : '' ?>>
            <strong>Ada kolom yang perlu diperbaiki</strong>
            <ul data-error-summary-list>
              <?php foreach ($formErrors as $fieldKey => $errMsg): ?>
                <?php $targetId = $fieldIdMap[$fieldKey] ?? 'categoryName'; ?>
                <li><a href="#<?= e($targetId) ?>" data-field="<?= e($targetId) ?>"><?= e($errMsg) ?></a></li>
              <?php endforeach; ?>
            </ul>
          </div>

          <p class="form-note"><span class="req" aria-hidden="true">*</span> Wajib diisi</p>

          <div class="row g-3">
            <div class="col-12">
              <label class="form-label" for="categoryName">Nama kategori <span class="req" aria-hidden="true">*</span></label>
              <input
                type="text"
                class="form-control-pastel"
                id="categoryName"
                name="name"
                value="<?= e($formData['name']) ?>"
                minlength="2"
                maxlength="80"
                autocomplete="off"
                placeholder="Contoh: Bahan Pokok"
                aria-describedby="categoryName-error"
                data-validate-field
                data-label="Nama kategori"
                required<?= isset($formErrors['name']) ? ' aria-invalid="true"' : '' ?>
              >
              <p class="field-error" id="categoryName-error"<?= isset($formErrors['name']) ? '' : ' hidden' ?>>
                <i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i>
                <span><?= isset($formErrors['name']) ? e($formErrors['name']) : '' ?></span>
              </p>
            </div>

            <div class="col-12">
              <label class="form-label" for="categoryDescription">Deskripsi <span class="optional-tag">(opsional)</span></label>
              <textarea
                class="form-control-pastel"
                id="categoryDescription"
                name="description"
                rows="3"
                maxlength="255"
                placeholder="Penjelasan singkat tentang jenis barang dalam kategori ini."
                aria-describedby="categoryDescription-error"<?= isset($formErrors['description']) ? ' aria-invalid="true"' : '' ?>
              ><?= e($formData['description']) ?></textarea>
              <p class="field-error" id="categoryDescription-error"<?= isset($formErrors['description']) ? '' : ' hidden' ?>>
                <i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i>
                <span><?= isset($formErrors['description']) ? e($formErrors['description']) : '' ?></span>
              </p>
            </div>
          </div>
        </div>

        <div class="modal-footer">
          <button type="button" class="btn-soft" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn-primary-pastel">
            <i class="bi bi-check2" aria-hidden="true"></i>
            <span data-modal-submit><?= e($modalSubmitText) ?></span>
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- ================= MODAL KONFIRMASI HAPUS KATEGORI ================= -->
<div class="modal fade" id="modalDelete" tabindex="-1" aria-labelledby="modalDeleteTitle" aria-describedby="modalDeleteDesc">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form method="post" action="categories.php">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="id" value="" data-delete-id-input>

        <div class="modal-header">
          <span class="modal-icon is-danger"><i class="bi bi-trash3" aria-hidden="true"></i></span>
          <div>
            <h2 id="modalDeleteTitle">Hapus Kategori</h2>
            <p id="modalDeleteDesc">Tindakan ini tidak dapat dibatalkan.</p>
          </div>
          <button type="button" class="btn-close-pastel" data-bs-dismiss="modal" aria-label="Tutup dialog">
            <i class="bi bi-x-lg" aria-hidden="true"></i>
          </button>
        </div>

        <div class="modal-body">
          <p>
            Apakah Anda yakin ingin menghapus kategori <strong data-delete-name-display></strong>?
          </p>
          <p class="delete-note" data-delete-note-display hidden></p>
        </div>

        <div class="modal-footer">
          <button type="button" class="btn-soft" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn-danger-pastel">
            <i class="bi bi-trash3" aria-hidden="true"></i> Hapus Kategori
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
