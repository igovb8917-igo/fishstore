<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/helpers.php';
require_login();

$stmt = $pdo->prepare('SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC');
$stmt->execute([$_SESSION['user_id']]);
$orders = $stmt->fetchAll();

$page_title = 'Moje zamówienia';
include __DIR__ . '/../includes/header.php';
?>

<div class="container">
  <div class="breadcrumb">
    <a href="<?= APP_URL ?>/">Strona główna</a><span>/</span>
    <span>Moje zamówienia</span>
  </div>

  <h1 class="page-title">Moje zamówienia</h1>

  <?php if (empty($orders)): ?>
    <div class="empty-state">
      <span class="empty-state__icon">📦</span>
      <h3>Brak zamówień</h3>
      <p>Nie złożyłeś jeszcze żadnego zamówienia.</p>
      <a href="<?= APP_URL ?>/pages/products.php" class="btn btn--primary">Zacznij zakupy</a>
    </div>
  <?php else: ?>
    <div class="orders-list">
      <?php foreach ($orders as $o):
        $items_stmt = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ?');
        $items_stmt->execute([$o['id']]);
        $items = $items_stmt->fetchAll();
        $labels = ['pending'=>'Oczekuje','paid'=>'Opłacone','processing'=>'W realizacji','shipped'=>'Wysłane','delivered'=>'Dostarczone','cancelled'=>'Anulowane'];
      ?>
        <div class="order-card">
          <div class="order-card__header">
            <div class="order-card__id">Zamówienie <strong>#<?= (int)$o['id'] ?></strong></div>
            <div class="order-card__date"><?= date('d.m.Y', strtotime($o['created_at'])) ?></div>
            <span class="status-badge status-badge--<?= e($o['status']) ?>">
              <?= $labels[$o['status']] ?? e($o['status']) ?>
            </span>
            <div class="order-card__total"><?= price((float)$o['total_price']) ?></div>
          </div>

          <div class="order-card__items">
            <?php foreach ($items as $item): ?>
              <div class="order-card__item">
                <span><?= e($item['product_name']) ?></span>
                <span>× <?= (int)$item['quantity'] ?></span>
                <span><?= price((float)$item['subtotal']) ?></span>
              </div>
            <?php endforeach; ?>
          </div>

          <div class="order-card__footer">
            <span class="order-card__addr">
              📍 <?= e($o['address']) ?>, <?= e($o['postal_code']) ?> <?= e($o['city']) ?>
            </span>
            <a href="<?= APP_URL ?>/pages/order_success.php?id=<?= (int)$o['id'] ?>" class="btn btn--ghost btn--sm">
              Szczegóły →
            </a>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
