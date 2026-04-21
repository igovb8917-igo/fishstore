<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_admin();

// Zmiana statusu zamówienia
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_status') {
    verify_csrf();
    $oid    = (int)($_POST['order_id'] ?? 0);
    $status = $_POST['status'] ?? '';
    $allowed_statuses = ['pending','paid','processing','shipped','delivered','cancelled'];
    if ($oid > 0 && in_array($status, $allowed_statuses)) {
        $pdo->prepare('UPDATE orders SET status=?, updated_at=NOW() WHERE id=?')
            ->execute([$status, $oid]);
        flash('success', "Status zamówienia #$oid zmieniony na: $status");
    }
    redirect('/admin/pages/orders.php');
}

// Filtry
$status_filter = $_GET['status'] ?? '';
$search        = trim($_GET['q'] ?? '');
$params = [];
$where  = 'WHERE 1=1';

if ($status_filter !== '') {
    $where   .= ' AND o.status = ?';
    $params[] = $status_filter;
}
if ($search !== '') {
    $where   .= ' AND (o.first_name LIKE ? OR o.last_name LIKE ? OR o.email LIKE ? OR o.id = ?)';
    $like     = "%$search%";
    $params[] = $like; $params[] = $like; $params[] = $like;
    $params[] = (int)$search;
}

$orders_stmt = $pdo->prepare(
    "SELECT o.*, CONCAT(o.first_name,' ',o.last_name) AS full_name
     FROM orders o $where
     ORDER BY o.created_at DESC"
);
$orders_stmt->execute($params);
$orders = $orders_stmt->fetchAll();

$status_labels = [
    'pending'    => 'Oczekuje',
    'paid'       => 'Opłacone',
    'processing' => 'W realizacji',
    'shipped'    => 'Wysłane',
    'delivered'  => 'Dostarczone',
    'cancelled'  => 'Anulowane',
];

$page_title       = 'Zamówienia';
$admin_breadcrumb = 'Zamówienia';
include __DIR__ . '/../../includes/admin_header.php';
?>

<div class="admin-content">
  <div class="admin-page-header">
    <div>
      <h1>Zamówienia</h1>
      <p class="admin-page-header__sub">Łącznie: <?= count($orders) ?> zamówień</p>
    </div>
  </div>

  <!-- Filtry statusu -->
  <div class="admin-status-filters">
    <a href="<?= APP_URL ?>/admin/pages/orders.php"
       class="status-filter-btn <?= $status_filter === '' ? 'status-filter-btn--active' : '' ?>">
      Wszystkie
    </a>
    <?php foreach ($status_labels as $key => $label): ?>
      <a href="?status=<?= $key ?>"
         class="status-filter-btn status-filter-btn--<?= $key ?> <?= $status_filter === $key ? 'status-filter-btn--active' : '' ?>">
        <?= $label ?>
      </a>
    <?php endforeach; ?>
  </div>

  <!-- Wyszukiwarka -->
  <form method="GET" class="admin-search-bar">
    <?php if ($status_filter): ?>
      <input type="hidden" name="status" value="<?= e($status_filter) ?>">
    <?php endif; ?>
    <input type="search" name="q" class="form-control"
           placeholder="Szukaj po nazwisku, e-mailu lub ID zamówienia…"
           value="<?= e($search) ?>">
    <button type="submit" class="btn btn--primary btn--sm">Szukaj</button>
    <?php if ($search): ?>
      <a href="?<?= $status_filter ? 'status='.$status_filter : '' ?>" class="btn btn--ghost btn--sm">Wyczyść</a>
    <?php endif; ?>
  </form>

  <div class="admin-panel">
    <div class="admin-table-wrap">
      <table class="admin-table">
        <thead>
          <tr>
            <th>#ID</th>
            <th>Klient</th>
            <th>Adres</th>
            <th>Kwota</th>
            <th>Status</th>
            <th>Data</th>
            <th>Akcje</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($orders as $o): ?>
            <tr>
              <td><strong>#<?= (int)$o['id'] ?></strong></td>
              <td>
                <strong><?= e($o['full_name']) ?></strong><br>
                <small><?= e($o['email']) ?></small><br>
                <small><?= e($o['phone']) ?></small>
              </td>
              <td>
                <small><?= e($o['address']) ?></small><br>
                <small><?= e($o['postal_code']) ?> <?= e($o['city']) ?></small>
              </td>
              <td><strong><?= price((float)$o['total_price']) ?></strong></td>
              <td>
                <!-- Inline zmiana statusu -->
                <form method="POST" action="" class="inline-status-form">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action"   value="update_status">
                  <input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>">
                  <select name="status" class="form-control form-control--xs status-select status-select--<?= e($o['status']) ?>"
                          onchange="this.form.submit()">
                    <?php foreach ($status_labels as $skey => $slabel): ?>
                      <option value="<?= $skey ?>" <?= $o['status'] === $skey ? 'selected' : '' ?>>
                        <?= $slabel ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </form>
              </td>
              <td>
                <span><?= date('d.m.Y', strtotime($o['created_at'])) ?></span><br>
                <small><?= date('H:i', strtotime($o['created_at'])) ?></small>
              </td>
              <td>
                <a href="<?= APP_URL ?>/pages/order_success.php?id=<?= (int)$o['id'] ?>"
                   class="btn btn--xs btn--ghost" target="_blank" title="Podgląd">👁 Podgląd</a>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (empty($orders)): ?>
            <tr><td colspan="7" class="td--empty">Brak zamówień spełniających kryteria.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../../includes/admin_footer.php'; ?>
