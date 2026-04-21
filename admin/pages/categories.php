<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_admin();

$errors = [];
$edit   = null;

// Edytuj
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM categories WHERE id = ?');
    $stmt->execute([(int)$_GET['edit']]);
    $edit = $stmt->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    // DODAJ / AKTUALIZUJ
    if (in_array($action, ['add', 'update'])) {
        $name        = trim($_POST['name'] ?? '');
        $icon        = trim($_POST['icon'] ?? '🎣');
        $description = trim($_POST['description'] ?? '');
        $cid         = (int)($_POST['cat_id'] ?? 0);

        if (mb_strlen($name) < 2) { $errors['name'] = 'Nazwa musi mieć co najmniej 2 znaki.'; }

        if (empty($errors)) {
            $slug  = slugify($name);
            // Unikalność sluga
            $exc   = $action === 'update' ? $cid : 0;
            $check = $pdo->prepare('SELECT COUNT(*) FROM categories WHERE slug=? AND id!=?');
            $check->execute([$slug, $exc]);
            if ((int)$check->fetchColumn() > 0) { $slug .= '-' . time(); }

            if ($action === 'add') {
                $pdo->prepare('INSERT INTO categories (name,slug,icon,description) VALUES (?,?,?,?)')
                    ->execute([$name, $slug, $icon, $description]);
                flash('success', 'Kategoria "' . $name . '" zostala dodana.');
            } else {
                $pdo->prepare('UPDATE categories SET name=?,slug=?,icon=?,description=? WHERE id=?')
                    ->execute([$name, $slug, $icon, $description, $cid]);
                flash('success', 'Kategoria "' . $name . '" zostala zaktualizowana.');
            }
            redirect('/admin/pages/categories.php');
        }
    }

    // USUŃ
    if ($action === 'delete') {
        $cid = (int)($_POST['cat_id'] ?? 0);
        // Sprawdź czy są przypisane produkty
        $cnt = $pdo->prepare('SELECT COUNT(*) FROM products WHERE category_id=?');
        $cnt->execute([$cid]);
        if ((int)$cnt->fetchColumn() > 0) {
            flash('error', 'Nie można usunąć kategorii, która posiada produkty.');
        } else {
            $pdo->prepare('DELETE FROM categories WHERE id=?')->execute([$cid]);
            flash('success', 'Kategoria została usunięta.');
        }
        redirect('/admin/pages/categories.php');
    }
}

$categories = $pdo->query(
    'SELECT c.*, COUNT(p.id) AS product_count
     FROM categories c
     LEFT JOIN products p ON p.category_id = c.id AND p.is_active = 1
     GROUP BY c.id ORDER BY c.sort_order'
)->fetchAll();

$page_title       = 'Kategorie';
$admin_breadcrumb = 'Kategorie';
include __DIR__ . '/../../includes/admin_header.php';
?>

<div class="admin-content">
  <div class="admin-page-header">
    <h1><?= $edit ? 'Edytuj kategorię' : 'Kategorie' ?></h1>
  </div>

  <div class="admin-two-col">

    <!-- Formularz dodawania/edycji -->
    <div class="admin-panel">
      <div class="admin-panel__header">
        <h2><?= $edit ? 'Edytuj: ' . e($edit['name']) : 'Nowa kategoria' ?></h2>
      </div>
      <div class="admin-panel__body">
        <form method="POST" action="" novalidate>
          <?= csrf_field() ?>
          <input type="hidden" name="action"  value="<?= $edit ? 'update' : 'add' ?>">
          <input type="hidden" name="cat_id"  value="<?= $edit ? (int)$edit['id'] : 0 ?>">

          <div class="form-group <?= !empty($errors['name']) ? 'form-group--error' : '' ?>">
            <label class="form-label" for="cat-name">Nazwa kategorii *</label>
            <input type="text" id="cat-name" name="name" class="form-control"
                   value="<?= e($edit['name'] ?? '') ?>" placeholder="np. Wędki" required>
            <?php if (!empty($errors['name'])): ?><span class="form-error"><?= e($errors['name']) ?></span><?php endif; ?>
          </div>

          <div class="form-group">
            <label class="form-label" for="cat-icon">Emoji ikona</label>
            <input type="text" id="cat-icon" name="icon" class="form-control"
                   value="<?= e($edit['icon'] ?? '🎣') ?>" placeholder="🎣" maxlength="4">
          </div>

          <div class="form-group">
            <label class="form-label" for="cat-desc">Opis (opcjonalnie)</label>
            <textarea id="cat-desc" name="description"
                      class="form-control form-textarea"><?= e($edit['description'] ?? '') ?></textarea>
          </div>

          <div class="form-row-2">
            <button type="submit" class="btn btn--primary">
              <?= $edit ? '✓ Zaktualizuj' : '+ Dodaj kategorię' ?>
            </button>
            <?php if ($edit): ?>
              <a href="<?= APP_URL ?>/admin/pages/categories.php" class="btn btn--ghost">Anuluj</a>
            <?php endif; ?>
          </div>
        </form>
      </div>
    </div>

    <!-- Lista kategorii -->
    <div class="admin-panel">
      <div class="admin-panel__header"><h2>Lista kategorii (<?= count($categories) ?>)</h2></div>
      <div class="admin-table-wrap">
        <table class="admin-table">
          <thead>
            <tr><th>Ikona</th><th>Nazwa</th><th>Produkty</th><th>Akcje</th></tr>
          </thead>
          <tbody>
            <?php foreach ($categories as $cat): ?>
              <tr>
                <td class="td--center"><?= e($cat['icon']) ?></td>
                <td><strong><?= e($cat['name']) ?></strong></td>
                <td class="td--center"><?= (int)$cat['product_count'] ?></td>
                <td class="td--actions">
                  <a href="?edit=<?= (int)$cat['id'] ?>" class="btn btn--xs btn--primary">✏</a>
                  <?php if ((int)$cat['product_count'] === 0): ?>
                    <form method="POST" action="" style="display:inline"
                          onsubmit="return confirm('Usunac kategorie: <?= e(addslashes($cat['name'])) ?>?')">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action"  value="delete">
                      <input type="hidden" name="cat_id"  value="<?= (int)$cat['id'] ?>">
                      <button type="submit" class="btn btn--xs btn--danger">🗑</button>
                    </form>
                  <?php else: ?>
                    <span class="btn btn--xs btn--disabled" title="Kategorię ma produkty">🗑</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

  </div><!-- /admin-two-col -->
</div>

<?php include __DIR__ . '/../../includes/admin_footer.php'; ?>
