<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/flash.php';
require_once __DIR__ . '/includes/helpers.php';

require_admin();

$admin = current_admin();
$adminName = is_array($admin) && isset($admin['name']) ? (string)$admin['name'] : 'Admin';

$pdo = get_db();

// Aggregate inventory summary metrics
$summaryStmt = $pdo->prepare(
    'SELECT
        (SELECT COUNT(*) FROM items) AS total_items,
        (SELECT COUNT(*) FROM categories) AS total_categories,
        (SELECT COUNT(*) FROM suppliers) AS total_suppliers,
        (SELECT COALESCE(SUM(stock), 0) FROM items) AS total_stock'
);
$summaryStmt->execute();
$summary = $summaryStmt->fetch() ?: [
    'total_items' => 0,
    'total_categories' => 0,
    'total_suppliers' => 0,
    'total_stock' => 0,
];

$totalItems = (int)$summary['total_items'];
$totalCategories = (int)$summary['total_categories'];
$totalSuppliers = (int)$summary['total_suppliers'];
$totalStock = (int)$summary['total_stock'];

// Low-stock items (stock <= LOW_STOCK_THRESHOLD)
$lowStockStmt = $pdo->prepare(
    'SELECT
        items.id,
        items.name,
        items.stock,
        items.unit,
        categories.name AS category_name,
        suppliers.name AS supplier_name
     FROM items
     LEFT JOIN categories ON categories.id = items.category_id
     LEFT JOIN suppliers ON suppliers.id = items.supplier_id
     WHERE items.stock <= :threshold
     ORDER BY items.stock ASC, items.name ASC'
);
$lowStockStmt->bindValue(':threshold', LOW_STOCK_THRESHOLD, PDO::PARAM_INT);
$lowStockStmt->execute();
$lowStockItems = $lowStockStmt->fetchAll();
$lowStockCount = count($lowStockItems);

// Items count per category
$categoryStmt = $pdo->prepare(
    'SELECT
        categories.id,
        categories.name,
        COUNT(items.id) AS item_count
     FROM categories
     LEFT JOIN items ON items.category_id = categories.id
     GROUP BY categories.id, categories.name
     ORDER BY item_count DESC, categories.name ASC'
);
$categoryStmt->execute();
$categoryCounts = $categoryStmt->fetchAll();

$maxCategoryCount = 1;
foreach ($categoryCounts as $catRow) {
    $countVal = (int)$catRow['item_count'];
    if ($countVal > $maxCategoryCount) {
        $maxCategoryCount = $countVal;
    }
}

$pageTitle = 'Dashboard — pecelLele Inventaris';
$activeNav = 'dashboard';

require __DIR__ . '/includes/header.php';
?>

<section class="view" id="view-dashboard" aria-labelledby="dashboardTitle">
  <div class="hero-card">
    <div class="hero-content">
      <span class="section-eyebrow"><i class="bi bi-calendar3" aria-hidden="true"></i> Ringkasan hari ini</span>
      <h1 id="dashboardTitle">Halo, <?= e($adminName) ?>! Stok dapur rapi, siap jualan.</h1>
      <p class="hero-text">Pantau barang, stok menipis, dan pemasok pecelLele dalam satu tempat yang ringan dan mudah dipakai.</p>
    </div>
    <div class="hero-actions">
      <?php if ($lowStockCount === 0): ?>
        <span class="hero-alert safe">
          <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
          <span>Semua stok aman</span>
        </span>
      <?php else: ?>
        <span class="hero-alert">
          <i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i>
          <span><?= e(format_number($lowStockCount)) ?> barang perlu perhatian</span>
        </span>
      <?php endif; ?>
      <a href="<?= e(app_url('pages/items.php')) ?>" class="btn-pastel">
        Kelola Barang <i class="bi bi-arrow-right" aria-hidden="true"></i>
      </a>
    </div>
  </div>

  <div class="stats-grid" aria-label="Ringkasan inventaris">
    <article class="stat-card">
      <div class="stat-top">
        <span class="icon-tile tone-lavender"><i class="bi bi-box-seam" aria-hidden="true"></i></span>
      </div>
      <div>
        <p class="stat-label">Total Barang</p>
        <p class="stat-value"><?= e(format_number($totalItems)) ?></p>
        <p class="stat-note">jenis barang tercatat</p>
      </div>
    </article>

    <article class="stat-card">
      <div class="stat-top">
        <span class="icon-tile tone-mint"><i class="bi bi-tags" aria-hidden="true"></i></span>
      </div>
      <div>
        <p class="stat-label">Kategori</p>
        <p class="stat-value"><?= e(format_number($totalCategories)) ?></p>
        <p class="stat-note">kelompok barang</p>
      </div>
    </article>

    <article class="stat-card">
      <div class="stat-top">
        <span class="icon-tile tone-butter"><i class="bi bi-truck" aria-hidden="true"></i></span>
      </div>
      <div>
        <p class="stat-label">Supplier</p>
        <p class="stat-value"><?= e(format_number($totalSuppliers)) ?></p>
        <p class="stat-note">pemasok terdaftar</p>
      </div>
    </article>

    <article class="stat-card">
      <div class="stat-top">
        <span class="icon-tile tone-peach"><i class="bi bi-stack" aria-hidden="true"></i></span>
      </div>
      <div>
        <p class="stat-label">Total Stok</p>
        <p class="stat-value"><?= e(format_number($totalStock)) ?></p>
        <p class="stat-note">gabungan semua satuan</p>
      </div>
    </article>
  </div>

  <div class="dash-grid">
    <section class="panel" aria-labelledby="lowStockTitle">
      <div class="panel-head">
        <h2 id="lowStockTitle">Stok menipis</h2>
        <a href="<?= e(app_url('pages/items.php')) ?>" class="panel-link">
          Lihat semua <i class="bi bi-arrow-right" aria-hidden="true"></i>
        </a>
      </div>
      <p class="panel-sub">Barang dengan stok <?= e((string)LOW_STOCK_THRESHOLD) ?> atau kurang perlu segera diisi ulang.</p>

      <ul class="stock-list">
        <?php if (empty($lowStockItems)): ?>
          <li>
            <span class="icon-tile tone-mint"><i class="bi bi-check-circle-fill" aria-hidden="true"></i></span>
            <div class="stock-main">
              <span class="stock-name">Semua stok aman</span>
              <span class="stock-meta">Tidak ada barang di bawah batas <?= e((string)LOW_STOCK_THRESHOLD) ?>.</span>
            </div>
          </li>
        <?php else: ?>
          <?php foreach ($lowStockItems as $item): ?>
            <?php
              $itemStock = (int)$item['stock'];
              $isOut = $itemStock <= 0;
              $metaParts = [];
              if (!empty($item['category_name'])) {
                  $metaParts[] = (string)$item['category_name'];
              }
              if (!empty($item['supplier_name'])) {
                  $metaParts[] = (string)$item['supplier_name'];
              }
              $metaText = !empty($metaParts) ? implode(' · ', $metaParts) : 'Tanpa kategori';
            ?>
            <li>
              <span class="icon-tile <?= $isOut ? 'tone-peach' : 'tone-butter' ?>">
                <i class="bi <?= $isOut ? 'bi-x-circle-fill' : 'bi-exclamation-triangle-fill' ?>" aria-hidden="true"></i>
              </span>
              <div class="stock-main">
                <span class="stock-name"><?= e((string)$item['name']) ?></span>
                <span class="stock-meta"><?= e($metaText) ?></span>
              </div>
              <div class="stock-right">
                <span class="stock-qty"><?= e(format_number($itemStock) . ' ' . (string)$item['unit']) ?></span>
                <?= stock_status_badge($itemStock) ?>
              </div>
            </li>
          <?php endforeach; ?>
        <?php endif; ?>
      </ul>
    </section>

    <section class="panel" aria-labelledby="kategoriSummaryTitle">
      <div class="panel-head">
        <h2 id="kategoriSummaryTitle">Barang per kategori</h2>
        <a href="<?= e(app_url('pages/categories.php')) ?>" class="panel-link">
          Detail <i class="bi bi-arrow-right" aria-hidden="true"></i>
        </a>
      </div>
      <p class="panel-sub">Sebaran jumlah jenis barang di setiap kategori.</p>

      <?php if (empty($categoryCounts)): ?>
        <p class="stock-meta">Belum ada kategori yang tercatat.</p>
      <?php else: ?>
        <div class="cat-bars">
          <?php foreach ($categoryCounts as $cat): ?>
            <?php
              $catName = (string)$cat['name'];
              $catCount = (int)$cat['item_count'];
              $pct = (int)round(($catCount / $maxCategoryCount) * 100);
            ?>
            <div>
              <div class="cat-bar-head">
                <span class="cat-bar-label"><?= e($catName) ?></span>
                <span class="cat-bar-count"><?= e(format_number($catCount)) ?> jenis</span>
              </div>
              <div
                class="bar-track"
                role="progressbar"
                aria-label="<?= e($catName . ': ' . $catCount . ' jenis barang') ?>"
                aria-valuemin="0"
                aria-valuemax="<?= e((string)$maxCategoryCount) ?>"
                aria-valuenow="<?= e((string)$catCount) ?>"
              >
                <div class="bar-fill" style="width:<?= e((string)$pct) ?>%"></div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>
  </div>
</section>

<?php
require __DIR__ . '/includes/footer.php';
