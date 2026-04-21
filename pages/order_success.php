<?php
// pages/order_success.php — Potwierdzenie zamówienia
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/helpers.php';

$order_id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare('SELECT * FROM orders WHERE id = ?');
$stmt->execute([$order_id]);
$order = $stmt->fetch();

if (!$order) { redirect('/'); }

// Pobierz pozycje
$items_stmt = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ?');
$items_stmt->execute([$order_id]);
$items = $items_stmt->fetchAll();

$page_title = 'Zamówienie złożone!';
include __DIR__ . '/../includes/header.php';
?>

<div class="container">
  <div class="success-page">

    <div class="success-icon" id="success-anim">
      <svg viewBox="0 0 80 80" fill="none" xmlns="http://www.w3.org/2000/svg">
        <circle cx="40" cy="40" r="38" stroke="var(--accent)" stroke-width="3" class="circle-draw"/>
        <polyline points="24,40 35,52 56,28" stroke="var(--accent)" stroke-width="4" stroke-linecap="round" stroke-linejoin="round" class="check-draw"/>
      </svg>
    </div>

    <h1 class="success-page__title">Dziękujemy za zamówienie!</h1>
    <p class="success-page__sub">
      Zamówienie <strong>#<?= $order_id ?></strong> zostało przyjęte i opłacone.<br>
      Potwierdzenie wysłaliśmy na <strong><?= e($order['email']) ?></strong>.
    </p>

    <div class="success-ref">
      Numer referencyjny płatności: <code><?= e($order['payment_ref'] ?? '—') ?></code>
    </div>

    <div class="order-detail-card">
      <h2>Szczegóły zamówienia</h2>

      <div class="order-meta-grid">
        <div><span>Status:</span>
          <span class="status-badge status-badge--<?= e($order['status']) ?>">
            <?php $labels = ['pending'=>'Oczekuje','paid'=>'Opłacone','processing'=>'W realizacji','shipped'=>'Wysłane','delivered'=>'Dostarczone','cancelled'=>'Anulowane']; ?>
            <?= $labels[$order['status']] ?? e($order['status']) ?>
          </span>
        </div>
        <div><span>Data:</span> <?= date('d.m.Y H:i', strtotime($order['created_at'])) ?></div>
        <div><span>Adres dostawy:</span> <?= e($order['address']) ?>, <?= e($order['postal_code']) ?> <?= e($order['city']) ?></div>
      </div>

      <table class="order-items-table">
        <thead>
          <tr><th>Produkt</th><th>Cena jedn.</th><th>Ilość</th><th>Suma</th></tr>
        </thead>
        <tbody>
          <?php foreach ($items as $item): ?>
            <tr>
              <td><?= e($item['product_name']) ?></td>
              <td><?= price((float)$item['product_price']) ?></td>
              <td><?= (int)$item['quantity'] ?></td>
              <td><?= price((float)$item['subtotal']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr>
            <td colspan="3"><strong>Razem</strong></td>
            <td><strong><?= price((float)$order['total_price']) ?></strong></td>
          </tr>
        </tfoot>
      </table>
    </div>

    <div class="success-actions">
      <?php if (is_logged_in()): ?>
        <a href="<?= APP_URL ?>/pages/orders.php" class="btn btn--ghost">Moje zamówienia</a>
      <?php endif; ?>
      <a href="<?= APP_URL ?>/" class="btn btn--primary">Wróć na stronę główną</a>
    </div>

  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
