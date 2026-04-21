<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_admin();

// Obsługa usunięcia
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    verify_csrf();
    $del_id = (int)($_POST['product_id'] ?? 0);
    if ($del_id > 0) {
        $pdo->prepare('UPDATE products SET is_active = 0 WHERE id = ?')->execute([$del_id]);
        flash('success', 'Produkt został usunięty (dezaktywowany).');
    }
    redirect('/admin/pages/products.php');
}

// Wyszukiwanie
$search = trim($_GET['q'] ?? '');
$params = [];
$where  = 'WHERE 1=1';
if ($search !== '') {
    $where   .= ' AND (p.name LIKE ? OR p.description LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$products = $pdo->prepare(
    "SELECT p.*, c.name AS cat_name
     FROM products p
     JOIN categories c ON c.id = p.category_id
     $where
     ORDER BY p.created_at DESC"
);
$products->execute($params);
$products = $products->fetchAll();

$page_title        = 'Produkty';
$admin_breadcrumb  = 'Produkty';
include __DIR__ . '/../../includes/admin_header.php';
?>

<div class="admin-content">
  <div class="admin-page-header">
    <div>
      <h1>Zarządzanie produktami</h1>
      <p class="admin-page-header__sub">Łącznie: <?= count($products) ?> produktów</p>
    </div>
    <a href="<?= APP_URL ?>/admin/pages/products_add.php" class="btn btn--primary">
      + Dodaj produkt
    </a>
  </div>

  <!-- Wyszukiwarka -->
  <form method="GET" class="admin-search-bar">
    <input type="search" name="q" class="form-control" placeholder="Szukaj produktu…" value="<?= e($search) ?>">
    <button type="submit" class="btn btn--primary btn--sm">Szukaj</button>
    <?php if ($search): ?>
      <a href="<?= APP_URL ?>/admin/pages/products.php" class="btn btn--ghost btn--sm">Wyczyść</a>
    <?php endif; ?>
  </form>

  <div class="admin-panel">
    <div class="admin-table-wrap">
      <table class="admin-table">
        <thead>
          <tr>
            <th>#</th>
            <th>Zdjęcie</th>
            <th>Nazwa</th>
            <th>Kategoria</th>
            <th>Cena</th>
            <th>Stan</th>
            <th>Status</th>
            <th>Akcje</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($products as $p): ?>
            <tr class="<?= !$p['is_active'] ? 'row--inactive' : '' ?>">
              <td class="td--id"><?= (int)$p['id'] ?></td>
              <td class="td--img">
                <img src="<?= product_image($p['image']) ?>" alt="" width="52" height="40" loading="lazy">
              </td>
              <td>
                <strong><?= e($p['name']) ?></strong>
                <?php if ($p['badge']): ?>
                  <span class="badge badge--small"><?= e($p['badge']) ?></span>
                <?php endif; ?>
              </td>
              <td><?= e($p['cat_name']) ?></td>
              <td>
                <?= price((float)$p['price']) ?>
                <?php if ($p['old_price']): ?>
                  <br><small class="price--old"><?= price((float)$p['old_price']) ?></small>
                <?php endif; ?>
              </td>
              <td>
                <?php if ((int)$p['stock'] > 5): ?>
                  <span class="stock-ok"><?= (int)$p['stock'] ?> szt.</span>
                <?php elseif ((int)$p['stock'] > 0): ?>
                  <span class="stock-low">⚠ <?= (int)$p['stock'] ?> szt.</span>
                <?php else: ?>
                  <span class="stock-none">Brak</span>
                <?php endif; ?>
              </td>
              <td>
                <?php if ($p['is_active']): ?>
                  <span class="status-pill status-pill--active">Aktywny</span>
                <?php else: ?>
                  <span class="status-pill status-pill--inactive">Nieaktywny</span>
                <?php endif; ?>
              </td>
              <td class="td--actions">
                <a href="<?= APP_URL ?>/pages/product.php?id=<?= (int)$p['id'] ?>"
                   class="btn btn--xs btn--ghost" target="_blank" title="Podgląd">👁</a>
                <a href="<?= APP_URL ?>/admin/pages/products_edit.php?id=<?= (int)$p['id'] ?>"
                   class="btn btn--xs btn--primary" title="Edytuj">✏</a>
                <form method="POST" action="" style="display:inline"
                      onsubmit="return confirm('Na pewno usunąć "<?= e(addslashes($p['name'])) ?>"?')">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
                  <button type="submit" class="btn btn--xs btn--danger" title="Usuń">🗑</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (empty($products)): ?>
            <tr><td colspan="8" class="td--empty">Brak produktów.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../../includes/admin_footer.php'; ?>
