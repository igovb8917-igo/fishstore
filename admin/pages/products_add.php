<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_admin();

$errors = [];
$vals   = [
    'name'        => '',
    'category_id' => '',
    'price'       => '',
    'old_price'   => '',
    'stock'       => '0',
    'badge'       => '',
    'description' => '',
    'is_active'   => '1',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    foreach (array_keys($vals) as $k) {
        $vals[$k] = trim($_POST[$k] ?? '');
    }

    // Walidacja
    if (mb_strlen($vals['name']) < 3)     { $errors['name']        = 'Nazwa musi mieć co najmniej 3 znaki.'; }
    if (empty($vals['category_id']))       { $errors['category_id'] = 'Wybierz kategorię.'; }
    if (!is_numeric($vals['price']) || (float)$vals['price'] <= 0) {
        $errors['price'] = 'Podaj prawidłową cenę.';
    }
    if ($vals['old_price'] !== '' && (!is_numeric($vals['old_price']) || (float)$vals['old_price'] <= 0)) {
        $errors['old_price'] = 'Podaj prawidłową cenę poprzednią.';
    }
    if (!ctype_digit($vals['stock']))      { $errors['stock']       = 'Stan musi być liczbą całkowitą.'; }

    // Upload zdjęcia
    $image_name = null;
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
            $ext        = pathinfo($file['name'], PATHINFO_EXTENSION);
            $image_name = 'prod_' . uniqid() . '.' . strtolower($ext);
            if (!move_uploaded_file($file['tmp_name'], UPLOAD_PATH . $image_name)) {
                $errors['image'] = 'Błąd podczas zapisu pliku.';
                $image_name      = null;
            }
        }
    }

    if (empty($errors)) {
        $slug = slugify($vals['name']);
        // Upewnij się że slug jest unikalny
        $check = $pdo->prepare('SELECT COUNT(*) FROM products WHERE slug = ?');
        $check->execute([$slug]);
        if ((int)$check->fetchColumn() > 0) { $slug .= '-' . time(); }

        $pdo->prepare(
            'INSERT INTO products
             (category_id, name, slug, description, price, old_price, stock, image, badge, is_active)
             VALUES (?,?,?,?,?,?,?,?,?,?)'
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
        ]);

        flash('success', 'Produkt "' . $vals['name'] . '" został dodany.');
        redirect('/admin/pages/products.php');
    }
}

$categories = get_categories($pdo);

$page_title       = 'Dodaj produkt';
$admin_breadcrumb = 'Dodaj produkt';
include __DIR__ . '/../../includes/admin_header.php';
?>

<div class="admin-content">
  <div class="admin-page-header">
    <div>
      <h1>Dodaj nowy produkt</h1>
    </div>
    <a href="<?= APP_URL ?>/admin/pages/products.php" class="btn btn--ghost">← Wróć do listy</a>
  </div>

  <form method="POST" action="" enctype="multipart/form-data" id="product-form" novalidate>
    <?= csrf_field() ?>

    <div class="admin-form-layout">

      <!-- LEWA KOLUMNA — dane podstawowe -->
      <div class="admin-form-main">

        <div class="admin-panel">
          <div class="admin-panel__header"><h2>Dane podstawowe</h2></div>
          <div class="admin-panel__body">

            <div class="form-group <?= !empty($errors['name']) ? 'form-group--error' : '' ?>">
              <label class="form-label" for="name">Nazwa produktu *</label>
              <input type="text" id="name" name="name" class="form-control"
                     value="<?= e($vals['name']) ?>" placeholder="Wędka Spinningowa ProCast 270" required>
              <?php if (!empty($errors['name'])): ?><span class="form-error"><?= e($errors['name']) ?></span><?php endif; ?>
            </div>

            <div class="form-group">
              <label class="form-label" for="description">Opis produktu</label>
              <textarea id="description" name="description" class="form-control form-textarea form-textarea--tall"
                        placeholder="Szczegółowy opis produktu…"><?= e($vals['description']) ?></textarea>
            </div>

          </div>
        </div>

        <div class="admin-panel">
          <div class="admin-panel__header"><h2>Ceny i stany magazynowe</h2></div>
          <div class="admin-panel__body">

            <div class="form-row-3">
              <div class="form-group <?= !empty($errors['price']) ? 'form-group--error' : '' ?>">
                <label class="form-label" for="price">Cena aktualna (zł) *</label>
                <input type="number" id="price" name="price" class="form-control"
                       value="<?= e($vals['price']) ?>" step="0.01" min="0" placeholder="99.99" required>
                <?php if (!empty($errors['price'])): ?><span class="form-error"><?= e($errors['price']) ?></span><?php endif; ?>
              </div>
              <div class="form-group <?= !empty($errors['old_price']) ? 'form-group--error' : '' ?>">
                <label class="form-label" for="old_price">Cena poprzednia (promocja)</label>
                <input type="number" id="old_price" name="old_price" class="form-control"
                       value="<?= e($vals['old_price']) ?>" step="0.01" min="0" placeholder="Zostaw puste">
                <?php if (!empty($errors['old_price'])): ?><span class="form-error"><?= e($errors['old_price']) ?></span><?php endif; ?>
              </div>
              <div class="form-group <?= !empty($errors['stock']) ? 'form-group--error' : '' ?>">
                <label class="form-label" for="stock">Stan magazynowy (szt.) *</label>
                <input type="number" id="stock" name="stock" class="form-control"
                       value="<?= e($vals['stock']) ?>" min="0" placeholder="0" required>
                <?php if (!empty($errors['stock'])): ?><span class="form-error"><?= e($errors['stock']) ?></span><?php endif; ?>
              </div>
            </div>

          </div>
        </div>

      </div>

      <!-- PRAWA KOLUMNA — meta -->
      <div class="admin-form-side">

        <div class="admin-panel">
          <div class="admin-panel__header"><h2>Publikacja</h2></div>
          <div class="admin-panel__body">

            <div class="form-group">
              <label class="form-label">Status</label>
              <div class="toggle-group">
                <label class="toggle-opt">
                  <input type="radio" name="is_active" value="1" <?= $vals['is_active'] == '1' ? 'checked' : '' ?>> Aktywny
                </label>
                <label class="toggle-opt">
                  <input type="radio" name="is_active" value="0" <?= $vals['is_active'] == '0' ? 'checked' : '' ?>> Ukryty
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
                <?php foreach (['BESTSELLER','NOWOŚĆ','TOP','PREMIUM'] as $b): ?>
                  <option value="<?= $b ?>" <?= $vals['badge'] === $b ? 'selected' : '' ?>><?= $b ?></option>
                <?php endforeach; ?>
              </select>
            </div>

          </div>
        </div>

        <div class="admin-panel">
          <div class="admin-panel__header"><h2>Zdjęcie produktu</h2></div>
          <div class="admin-panel__body">

            <div class="form-group <?= !empty($errors['image']) ? 'form-group--error' : '' ?>">
              <div class="upload-area" id="upload-area">
                <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                <p>Przeciągnij plik lub <label for="image" class="upload-link">kliknij</label></p>
                <span class="upload-hint">JPG, PNG, WebP — max <?= UPLOAD_MAX_MB ?>MB</span>
              </div>
              <input type="file" id="image" name="image" class="upload-input" accept="image/jpeg,image/png,image/webp">
              <div class="upload-preview" id="upload-preview"></div>
              <?php if (!empty($errors['image'])): ?><span class="form-error"><?= e($errors['image']) ?></span><?php endif; ?>
            </div>

          </div>
        </div>

        <button type="submit" class="btn btn--primary btn--full btn--lg">
          ✓ Zapisz produkt
        </button>

      </div>
    </div>
  </form>
</div>

<?php include __DIR__ . '/../../includes/admin_footer.php'; ?>
