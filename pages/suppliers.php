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
    'id'      => '',
    'name'    => '',
    'phone'   => '',
    'address' => '',
];

$fieldIdMap = [
    'name'    => 'supplierName',
    'phone'   => 'supplierPhone',
    'address' => 'supplierAddress',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        set_flash('Sesi formulir tidak valid. Silakan coba lagi.', 'danger');
        redirect('suppliers.php');
    }

    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'delete') {
        $deleteId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if (!$deleteId || $deleteId <= 0) {
            set_flash('Data supplier tidak valid.', 'danger');
            redirect('suppliers.php');
        }

        $findStmt = $pdo->prepare('SELECT id, name FROM suppliers WHERE id = :id LIMIT 1');
        $findStmt->execute([':id' => $deleteId]);
        $existing = $findStmt->fetch();

        if (!$existing) {
            set_flash('Supplier tidak ditemukan.', 'danger');
            redirect('suppliers.php');
        }

        // Foreign key on items.supplier_id is ON DELETE SET NULL
        $delStmt = $pdo->prepare('DELETE FROM suppliers WHERE id = :id');
        $delStmt->execute([':id' => $deleteId]);

        set_flash('Supplier "' . $existing['name'] . '" berhasil dihapus.', 'success');
        redirect('suppliers.php');
    }

    if ($action === 'create' || $action === 'update') {
        $modalMode = $action;
        $formData = [
            'id'      => trim((string) ($_POST['id'] ?? '')),
            'name'    => trim((string) ($_POST['name'] ?? '')),
            'phone'   => trim((string) ($_POST['phone'] ?? '')),
            'address' => trim((string) ($_POST['address'] ?? '')),
        ];

        $updateId = null;
        if ($action === 'update') {
            $updateId = filter_var($formData['id'], FILTER_VALIDATE_INT);
            if (!$updateId || $updateId <= 0) {
                set_flash('Data supplier yang akan diubah tidak valid.', 'danger');
                redirect('suppliers.php');
            }
            $existsStmt = $pdo->prepare('SELECT id FROM suppliers WHERE id = :id LIMIT 1');
            $existsStmt->execute([':id' => $updateId]);
            if (!$existsStmt->fetch()) {
                set_flash('Supplier tidak ditemukan.', 'danger');
                redirect('suppliers.php');
            }
        }

        // Validate name (required, 2..100 chars, unique)
        $nameLen = mb_strlen($formData['name'], 'UTF-8');
        if ($formData['name'] === '') {
            $formErrors['name'] = 'Nama supplier wajib diisi.';
        } elseif ($nameLen < 2) {
            $formErrors['name'] = 'Nama supplier minimal 2 karakter.';
        } elseif ($nameLen > 100) {
            $formErrors['name'] = 'Nama supplier maksimal 100 karakter.';
        } else {
            if ($action === 'create') {
                $dupStmt = $pdo->prepare('SELECT id FROM suppliers WHERE name = :name LIMIT 1');
                $dupStmt->execute([':name' => $formData['name']]);
            } else {
                $dupStmt = $pdo->prepare('SELECT id FROM suppliers WHERE name = :name AND id <> :id LIMIT 1');
                $dupStmt->execute([
                    ':name' => $formData['name'],
                    ':id'   => $updateId,
                ]);
            }
            if ($dupStmt->fetch()) {
                $formErrors['name'] = 'Nama supplier sudah terdaftar. Gunakan nama lain.';
            }
        }

        // Validate phone (optional, max 30 chars)
        if (mb_strlen($formData['phone'], 'UTF-8') > 30) {
            $formErrors['phone'] = 'Nomor telepon maksimal 30 karakter.';
        }

        // Validate address (optional, max 255 chars)
        if (mb_strlen($formData['address'], 'UTF-8') > 255) {
            $formErrors['address'] = 'Alamat maksimal 255 karakter.';
        }

        if (empty($formErrors)) {
            $phoneVal   = $formData['phone'] !== '' ? $formData['phone'] : null;
            $addressVal = $formData['address'] !== '' ? $formData['address'] : null;

            try {
                if ($action === 'create') {
                    $insertStmt = $pdo->prepare(
                        'INSERT INTO suppliers (name, phone, address) VALUES (:name, :phone, :address)'
                    );
                    $insertStmt->execute([
                        ':name'    => $formData['name'],
                        ':phone'   => $phoneVal,
                        ':address' => $addressVal,
                    ]);
                    set_flash('Supplier "' . $formData['name'] . '" berhasil ditambahkan.', 'success');
                } else {
                    $updateStmt = $pdo->prepare(
                        'UPDATE suppliers SET name = :name, phone = :phone, address = :address WHERE id = :id'
                    );
                    $updateStmt->execute([
                        ':name'    => $formData['name'],
                        ':phone'   => $phoneVal,
                        ':address' => $addressVal,
                        ':id'      => $updateId,
                    ]);
                    set_flash('Supplier "' . $formData['name'] . '" berhasil diperbarui.', 'success');
                }

                redirect('suppliers.php');
            } catch (PDOException $e) {
                if ((string) $e->getCode() === '23000') {
                    $formErrors['name'] = 'Nama supplier sudah terdaftar. Gunakan nama lain.';
                } else {
                    throw $e;
                }
            }
        }

        $reopenModal = true;
    } else {
        set_flash('Aksi tidak dikenali.', 'danger');
        redirect('suppliers.php');
    }
}

// Search query
$q        = trim((string) ($_GET['q'] ?? ''));
$whereSql = '';
$likeTerm = '';
if ($q !== '') {
    $whereSql = "WHERE s.name LIKE :q1 OR COALESCE(s.phone, '') LIKE :q2 OR COALESCE(s.address, '') LIKE :q3";
    $likeTerm = '%' . $q . '%';
}

$listSql = "SELECT s.id, s.name, s.phone, s.address,
                   COUNT(i.id) AS item_count,
                   GROUP_CONCAT(i.name ORDER BY i.name ASC SEPARATOR ', ') AS item_names
            FROM suppliers s
            LEFT JOIN items i ON i.supplier_id = s.id
            $whereSql
            GROUP BY s.id, s.name, s.phone, s.address
            ORDER BY s.name ASC";
$listStmt = $pdo->prepare($listSql);
if ($q !== '') {
    $listStmt->bindValue(':q1', $likeTerm, PDO::PARAM_STR);
    $listStmt->bindValue(':q2', $likeTerm, PDO::PARAM_STR);
    $listStmt->bindValue(':q3', $likeTerm, PDO::PARAM_STR);
}
$listStmt->execute();
$suppliers      = $listStmt->fetchAll();
$totalSuppliers = count($suppliers);

$supplierTones = ['tone-lavender', 'tone-mint', 'tone-peach', 'tone-butter', 'tone-sky'];

$isUpdateMode    = $modalMode === 'update';
$modalTitleText  = $isUpdateMode ? 'Ubah Supplier' : 'Tambah Supplier';
$modalDescText   = $isUpdateMode
    ? 'Perbarui data supplier. Kolom bertanda * wajib diisi.'
    : 'Tambahkan pemasok baru untuk bahan dan perlengkapan pecelLele.';
$modalSubmitText = $isUpdateMode ? 'Simpan Perubahan' : 'Simpan Supplier';

$pageTitle = 'Supplier — pecelLele Inventaris';
$activeNav = 'suppliers';

require_once __DIR__ . '/../includes/header.php';
?>

<section class="view" aria-labelledby="suppliersTitle">
  <div class="page-head">
    <div>
      <span class="section-eyebrow plain">Mitra</span>
      <h1 id="suppliersTitle">Supplier</h1>
      <p class="lead-text">Daftar pemasok yang menyuplai bahan dan perlengkapan pecelLele.</p>
    </div>
    <div class="page-head-actions">
      <button
        type="button"
        class="btn-primary-pastel"
        data-bs-toggle="modal"
        data-bs-target="#modalSupplier"
        data-modal-mode="create"
        data-create-title="Tambah Supplier"
        data-create-desc="Tambahkan pemasok baru untuk bahan dan perlengkapan pecelLele."
        data-create-submit="Simpan Supplier"
      >
        <i class="bi bi-plus-lg" aria-hidden="true"></i> Tambah Supplier
      </button>
    </div>
  </div>

  <div class="toolbar">
    <form method="get" action="suppliers.php" class="search-group" role="search">
      <label class="field-label" for="searchSupplier">Cari supplier</label>
      <div class="search-field">
        <i class="bi bi-search search-icon" aria-hidden="true"></i>
        <input
          type="search"
          id="searchSupplier"
          name="q"
          value="<?= e($q) ?>"
          data-search-input
          placeholder="Nama, telepon, atau alamat..."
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
      <i class="bi bi-truck" aria-hidden="true"></i>
      <span><?= e(format_number($totalSuppliers)) ?> supplier</span>
    </span>
  </div>

  <?php if ($totalSuppliers > 0): ?>
    <div class="card-grid">
      <?php foreach ($suppliers as $supplier): ?>
        <?php
          $supId      = (int) $supplier['id'];
          $itemCount  = (int) $supplier['item_count'];
          $toneClass  = $supplierTones[abs($supId) % count($supplierTones)];
          $recordJson = json_encode([
              'id'      => (string) $supId,
              'name'    => (string) $supplier['name'],
              'phone'   => $supplier['phone'] !== null ? (string) $supplier['phone'] : '',
              'address' => $supplier['address'] !== null ? (string) $supplier['address'] : '',
          ], JSON_UNESCAPED_UNICODE);
          $deleteNote = $itemCount > 0
              ? 'Terdapat ' . format_number($itemCount) . ' barang yang terhubung dengan supplier ini. Setelah dihapus, barang tersebut akan menjadi "Tanpa supplier".'
              : 'Barang yang terhubung dengan supplier ini (jika ada) akan menjadi "Tanpa supplier".';
        ?>
        <article class="info-card">
          <div class="info-card-head">
            <span class="icon-tile <?= e($toneClass) ?>">
              <i class="bi bi-shop" aria-hidden="true"></i>
            </span>
          </div>
          <div>
            <h2><?= e($supplier['name']) ?></h2>
            <p class="info-meta"><?= e(format_number($itemCount)) ?> jenis barang</p>
          </div>
          <?php if (($supplier['phone'] !== null && $supplier['phone'] !== '') || ($supplier['address'] !== null && $supplier['address'] !== '')): ?>
            <div class="info-details">
              <?php if ($supplier['phone'] !== null && $supplier['phone'] !== ''): ?>
                <div class="info-detail">
                  <i class="bi bi-telephone" aria-hidden="true"></i>
                  <span><?= e($supplier['phone']) ?></span>
                </div>
              <?php endif; ?>
              <?php if ($supplier['address'] !== null && $supplier['address'] !== ''): ?>
                <div class="info-detail">
                  <i class="bi bi-geo-alt" aria-hidden="true"></i>
                  <span><?= e($supplier['address']) ?></span>
                </div>
              <?php endif; ?>
            </div>
          <?php endif; ?>
          <?php if ($supplier['item_names'] !== null && $supplier['item_names'] !== ''): ?>
            <p class="info-items"><?= e($supplier['item_names']) ?></p>
          <?php endif; ?>
          <div class="info-card-footer">
            <div class="info-card-actions">
              <button
                type="button"
                class="icon-btn"
                data-modal-mode="edit"
                data-bs-target="#modalSupplier"
                data-record="<?= e($recordJson ?: '{}') ?>"
                data-edit-title="Ubah Supplier"
                data-edit-desc="Perbarui data supplier. Kolom bertanda * wajib diisi."
                data-edit-submit="Simpan Perubahan"
                aria-label="Ubah <?= e($supplier['name']) ?>"
                title="Ubah"
              >
                <i class="bi bi-pencil-fill" aria-hidden="true"></i>
              </button>
              <button
                type="button"
                class="icon-btn icon-btn-danger"
                data-delete-modal="#modalDelete"
                data-delete-id="<?= e((string) $supId) ?>"
                data-delete-name="<?= e($supplier['name']) ?>"
                data-delete-note="<?= e($deleteNote) ?>"
                aria-label="Hapus <?= e($supplier['name']) ?>"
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
        <i class="bi <?= $q !== '' ? 'bi-search' : 'bi-truck' ?>" aria-hidden="true"></i>
      </span>
      <?php if ($q !== ''): ?>
        <h2>Supplier tidak ditemukan</h2>
        <p>Tidak ada supplier yang cocok dengan “<?= e($q) ?>”. Coba kata kunci lain atau hapus pencarian.</p>
        <a href="suppliers.php" class="btn-pastel">
          <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i> Hapus pencarian
        </a>
      <?php else: ?>
        <h2>Belum ada supplier</h2>
        <p>Tambahkan pemasok pertama untuk mencatat mitra pengadaan bahan pecelLele.</p>
        <button
          type="button"
          class="btn-primary-pastel"
          data-bs-toggle="modal"
          data-bs-target="#modalSupplier"
          data-modal-mode="create"
          data-create-title="Tambah Supplier"
          data-create-desc="Tambahkan pemasok baru untuk bahan dan perlengkapan pecelLele."
          data-create-submit="Simpan Supplier"
        >
          <i class="bi bi-plus-lg" aria-hidden="true"></i> Tambah Supplier
        </button>
      <?php endif; ?>
    </div>
  <?php endif; ?>
</section>

<!-- ================= MODAL TAMBAH / UBAH SUPPLIER ================= -->
<div
  class="modal fade"
  id="modalSupplier"
  tabindex="-1"
  aria-labelledby="modalSupplierTitle"
  aria-describedby="modalSupplierDesc"<?= $reopenModal ? ' data-reopen="true"' : '' ?>
>
  <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content">
      <form method="post" action="suppliers.php" id="formSupplier" data-validate="true" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="<?= e($modalMode) ?>">
        <input type="hidden" name="id" value="<?= e($formData['id']) ?>">

        <div class="modal-header">
          <span class="modal-icon tone-butter"><i class="bi bi-truck" aria-hidden="true"></i></span>
          <div>
            <h2 id="modalSupplierTitle" data-modal-title><?= e($modalTitleText) ?></h2>
            <p id="modalSupplierDesc" data-modal-desc><?= e($modalDescText) ?></p>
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
                <?php $targetId = $fieldIdMap[$fieldKey] ?? 'supplierName'; ?>
                <li><a href="#<?= e($targetId) ?>" data-field="<?= e($targetId) ?>"><?= e($errMsg) ?></a></li>
              <?php endforeach; ?>
            </ul>
          </div>

          <p class="form-note"><span class="req" aria-hidden="true">*</span> Wajib diisi</p>

          <div class="row g-3">
            <div class="col-12">
              <label class="form-label" for="supplierName">Nama supplier <span class="req" aria-hidden="true">*</span></label>
              <input
                type="text"
                class="form-control-pastel"
                id="supplierName"
                name="name"
                value="<?= e($formData['name']) ?>"
                minlength="2"
                maxlength="100"
                autocomplete="off"
                placeholder="Contoh: UD Lele Jaya"
                aria-describedby="supplierName-error"
                data-validate-field
                data-label="Nama supplier"
                required<?= isset($formErrors['name']) ? ' aria-invalid="true"' : '' ?>
              >
              <p class="field-error" id="supplierName-error"<?= isset($formErrors['name']) ? '' : ' hidden' ?>>
                <i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i>
                <span><?= isset($formErrors['name']) ? e($formErrors['name']) : '' ?></span>
              </p>
            </div>

            <div class="col-12">
              <label class="form-label" for="supplierPhone">Nomor telepon <span class="optional-tag">(opsional)</span></label>
              <input
                type="tel"
                class="form-control-pastel"
                id="supplierPhone"
                name="phone"
                value="<?= e($formData['phone']) ?>"
                maxlength="30"
                inputmode="tel"
                autocomplete="off"
                placeholder="Contoh: 0812-3456-7890"
                aria-describedby="supplierPhone-error"<?= isset($formErrors['phone']) ? ' aria-invalid="true"' : '' ?>
              >
              <p class="field-error" id="supplierPhone-error"<?= isset($formErrors['phone']) ? '' : ' hidden' ?>>
                <i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i>
                <span><?= isset($formErrors['phone']) ? e($formErrors['phone']) : '' ?></span>
              </p>
            </div>

            <div class="col-12">
              <label class="form-label" for="supplierAddress">Alamat <span class="optional-tag">(opsional)</span></label>
              <textarea
                class="form-control-pastel"
                id="supplierAddress"
                name="address"
                rows="3"
                maxlength="255"
                placeholder="Alamat lengkap atau lokasi pasar pemasok."
                aria-describedby="supplierAddress-error"<?= isset($formErrors['address']) ? ' aria-invalid="true"' : '' ?>
              ><?= e($formData['address']) ?></textarea>
              <p class="field-error" id="supplierAddress-error"<?= isset($formErrors['address']) ? '' : ' hidden' ?>>
                <i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i>
                <span><?= isset($formErrors['address']) ? e($formErrors['address']) : '' ?></span>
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

<!-- ================= MODAL KONFIRMASI HAPUS SUPPLIER ================= -->
<div class="modal fade" id="modalDelete" tabindex="-1" aria-labelledby="modalDeleteTitle" aria-describedby="modalDeleteDesc">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form method="post" action="suppliers.php">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="id" value="" data-delete-id-input>

        <div class="modal-header">
          <span class="modal-icon is-danger"><i class="bi bi-trash3" aria-hidden="true"></i></span>
          <div>
            <h2 id="modalDeleteTitle">Hapus Supplier</h2>
            <p id="modalDeleteDesc">Tindakan ini tidak dapat dibatalkan.</p>
          </div>
          <button type="button" class="btn-close-pastel" data-bs-dismiss="modal" aria-label="Tutup dialog">
            <i class="bi bi-x-lg" aria-hidden="true"></i>
          </button>
        </div>

        <div class="modal-body">
          <p>
            Apakah Anda yakin ingin menghapus supplier <strong data-delete-name-display></strong>?
          </p>
          <p class="delete-note" data-delete-note-display>
            Barang yang terhubung dengan supplier ini akan menjadi "Tanpa supplier".
          </p>
        </div>

        <div class="modal-footer">
          <button type="button" class="btn-soft" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn-danger-pastel">
            <i class="bi bi-trash3" aria-hidden="true"></i> Hapus Supplier
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
