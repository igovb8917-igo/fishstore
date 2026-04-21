<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_admin();

$users = $pdo->query(
    'SELECT u.*, r.name AS role_name, r.label AS role_label,
            (SELECT COUNT(*) FROM orders WHERE user_id = u.id) AS order_count
     FROM users u JOIN roles r ON r.id = u.role_id
     ORDER BY u.created_at DESC'
)->fetchAll();

$page_title       = 'Użytkownicy';
$admin_breadcrumb = 'Użytkownicy';
include __DIR__ . '/../../includes/admin_header.php';
?>

<div class="admin-content">
  <div class="admin-page-header">
    <div>
      <h1>Użytkownicy</h1>
      <p class="admin-page-header__sub">Łącznie: <?= count($users) ?> kont</p>
    </div>
  </div>

  <div class="admin-panel">
    <div class="admin-table-wrap">
      <table class="admin-table">
        <thead>
          <tr>
            <th>#</th>
            <th>Imię i nazwisko</th>
            <th>E-mail</th>
            <th>Rola</th>
            <th>Zamówienia</th>
            <th>Data rejestracji</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($users as $u): ?>
            <tr>
              <td><?= (int)$u['id'] ?></td>
              <td>
                <strong><?= e($u['name']) ?></strong>
                <?php if ($u['id'] == $_SESSION['user_id']): ?>
                  <span class="badge badge--small">To Ty</span>
                <?php endif; ?>
              </td>
              <td><?= e($u['email']) ?></td>
              <td>
                <span class="role-badge role-badge--<?= e($u['role_name']) ?>">
                  <?= e($u['role_label']) ?>
                </span>
              </td>
              <td class="td--center">
                <?php if ($u['order_count'] > 0): ?>
                  <a href="<?= APP_URL ?>/admin/pages/orders.php?q=<?= urlencode($u['email']) ?>"
                     class="text-link"><?= (int)$u['order_count'] ?></a>
                <?php else: ?>
                  <span class="text-muted">0</span>
                <?php endif; ?>
              </td>
              <td><?= date('d.m.Y', strtotime($u['created_at'])) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../../includes/admin_footer.php'; ?>
