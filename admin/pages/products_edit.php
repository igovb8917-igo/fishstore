<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_admin();

$id = (int)($_GET['id'] ?? 0);
if ($id < 1) { redirect('/admin/pages/products.php'); }

$stmt = $pdo->prepare('SELECT * FROM products WHERE id = ?');
$stmt->execute([$id]);
$product = $stmt->fetch();
if (!$product) {
    flash('error', 'Produkt nie istnieje.');
    redirect('/admin/pages/products.php');
}

$errors = [];
$vals   = [
    'name'        => $product['name'],
    'category_id' => $product['category_id'],
    'price'       => $product['price'],
    'old_price'   => $product['old_price'] ?? '',
    'stock'       => $product['stock'],
    'badge'       => $product['badge'] ?? '',
    'description' => $product['description'] ?? '',
    'is_active'   => $product['is_active'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    foreach (array_keys($vals) as $k) {
        $vals[$k] = trim($_POST[$k] ?? '');
    }

    // Walidacja
    if (mb_strlen($vals['name']) < 3)    { $errors['name']        = 'Nazwa musi mieć co najmniej 3 znaki.'; }
    if (empty($vals['category_id']))     { $errors['category_id'] = 'Wybierz kategorię.'; }
    if (!is_numeric($vals['price']) || (float)$vals['price'] <= 0) {
        $errors['price'] = 'Podaj prawidłową cenę.';
    }
    if ($vals['old_price'] !== '' && (!is_numeric($vals['old_price']) || (float)$vals['old_price'] <= 0)) {
        $errors['old_price'] = 'Podaj prawidłową cenę poprzednią.';
    }
    if (!ctype_digit($vals['stock']))   { $errors['stock'] = 'Stan musi być liczbą całkowitą.'; }

    // Upload nowego zdjęcia
    $image_name = $product['image'];
    if (!empty($_FILES['image']['name'])) {
        $file    = $_FILES['image'];
        $allowed = unserialize(ALLOWED_IMG_TYPES);
        $finfo   = new finfo(FILEINFO_MIME_TYPE);
        $mime    = $finfo->file($file['tmp_name']);

        if ($file['size'] > UPLOAD_MAX_MB * 1024 * 1024) {
            $errors['image'] = 'Zdjęcie jest za duże (max ' . UPLOAD_MAX_MB . ' MB).';
        } elseif (!in_array($mime, $allowed)) {
            $errors['image'] = 'Dozwolone formaty: JPG, PNG, WebP.';
        } else {
            $ext     = pathinfo($file['name'], PATHINFO_EXTENSION);
            $new_img = 'prod_' . uniqid() . '.' . strtolower($ext);
            if (move_uploaded_file($file['tmp_name'], UPLOAD_PATH . $new_img)) {
                // Usuń stare zdjęcie jeśli istnieje
                if ($product['image'] && file_exists(UPLOAD_PATH . $product['image'])) {
                    @unlink(UPLOAD_PATH . $product['image']);
                }
                $image_name = $new_img;
            } else {
                $errors['image'] = 'Błąd podczas zapisu pliku.';
            }
        }
    }

    if (empty($errors)) {
        $slug  = slugify($vals['name']);
        $check = $pdo->prepare('SELECT COUNT(*) FROM products WHERE slug = ? AND id != ?');
        $check->execute([$slug, $id]);
        if ((int)$check->fetchColumn() > 0) { $slug .= '-' . $id; }

        $pdo->prepare(
            'UPDATE products SET
             category_id=?, name=?, slug=?, description=?, price=?, old_price=?,
             stock=?, image=?, badge=?, is_active=?, updated_at=NOW()
             WHERE id=?'
        )->execute([
            (int)$vals['category_id'],
            $vals['name'],
            $slug,
            $vals['description'],
            (float)$vals['price'],
            $vals['old_price'] !== '' ? (float)$vals['old_price'] : null,
            (int)$vals['stock'],
            $image_name,
            $vals['badge'] ?: null,
            (int)$vals['is_active'],
            $id,
        ]);

        flash('success', 'Produkt "' . $vals['name'] . '" został zaktualizowany.');
        redirect('/admin/pages/products.php');
    }
}

$categories = get_categories($pdo);

$page_title       = 'Edytuj produkt';
$admin_breadcrumb = 'Edytuj produkt';
include __DIR__ . '/../../includes/admin_header.php';
?>

<div class="admin-content">
  <div class="admin-page-header">
    <div>
      <h1>Edytuj produkt</h1>
      <p class="admin-page-header__sub">#<?= $id ?> — <?= e($product['name']) ?></p>
    </div>
    <a href="<?= APP_URL ?>/admin/pages/products.php" class="btn btn--ghost">← Wróć do listy</a>
  </div>

  <form method="POST" action="" enctype="multipart/form-data" id="product-form" novalidate>
    <?= csrf_field() ?>

    <div class="admin-form-layout">

      <div class="admin-form-main">

        <div class="admin-panel">
          <div class="admin-panel__header"><h2>Dane podstawowe</h2></div>
          <div class="admin-panel__body">

            <div class="form-group <?= !empty($errors['name']) ? 'form-group--error' : '' ?>">
              <label class="form-label" for="name">Nazwa produktu *</label>
              <input type="text" id="name" name="name" class="form-control"
                     value="<?= e($vals['name']) ?>" required>
              <?php if (!empty($errors['name'])): ?><span class="form-error"><?= e($errors['name']) ?></span><?php endif; ?>
            </div>

            <div class="form-group">
              <label class="form-label" for="description">Opis produktu</label>
              <textarea id="description" name="description"
                        class="form-control form-textarea form-textarea--tall"><?= e($vals['description']) ?></textarea>
            </div>

          </div>
        </div>

        <div class="admin-panel">
          <div class="admin-panel__header"><h2>Ceny i stany magazynowe</h2></div>
          <div class="admin-panel__body">
            <div class="form-row-3">
              <div class="form-group <?= !empty($errors['price']) ? 'form-group--error' : '' ?>">
                <label class="form-label" for="price">Cena (zł) *</label>
                <input type="number" id="price" name="price" class="form-control"
                       value="<?= e($vals['price']) ?>" step="0.01" min="0" required>
                <?php if (!empty($errors['price'])): ?><span class="form-error"><?= e($errors['price']) ?></span><?php endif; ?>
              </div>
              <div class="form-group <?= !empty($errors['old_price']) ? 'form-group--error' : '' ?>">
                <label class="form-label" for="old_price">Cena poprzednia</label>
                <input type="number" id="old_price" name="old_price" class="form-control"
                       value="<?= e($vals['old_price']) ?>" step="0.01" min="0" placeholder="Zostaw puste">
                <?php if (!empty($errors['old_price'])): ?><span class="form-error"><?= e($errors['old_price']) ?></span><?php endif; ?>
              </div>
              <div class="form-group <?= !empty($errors['stock']) ? 'form-group--error' : '' ?>">
                <label class="form-label" for="stock">Stan magazynowy *</label>
                <input type="number" id="stock" name="stock" class="form-control"
                       value="<?= e($vals['stock']) ?>" min="0" required>
                <?php if (!empty($errors['stock'])): ?><span class="form-error"><?= e($errors['stock']) ?></span><?php endif; ?>
              </div>
            </div>
          </div>
        </div>

      </div>

      <div class="admin-form-side">

        <div class="admin-panel">
          <div class="admin-panel__header"><h2>Publikacja</h2></div>
          <div class="admin-panel__body">
            <div class="form-group">
              <label class="form-label">Status</label>
              <div class="toggle-group">
                <label class="toggle-opt">
                  <input type="radio" name="is_active" value="1" <?= $vals['is_active'] ? 'checked' : '' ?>> Aktywny
                </label>
                <label class="toggle-opt">
                  <input type="radio" name="is_active" value="0" <?= !$vals['is_active'] ? 'checked' : '' ?>> Ukryty
                </label>
              </div>
            </div>
            <div class="form-group <?= !empty($errors['category_id']) ? 'form-group--error' : '' ?>">
              <label class="form-label" for="category_id">Kategoria *</label>
              <select id="category_id" name="category_id" class="form-control" required>
                <option value="">— wybierz —</option>
                <?php foreach ($categories as $cat): ?>
                  <option value="<?= (int)$cat['id'] ?>" <?= $vals['category_id'] == $cat['id'] ? 'selected' : '' ?>>
                    <?= e($cat['icon']) ?> <?= e($cat['name']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
              <?php if (!empty($errors['category_id'])): ?><span class="form-error"><?= e($errors['category_id']) ?></span><?php endif; ?>
            </div>
            <div class="form-group">
              <label class="form-label" for="badge">Etykieta (badge)</label>
              <select id="badge" name="badge" class="form-control">
                <option value="">— brak —</option>
                <?php foreach (['BESTSELLER','NOWOŚĆ','TOP','PREMIUM','-10%','-15%','-20%'] as $b): ?>
                  <option value="<?= $b ?>" <?= $vals['badge'] === $b ? 'selected' : '' ?>><?= $b ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
        </div>

        <div class="admin-panel">
          <div class="admin-panel__header"><h2>Zdjęcie produktu</h2></div>
          <div class="admin-panel__body">
            <?php if ($product['image']): ?>
              <div class="current-image">
                <img src="<?= product_image($product['image']) ?>" alt="Aktualne zdjęcie" style="max-width:100%;border-radius:8px;">
                <p class="current-image__note">Wgraj nowe, aby zastąpić aktualne.</p>
              </div>
            <?php endif; ?>
            <div class="form-group <?= !empty($errors['image']) ? 'form-group--error' : '' ?>">
              <div class="upload-area" id="upload-area">
                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                <p>Nowe zdjęcie — <label for="image" class="upload-link">kliknij</label></p>
              </div>
              <input type="file" id="image" name="image" class="upload-input" accept="image/jpeg,image/png,image/webp">
              <div class="upload-preview" id="upload-preview"></div>
              <?php if (!empty($errors['image'])): ?><span class="form-error"><?= e($errors['image']) ?></span><?php endif; ?>
            </div>
          </div>
        </div>

        <button type="submit" class="btn btn--primary btn--full btn--lg">✓ Zaktualizuj produkt</button>

      </div>
    </div>
  </form>
</div>

<?php include __DIR__ . '/../../includes/admin_footer.php'; ?>
