<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/flash.php';
require_once __DIR__ . '/../includes/helpers.php';

require_admin();

$pdo = get_db();

const PAGE_SIZE = 8;

// Fetch categories and suppliers for modal select dropdowns
$catListStmt = $pdo->prepare('SELECT id, name FROM categories ORDER BY name ASC');
$catListStmt->execute();
$categories = $catListStmt->fetchAll();

$supListStmt = $pdo->prepare('SELECT id, name FROM suppliers ORDER BY name ASC');
$supListStmt->execute();
$suppliers = $supListStmt->fetchAll();

$formErrors  = [];
$reopenModal = false;
$modalMode   = 'create';
$formData    = [
    'id'          => '',
    'name'        => '',
    'category_id' => '',
    'supplier_id' => '',
    'stock'       => '',
    'unit'        => '',
    'price'       => '',
    'description' => '',
];

$fieldIdMap = [
    'name'        => 'itemName',
    'category_id' => 'itemCategory',
    'supplier_id' => 'itemSupplier',
    'stock'       => 'itemStock',
    'unit'        => 'itemUnit',
    'price'       => 'itemPrice',
    'description' => 'itemDescription',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        set_flash('Sesi formulir tidak valid. Silakan coba lagi.', 'danger');
        redirect('items.php');
    }

    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'delete') {
        $deleteId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if (!$deleteId || $deleteId <= 0) {
            set_flash('Data barang tidak valid.', 'danger');
            redirect('items.php');
        }

        $findStmt = $pdo->prepare('SELECT id, name FROM items WHERE id = :id LIMIT 1');
        $findStmt->execute([':id' => $deleteId]);
        $existing = $findStmt->fetch();

        if (!$existing) {
            set_flash('Barang tidak ditemukan.', 'danger');
            redirect('items.php');
        }

        $delStmt = $pdo->prepare('DELETE FROM items WHERE id = :id');
        $delStmt->execute([':id' => $deleteId]);

        set_flash('Barang "' . $existing['name'] . '" berhasil dihapus.', 'success');
        redirect('items.php');
    }

    if ($action === 'create' || $action === 'update') {
        $modalMode = $action;
        $formData = [
            'id'          => trim((string) ($_POST['id'] ?? '')),
            'name'        => trim((string) ($_POST['name'] ?? '')),
            'category_id' => trim((string) ($_POST['category_id'] ?? '')),
            'supplier_id' => trim((string) ($_POST['supplier_id'] ?? '')),
            'stock'       => trim((string) ($_POST['stock'] ?? '')),
            'unit'        => trim((string) ($_POST['unit'] ?? '')),
            'price'       => trim((string) ($_POST['price'] ?? '')),
            'description' => trim((string) ($_POST['description'] ?? '')),
        ];

        $updateId = null;
        if ($action === 'update') {
            $updateId = filter_var($formData['id'], FILTER_VALIDATE_INT);
            if (!$updateId || $updateId <= 0) {
                set_flash('Data barang yang akan diubah tidak valid.', 'danger');
                redirect('items.php');
            }
            $existsStmt = $pdo->prepare('SELECT id FROM items WHERE id = :id LIMIT 1');
            $existsStmt->execute([':id' => $updateId]);
            if (!$existsStmt->fetch()) {
                set_flash('Barang tidak ditemukan.', 'danger');
                redirect('items.php');
            }
        }

        // Validate name (required, 2..100 chars)
        $nameLen = mb_strlen($formData['name'], 'UTF-8');
        if ($formData['name'] === '') {
            $formErrors['name'] = 'Nama barang wajib diisi.';
        } elseif ($nameLen < 2) {
            $formErrors['name'] = 'Nama barang minimal 2 karakter.';
        } elseif ($nameLen > 100) {
            $formErrors['name'] = 'Nama barang maksimal 100 karakter.';
        }

        // Validate category_id (required, exists in categories)
        $categoryIdVal = null;
        if ($formData['category_id'] === '') {
            $formErrors['category_id'] = 'Pilih kategori barang.';
        } else {
            $parsedCategoryId = filter_var($formData['category_id'], FILTER_VALIDATE_INT);
            if (!$parsedCategoryId || $parsedCategoryId <= 0) {
                $formErrors['category_id'] = 'Kategori yang dipilih tidak valid.';
            } else {
                $catCheck = $pdo->prepare('SELECT id FROM categories WHERE id = :id LIMIT 1');
                $catCheck->execute([':id' => $parsedCategoryId]);
                if (!$catCheck->fetch()) {
                    $formErrors['category_id'] = 'Kategori yang dipilih tidak ditemukan.';
                } else {
                    $categoryIdVal = (int) $parsedCategoryId;
                }
            }
        }

        // Validate supplier_id (optional; if non-empty must exist in suppliers)
        $supplierIdVal = null;
        if ($formData['supplier_id'] !== '') {
            $parsedSupplierId = filter_var($formData['supplier_id'], FILTER_VALIDATE_INT);
            if (!$parsedSupplierId || $parsedSupplierId <= 0) {
                $formErrors['supplier_id'] = 'Supplier yang dipilih tidak valid.';
            } else {
                $supCheck = $pdo->prepare('SELECT id FROM suppliers WHERE id = :id LIMIT 1');
                $supCheck->execute([':id' => $parsedSupplierId]);
                if (!$supCheck->fetch()) {
                    $formErrors['supplier_id'] = 'Supplier yang dipilih tidak ditemukan.';
                } else {
                    $supplierIdVal = (int) $parsedSupplierId;
                }
            }
        }

        // Validate stock (required integer >= 0)
        $stockVal = 0;
        if ($formData['stock'] === '') {
            $formErrors['stock'] = 'Stok wajib diisi.';
        } elseif (!preg_match('/^\d+$/', $formData['stock']) || (int) $formData['stock'] > 4294967295) {
            $formErrors['stock'] = 'Stok harus berupa angka bulat 0 atau lebih.';
        } else {
            $stockVal = (int) $formData['stock'];
        }

        // Validate unit (required, in ALLOWED_UNITS)
        if ($formData['unit'] === '') {
            $formErrors['unit'] = 'Pilih satuan barang.';
        } elseif (!in_array($formData['unit'], ALLOWED_UNITS, true)) {
            $formErrors['unit'] = 'Satuan barang tidak valid.';
        }

        // Validate price (required integer >= 0, DECIMAL(12,0))
        if ($formData['price'] === '') {
            $formErrors['price'] = 'Harga satuan wajib diisi.';
        } elseif (!preg_match('/^\d+$/', $formData['price']) || strlen($formData['price']) > 12) {
            $formErrors['price'] = 'Harga satuan harus berupa angka bulat 0 atau lebih (maks. 12 digit).';
        }

        // Validate description (optional, max 300 chars)
        if (mb_strlen($formData['description'], 'UTF-8') > 300) {
            $formErrors['description'] = 'Deskripsi maksimal 300 karakter.';
        }

        if (empty($formErrors)) {
            $descriptionVal = $formData['description'] !== '' ? $formData['description'] : null;

            if ($action === 'create') {
                $insertStmt = $pdo->prepare(
                    'INSERT INTO items (name, category_id, supplier_id, stock, unit, price, description)
                     VALUES (:name, :category_id, :supplier_id, :stock, :unit, :price, :description)'
                );
                $insertStmt->execute([
                    ':name'        => $formData['name'],
                    ':category_id' => $categoryIdVal,
                    ':supplier_id' => $supplierIdVal,
                    ':stock'       => $stockVal,
                    ':unit'        => $formData['unit'],
                    ':price'       => $formData['price'],
                    ':description' => $descriptionVal,
                ]);

                set_flash('Barang "' . $formData['name'] . '" berhasil ditambahkan.', 'success');
                redirect('items.php');
            } else {
                $updateStmt = $pdo->prepare(
                    'UPDATE items
                     SET name = :name,
                         category_id = :category_id,
                         supplier_id = :supplier_id,
                         stock = :stock,
                         unit = :unit,
                         price = :price,
                         description = :description
                     WHERE id = :id'
                );
                $updateStmt->execute([
                    ':name'        => $formData['name'],
                    ':category_id' => $categoryIdVal,
                    ':supplier_id' => $supplierIdVal,
                    ':stock'       => $stockVal,
                    ':unit'        => $formData['unit'],
                    ':price'       => $formData['price'],
                    ':description' => $descriptionVal,
                    ':id'          => $updateId,
                ]);

                set_flash('Barang "' . $formData['name'] . '" berhasil diperbarui.', 'success');
                redirect('items.php');
            }
        }

        $reopenModal = true;
    } else {
        set_flash('Aksi tidak dikenali.', 'danger');
        redirect('items.php');
    }
}

// Search & pagination
$q    = trim((string) ($_GET['q'] ?? ''));
$page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);
$page = ($page && $page > 0) ? $page : 1;

$whereSql = '';
$likeTerm = '';
if ($q !== '') {
    $whereSql = "WHERE i.name LIKE :q1 OR c.name LIKE :q2 OR COALESCE(s.name, '') LIKE :q3";
    $likeTerm = '%' . $q . '%';
}

$countSql = "SELECT COUNT(*)
             FROM items i
             INNER JOIN categories c ON c.id = i.category_id
             LEFT JOIN suppliers s ON s.id = i.supplier_id
             $whereSql";
$countStmt = $pdo->prepare($countSql);
if ($q !== '') {
    $countStmt->bindValue(':q1', $likeTerm, PDO::PARAM_STR);
    $countStmt->bindValue(':q2', $likeTerm, PDO::PARAM_STR);
    $countStmt->bindValue(':q3', $likeTerm, PDO::PARAM_STR);
}
$countStmt->execute();
$totalItems = (int) $countStmt->fetchColumn();

$totalPages = max(1, (int) ceil($totalItems / PAGE_SIZE));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * PAGE_SIZE;

$listSql = "SELECT i.id, i.name, i.category_id, i.supplier_id, i.stock, i.unit, i.price, i.description,
                   c.name AS category_name,
                   s.name AS supplier_name
            FROM items i
            INNER JOIN categories c ON c.id = i.category_id
            LEFT JOIN suppliers s ON s.id = i.supplier_id
            $whereSql
            ORDER BY i.id DESC
            LIMIT :limit OFFSET :offset";
$listStmt = $pdo->prepare($listSql);
if ($q !== '') {
    $listStmt->bindValue(':q1', $likeTerm, PDO::PARAM_STR);
    $listStmt->bindValue(':q2', $likeTerm, PDO::PARAM_STR);
    $listStmt->bindValue(':q3', $likeTerm, PDO::PARAM_STR);
}
$listStmt->bindValue(':limit', PAGE_SIZE, PDO::PARAM_INT);
$listStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$listStmt->execute();
$items = $listStmt->fetchAll();

$startRow = $totalItems > 0 ? $offset + 1 : 0;
$endRow   = min($offset + PAGE_SIZE, $totalItems);

$buildPageUrl = static function (int $targetPage) use ($q): string {
    $params = [];
    if ($q !== '') {
        $params['q'] = $q;
    }
    if ($targetPage > 1) {
        $params['page'] = $targetPage;
    }
    return 'items.php' . (!empty($params) ? '?' . http_build_query($params) : '');
};

$isUpdateMode    = $modalMode === 'update';
$modalTitleText  = $isUpdateMode ? 'Ubah Barang' : 'Tambah Barang';
$modalDescText   = $isUpdateMode
    ? 'Perbarui data barang. Kolom bertanda * wajib diisi.'
    : 'Isi data barang baru. Kolom bertanda * wajib diisi.';
$modalSubmitText = $isUpdateMode ? 'Simpan Perubahan' : 'Simpan Barang';

$pageTitle = 'Barang — pecelLele Inventaris';
$activeNav = 'items';

require_once __DIR__ . '/../includes/header.php';
?>

<section class="view" aria-labelledby="itemsTitle">
  <div class="page-head">
    <div>
      <span class="section-eyebrow plain">Inventaris</span>
      <h1 id="itemsTitle">Barang</h1>
      <p class="lead-text">Cari, periksa, dan kelola barang yang tersimpan di gudang pecelLele.</p>
    </div>
    <div class="page-head-actions">
      <button
        type="button"
        class="btn-primary-pastel"
        data-bs-toggle="modal"
        data-bs-target="#modalItem"
        data-modal-mode="create"
        data-create-title="Tambah Barang"
        data-create-desc="Isi data barang baru. Kolom bertanda * wajib diisi."
        data-create-submit="Simpan Barang"
      >
        <i class="bi bi-plus-lg" aria-hidden="true"></i> Tambah Barang
      </button>
    </div>
  </div>

  <div class="toolbar">
    <form method="get" action="items.php" class="search-group" role="search">
      <label class="field-label" for="searchItem">Cari barang</label>
      <div class="search-field">
        <i class="bi bi-search search-icon" aria-hidden="true"></i>
        <input
          type="search"
          id="searchItem"
          name="q"
          value="<?= e($q) ?>"
          data-search-input
          placeholder="Nama, kategori, atau supplier..."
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
      <i class="bi bi-box-seam" aria-hidden="true"></i>
      <span><?= e(format_number($totalItems)) ?> barang</span>
    </span>
  </div>

  <?php if ($totalItems > 0): ?>
    <div class="table-card">
      <div class="table-wrap">
        <table class="table-inventaris" aria-describedby="itemsInfo">
          <caption class="visually-hidden">Daftar barang inventaris pecelLele</caption>
          <thead>
            <tr>
              <th scope="col">Nama</th>
              <th scope="col">Kategori</th>
              <th scope="col">Supplier</th>
              <th scope="col">Stok</th>
              <th scope="col">Satuan</th>
              <th scope="col" class="col-harga">Harga</th>
              <th scope="col" class="col-aksi">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($items as $item): ?>
              <?php
                $recordPayload = json_encode([
                    'id'          => (string) $item['id'],
                    'name'        => (string) $item['name'],
                    'category_id' => (string) $item['category_id'],
                    'supplier_id' => $item['supplier_id'] !== null ? (string) $item['supplier_id'] : '',
                    'stock'       => (string) $item['stock'],
                    'unit'        => (string) $item['unit'],
                    'price'       => (string) ((int) $item['price']),
                    'description' => $item['description'] !== null ? (string) $item['description'] : '',
                ], JSON_UNESCAPED_UNICODE);
              ?>
              <tr>
                <td class="cell-nama" data-label="Nama">
                  <span class="item-name"><?= e($item['name']) ?></span>
                </td>
                <td data-label="Kategori">
                  <span class="chip-kategori <?= e(category_chip_class((int) $item['category_id'])) ?>">
                    <?= e($item['category_name']) ?>
                  </span>
                </td>
                <td class="cell-supplier" data-label="Supplier">
                  <?php if ($item['supplier_name'] !== null && $item['supplier_name'] !== ''): ?>
                    <?= e($item['supplier_name']) ?>
                  <?php else: ?>
                    <span class="supplier-empty">Tanpa supplier</span>
                  <?php endif; ?>
                </td>
                <td class="cell-stok" data-label="Stok">
                  <span class="stok-cell">
                    <span class="stok-num"><?= e(format_number((int) $item['stock'])) ?></span><?= stock_status_badge((int) $item['stock']) ?>
                  </span>
                </td>
                <td data-label="Satuan"><?= e($item['unit']) ?></td>
                <td class="cell-harga" data-label="Harga">
                  <span class="money"><?= e(format_rupiah($item['price'])) ?></span>
                </td>
                <td class="cell-aksi" data-label="Aksi">
                  <div class="row-actions">
                    <button
                      type="button"
                      class="icon-btn"
                      data-modal-mode="edit"
                      data-bs-target="#modalItem"
                      data-record="<?= e($recordPayload ?: '{}') ?>"
                      data-edit-title="Ubah Barang"
                      data-edit-desc="Perbarui data barang. Kolom bertanda * wajib diisi."
                      data-edit-submit="Simpan Perubahan"
                      aria-label="Ubah <?= e($item['name']) ?>"
                      title="Ubah"
                    >
                      <i class="bi bi-pencil-fill" aria-hidden="true"></i>
                    </button>
                    <button
                      type="button"
                      class="icon-btn icon-btn-danger"
                      data-delete-modal="#modalDelete"
                      data-delete-id="<?= e((string) $item['id']) ?>"
                      data-delete-name="<?= e($item['name']) ?>"
                      aria-label="Hapus <?= e($item['name']) ?>"
                      title="Hapus"
                    >
                      <i class="bi bi-trash3" aria-hidden="true"></i>
                    </button>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <div class="table-footer">
        <p class="table-info" id="itemsInfo">
          Menampilkan <?= e(format_number($startRow)) ?>–<?= e(format_number($endRow)) ?> dari <?= e(format_number($totalItems)) ?> barang
        </p>
        <nav aria-label="Navigasi halaman barang">
          <div class="pagination-pills">
            <?php if ($page <= 1): ?>
              <button type="button" class="page-btn" disabled aria-label="Halaman sebelumnya">
                <i class="bi bi-chevron-left" aria-hidden="true"></i>
              </button>
            <?php else: ?>
              <a class="page-btn text-decoration-none" href="<?= e($buildPageUrl($page - 1)) ?>" aria-label="Halaman sebelumnya">
                <i class="bi bi-chevron-left" aria-hidden="true"></i>
              </a>
            <?php endif; ?>

            <?php for ($p = 1; $p <= $totalPages; $p++): ?>
              <a
                class="page-btn text-decoration-none"
                href="<?= e($buildPageUrl($p)) ?>"
                aria-label="Halaman <?= e((string) $p) ?>"<?= $p === $page ? ' aria-current="page"' : '' ?>
              >
                <?= e((string) $p) ?>
              </a>
            <?php endfor; ?>

            <?php if ($page >= $totalPages): ?>
              <button type="button" class="page-btn" disabled aria-label="Halaman berikutnya">
                <i class="bi bi-chevron-right" aria-hidden="true"></i>
              </button>
            <?php else: ?>
              <a class="page-btn text-decoration-none" href="<?= e($buildPageUrl($page + 1)) ?>" aria-label="Halaman berikutnya">
                <i class="bi bi-chevron-right" aria-hidden="true"></i>
              </a>
            <?php endif; ?>
          </div>
        </nav>
      </div>
    </div>
  <?php else: ?>
    <div class="empty-state">
      <span class="empty-icon">
        <i class="bi <?= $q !== '' ? 'bi-search' : 'bi-box-seam' ?>" aria-hidden="true"></i>
      </span>
      <?php if ($q !== ''): ?>
        <h2>Barang tidak ditemukan</h2>
        <p>Tidak ada barang yang cocok dengan “<?= e($q) ?>”. Coba kata kunci lain atau hapus pencarian.</p>
        <a href="items.php" class="btn-pastel">
          <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i> Hapus pencarian
        </a>
      <?php else: ?>
        <h2>Belum ada barang</h2>
        <p>Belum ada barang yang tercatat. Mulai dengan menambahkan barang pertama Anda.</p>
        <button
          type="button"
          class="btn-primary-pastel"
          data-bs-toggle="modal"
          data-bs-target="#modalItem"
          data-modal-mode="create"
          data-create-title="Tambah Barang"
          data-create-desc="Isi data barang baru. Kolom bertanda * wajib diisi."
          data-create-submit="Simpan Barang"
        >
          <i class="bi bi-plus-lg" aria-hidden="true"></i> Tambah Barang
        </button>
      <?php endif; ?>
    </div>
  <?php endif; ?>
</section>

<!-- ================= MODAL TAMBAH / UBAH BARANG ================= -->
<div
  class="modal fade"
  id="modalItem"
  tabindex="-1"
  aria-labelledby="modalItemTitle"
  aria-describedby="modalItemDesc"<?= $reopenModal ? ' data-reopen="true"' : '' ?>
>
  <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
    <div class="modal-content">
      <form method="post" action="items.php" id="formItem" data-validate="true" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="<?= e($modalMode) ?>">
        <input type="hidden" name="id" value="<?= e($formData['id']) ?>">

        <div class="modal-header">
          <span class="modal-icon"><i class="bi bi-box-seam" aria-hidden="true"></i></span>
          <div>
            <h2 id="modalItemTitle" data-modal-title><?= e($modalTitleText) ?></h2>
            <p id="modalItemDesc" data-modal-desc><?= e($modalDescText) ?></p>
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
                <?php $targetId = $fieldIdMap[$fieldKey] ?? 'itemName'; ?>
                <li><a href="#<?= e($targetId) ?>" data-field="<?= e($targetId) ?>"><?= e($errMsg) ?></a></li>
              <?php endforeach; ?>
            </ul>
          </div>

          <p class="form-note"><span class="req" aria-hidden="true">*</span> Wajib diisi</p>

          <div class="row g-3">
            <div class="col-12">
              <label class="form-label" for="itemName">Nama barang <span class="req" aria-hidden="true">*</span></label>
              <input
                type="text"
                class="form-control-pastel"
                id="itemName"
                name="name"
                value="<?= e($formData['name']) ?>"
                minlength="2"
                maxlength="100"
                autocomplete="off"
                placeholder="Contoh: Ikan Lele Segar"
                aria-describedby="itemName-error"
                data-validate-field
                data-label="Nama barang"
                required<?= isset($formErrors['name']) ? ' aria-invalid="true"' : '' ?>
              >
              <p class="field-error" id="itemName-error"<?= isset($formErrors['name']) ? '' : ' hidden' ?>>
                <i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i>
                <span><?= isset($formErrors['name']) ? e($formErrors['name']) : '' ?></span>
              </p>
            </div>

            <div class="col-md-6">
              <label class="form-label" for="itemCategory">Kategori <span class="req" aria-hidden="true">*</span></label>
              <select
                class="form-select-pastel"
                id="itemCategory"
                name="category_id"
                aria-describedby="itemCategory-error"
                data-validate-field
                data-label="Kategori"
                required<?= isset($formErrors['category_id']) ? ' aria-invalid="true"' : '' ?>
              >
                <option value="">Pilih kategori</option>
                <?php foreach ($categories as $cat): ?>
                  <option
                    value="<?= e((string) $cat['id']) ?>"<?= (string) $cat['id'] === $formData['category_id'] ? ' selected' : '' ?>
                  >
                    <?= e($cat['name']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
              <p class="field-error" id="itemCategory-error"<?= isset($formErrors['category_id']) ? '' : ' hidden' ?>>
                <i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i>
                <span><?= isset($formErrors['category_id']) ? e($formErrors['category_id']) : '' ?></span>
              </p>
            </div>

            <div class="col-md-6">
              <label class="form-label" for="itemSupplier">Supplier <span class="optional-tag">(opsional)</span></label>
              <select
                class="form-select-pastel"
                id="itemSupplier"
                name="supplier_id"
                aria-describedby="itemSupplier-error"<?= isset($formErrors['supplier_id']) ? ' aria-invalid="true"' : '' ?>
              >
                <option value="">Tanpa supplier</option>
                <?php foreach ($suppliers as $sup): ?>
                  <option
                    value="<?= e((string) $sup['id']) ?>"<?= (string) $sup['id'] === $formData['supplier_id'] ? ' selected' : '' ?>
                  >
                    <?= e($sup['name']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
              <p class="field-error" id="itemSupplier-error"<?= isset($formErrors['supplier_id']) ? '' : ' hidden' ?>>
                <i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i>
                <span><?= isset($formErrors['supplier_id']) ? e($formErrors['supplier_id']) : '' ?></span>
              </p>
            </div>

            <div class="col-md-4">
              <label class="form-label" for="itemStock">Stok <span class="req" aria-hidden="true">*</span></label>
              <input
                type="number"
                class="form-control-pastel"
                id="itemStock"
                name="stock"
                value="<?= e($formData['stock']) ?>"
                min="0"
                step="1"
                inputmode="numeric"
                placeholder="0"
                aria-describedby="itemStock-error"
                data-validate-field
                data-label="Stok"
                required<?= isset($formErrors['stock']) ? ' aria-invalid="true"' : '' ?>
              >
              <p class="field-error" id="itemStock-error"<?= isset($formErrors['stock']) ? '' : ' hidden' ?>>
                <i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i>
                <span><?= isset($formErrors['stock']) ? e($formErrors['stock']) : '' ?></span>
              </p>
            </div>

            <div class="col-md-4">
              <label class="form-label" for="itemUnit">Satuan <span class="req" aria-hidden="true">*</span></label>
              <select
                class="form-select-pastel"
                id="itemUnit"
                name="unit"
                aria-describedby="itemUnit-error"
                data-validate-field
                data-label="Satuan"
                required<?= isset($formErrors['unit']) ? ' aria-invalid="true"' : '' ?>
              >
                <option value="">Pilih satuan</option>
                <?php foreach (ALLOWED_UNITS as $unitOption): ?>
                  <option
                    value="<?= e($unitOption) ?>"<?= $unitOption === $formData['unit'] ? ' selected' : '' ?>
                  >
                    <?= e($unitOption) ?>
                  </option>
                <?php endforeach; ?>
              </select>
              <p class="field-error" id="itemUnit-error"<?= isset($formErrors['unit']) ? '' : ' hidden' ?>>
                <i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i>
                <span><?= isset($formErrors['unit']) ? e($formErrors['unit']) : '' ?></span>
              </p>
            </div>

            <div class="col-md-4">
              <label class="form-label" for="itemPrice">Harga satuan (Rp) <span class="req" aria-hidden="true">*</span></label>
              <input
                type="number"
                class="form-control-pastel"
                id="itemPrice"
                name="price"
                value="<?= e($formData['price']) ?>"
                min="0"
                step="1"
                inputmode="numeric"
                placeholder="15000"
                aria-describedby="itemPrice-hint itemPrice-error"
                data-validate-field
                data-label="Harga satuan"
                required<?= isset($formErrors['price']) ? ' aria-invalid="true"' : '' ?>
              >
              <p class="field-hint" id="itemPrice-hint">Angka saja, tanpa titik. Contoh: 15000.</p>
              <p class="field-error" id="itemPrice-error"<?= isset($formErrors['price']) ? '' : ' hidden' ?>>
                <i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i>
                <span><?= isset($formErrors['price']) ? e($formErrors['price']) : '' ?></span>
              </p>
            </div>

            <div class="col-12">
              <label class="form-label" for="itemDescription">Deskripsi <span class="optional-tag">(opsional)</span></label>
              <textarea
                class="form-control-pastel"
                id="itemDescription"
                name="description"
                rows="3"
                maxlength="300"
                placeholder="Catatan singkat tentang barang, misalnya asal atau cara penyimpanan."
                aria-describedby="itemDescription-error"<?= isset($formErrors['description']) ? ' aria-invalid="true"' : '' ?>
              ><?= e($formData['description']) ?></textarea>
              <p class="field-error" id="itemDescription-error"<?= isset($formErrors['description']) ? '' : ' hidden' ?>>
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

<!-- ================= MODAL KONFIRMASI HAPUS BARANG ================= -->
<div class="modal fade" id="modalDelete" tabindex="-1" aria-labelledby="modalDeleteTitle" aria-describedby="modalDeleteDesc">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form method="post" action="items.php">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="id" value="" data-delete-id-input>

        <div class="modal-header">
          <span class="modal-icon is-danger"><i class="bi bi-trash3" aria-hidden="true"></i></span>
          <div>
            <h2 id="modalDeleteTitle">Hapus Barang</h2>
            <p id="modalDeleteDesc">Tindakan ini tidak dapat dibatalkan.</p>
          </div>
          <button type="button" class="btn-close-pastel" data-bs-dismiss="modal" aria-label="Tutup dialog">
            <i class="bi bi-x-lg" aria-hidden="true"></i>
          </button>
        </div>

        <div class="modal-body">
          <p>
            Apakah Anda yakin ingin menghapus barang <strong data-delete-name-display></strong>?
            Data barang akan dihapus secara permanen dari inventaris.
          </p>
          <p class="delete-note" data-delete-note-display hidden></p>
        </div>

        <div class="modal-footer">
          <button type="button" class="btn-soft" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn-danger-pastel">
            <i class="bi bi-trash3" aria-hidden="true"></i> Hapus Barang
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
