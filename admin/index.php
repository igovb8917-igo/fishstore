<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/helpers.php';
require_admin();

// Stats
$stats = [
    'products' => $pdo->query('SELECT COUNT(*) FROM products WHERE is_active=1')->fetchColumn(),
    'orders'   => $pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn(),
    'revenue'  => $pdo->query("SELECT COALESCE(SUM(total_price),0) FROM orders WHERE status != 'cancelled'")->fetchColumn(),
    'users'    => $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn(),
];
$pending = $pdo->query("SELECT COUNT(*) FROM orders WHERE status='pending'")->fetchColumn();

// Ostatnie zamówienia
$recent_orders = $pdo->query(
    "SELECT o.*, CONCAT(o.first_name,' ',o.last_name) AS full_name
     FROM orders o ORDER BY o.created_at DESC LIMIT 5"
)->fetchAll();

$page_title = 'Panel Admina';
include __DIR__ . '/../includes/admin_header.php';
?>

<div class="admin-content">
  <div class="admin-page-header">
    <h1>Dashboard</h1>
    <span class="admin-page-header__sub">Witaj, <?= e($_SESSION['user_name']) ?>!</span>
  </div>

  <!-- Statystyki -->
  <div class="admin-stats">
    <div class="admin-stat-card admin-stat-card--blue">
      <div class="admin-stat-card__icon">🛍️</div>
      <div class="admin-stat-card__val"><?= $stats['products'] ?></div>
      <div class="admin-stat-card__label">Produkty</div>
    </div>
    <div class="admin-stat-card admin-stat-card--green">
      <div class="admin-stat-card__icon">💰</div>
      <div class="admin-stat-card__val"><?= price((float)$stats['revenue']) ?></div>
      <div class="admin-stat-card__label">Przychody</div>
    </div>
    <div class="admin-stat-card admin-stat-card--orange">
      <div class="admin-stat-card__icon">📦</div>
      <div class="admin-stat-card__val"><?= $stats['orders'] ?></div>
      <div class="admin-stat-card__label">Zamówienia</div>
    </div>
    <div class="admin-stat-card admin-stat-card--purple">
      <div class="admin-stat-card__icon">👥</div>
      <div class="admin-stat-card__val"><?= $stats['users'] ?></div>
      <div class="admin-stat-card__label">Użytkownicy</div>
    </div>
  </div>

  <?php if ($pending > 0): ?>
    <div class="admin-alert">
      ⚠️ Masz <strong><?= $pending ?></strong> nowych zamówień oczekujących na realizację.
      <a href="<?= APP_URL ?>/admin/pages/orders.php">Zarządzaj zamówieniami →</a>
    </div>
  <?php endif; ?>

  <!-- Ostatnie zamówienia -->
  <div class="admin-panel">
    <div class="admin-panel__header">
      <h2>Ostatnie zamówienia</h2>
      <a href="<?= APP_URL ?>/admin/pages/orders.php" class="btn btn--ghost btn--sm">Wszystkie →</a>
    </div>
    <div class="admin-table-wrap">
      <table class="admin-table">
        <thead>
          <tr>
            <th>#ID</th>
            <th>Klient</th>
            <th>Kwota</th>
            <th>Status</th>
            <th>Data</th>
            <th>Akcje</th>
          </tr>
        </thead>
        <tbody>
          <?php $labels = ['pending'=>'Oczekuje','paid'=>'Opłacone','processing'=>'W realizacji','shipped'=>'Wysłane','delivered'=>'Dostarczone','cancelled'=>'Anulowane']; ?>
          <?php foreach ($recent_orders as $o): ?>
            <tr>
              <td><strong>#<?= (int)$o['id'] ?></strong></td>
              <td><?= e($o['full_name']) ?><br><small><?= e($o['email']) ?></small></td>
              <td><?= price((float)$o['total_price']) ?></td>
              <td><span class="status-badge status-badge--<?= e($o['status']) ?>"><?= $labels[$o['status']] ?? e($o['status']) ?></span></td>
              <td><?= date('d.m.Y', strtotime($o['created_at'])) ?></td>
              <td>
                <a href="<?= APP_URL ?>/pages/order_success.php?id=<?= (int)$o['id'] ?>" class="btn btn--ghost btn--xs" target="_blank">Podgląd</a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/admin_footer.php'; ?>
