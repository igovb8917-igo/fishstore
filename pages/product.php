<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/helpers.php';

$id = (int)($_GET['id'] ?? 0);
if ($id < 1) { redirect('/pages/products.php'); }

$stmt = $pdo->prepare(
    'SELECT p.*, c.name AS cat_name, c.slug AS cat_slug, c.icon AS cat_icon
     FROM products p JOIN categories c ON c.id = p.category_id
     WHERE p.id = ? AND p.is_active = 1'
);
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    http_response_code(404);
    flash('error', 'Produkt nie istnieje lub został usunięty.');
    redirect('/pages/products.php');
}

// Podobne produkty
$related = $pdo->prepare(
    'SELECT p.*, c.name AS cat_name FROM products p
     JOIN categories c ON c.id = p.category_id
     WHERE p.category_id = ? AND p.id != ? AND p.is_active = 1
     ORDER BY p.rating DESC LIMIT 4'
);
$related->execute([$product['category_id'], $product['id']]);
$related_products = $related->fetchAll();

$page_title = $product['name'];
$page_desc  = truncate($product['description'] ?? '', 150);

include __DIR__ . '/../includes/header.php';
?>

<div class="container">

  <!-- Breadcrumb -->
  <nav class="breadcrumb">
    <a href="<?= APP_URL ?>/">Strona główna</a><span>/</span>
    <a href="<?= APP_URL ?>/pages/products.php">Produkty</a><span>/</span>
    <a href="<?= APP_URL ?>/pages/products.php?category=<?= e($product['cat_slug']) ?>">
      <?= e($product['cat_icon']) ?> <?= e($product['cat_name']) ?>
    </a>
    <span>/</span>
    <span><?= e($product['name']) ?></span>
  </nav>

  <!-- Product Layout -->
  <div class="product-detail">

    <!-- Gallery -->
    <div class="product-detail__gallery">
      <div class="product-detail__img-main">
        <img
          src="<?= product_image($product['image']) ?>"
          alt="<?= e($product['name']) ?>"
          id="main-img"
          width="560" height="420"
        >
        <?php if (!empty($product['badge'])): ?>
          <span class="product-card__badge product-card__badge--lg"><?= e($product['badge']) ?></span>
        <?php endif; ?>
      </div>
    </div>

    <!-- Info -->
    <div class="product-detail__info">
      <div class="product-detail__cat-link">
        <a href="<?= APP_URL ?>/pages/products.php?category=<?= e($product['cat_slug']) ?>">
          <?= e($product['cat_icon']) ?> <?= e($product['cat_name']) ?>
        </a>
      </div>

      <h1 class="product-detail__name"><?= e($product['name']) ?></h1>

      <?php if ($product['rating_count'] > 0): ?>
        <div class="product-detail__rating">
          <?= stars_html((float)$product['rating'], (int)$product['rating_count']) ?>
        </div>
      <?php endif; ?>

      <!-- Ceny -->
      <div class="product-detail__price-block">
        <?php if (!empty($product['old_price'])): ?>
          <span class="price--old price--old-lg"><?= price((float)$product['old_price']) ?></span>
          <?php
            $discount = round((1 - $product['price'] / $product['old_price']) * 100);
            echo "<span class='badge badge--discount'>-{$discount}%</span>";
          ?>
        <?php endif; ?>
        <div class="price--current price--current-lg"><?= price((float)$product['price']) ?></div>
      </div>

      <!-- Dostępność -->
      <?php if ($product['stock'] > 0): ?>
        <div class="product-detail__stock product-detail__stock--yes">
          <span>✓</span> Dostępny (<?= (int)$product['stock'] ?> szt.)
        </div>
      <?php else: ?>
        <div class="product-detail__stock product-detail__stock--no">✕ Chwilowo niedostępny</div>
      <?php endif; ?>

      <!-- Opis skrócony -->
      <div class="product-detail__short-desc">
        <?= nl2br(e(truncate($product['description'] ?? '', 200))) ?>
      </div>

      <!-- Dodaj do koszyka -->
      <?php if ($product['stock'] > 0): ?>
        <div class="product-detail__add-row">
          <div class="qty-control">
            <button class="qty-btn" id="qty-minus" aria-label="Zmniejsz ilość">−</button>
            <input type="number" id="qty-input" class="qty-input" value="1" min="1" max="<?= (int)$product['stock'] ?>" aria-label="Ilość">
            <button class="qty-btn" id="qty-plus" aria-label="Zwiększ ilość">+</button>
          </div>
          <button
            class="btn btn--primary btn--lg product-add-btn"
            data-add-to-cart="<?= (int)$product['id'] ?>"
            data-use-qty="true"
          >
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
            Dodaj do koszyka
          </button>
        </div>
      <?php endif; ?>

      <!-- Meta danych -->
      <div class="product-detail__meta">
        <dl>
          <dt>Kategoria:</dt>
          <dd><a href="<?= APP_URL ?>/pages/products.php?category=<?= e($product['cat_slug']) ?>"><?= e($product['cat_name']) ?></a></dd>
          <dt>ID produktu:</dt>
          <dd>#<?= (int)$product['id'] ?></dd>
        </dl>
      </div>
    </div>
  </div>

  <!-- Pełny opis -->
  <?php if (!empty($product['description'])): ?>
    <div class="product-tabs">
      <div class="product-tabs__nav">
        <button class="product-tab__btn product-tab__btn--active" data-tab="description">Opis produktu</button>
        <button class="product-tab__btn" data-tab="shipping">Dostawa i zwroty</button>
      </div>
      <div class="product-tab__content" id="tab-description">
        <p class="product-detail__full-desc"><?= nl2br(e($product['description'])) ?></p>
      </div>
      <div class="product-tab__content product-tab__content--hidden" id="tab-shipping">
        <ul class="shipping-list">
          <li>🚚 Dostawa Inpost Paczkomat: <strong>12,99 zł</strong> (Darmowa od 299 zł)</li>
          <li>🚚 Kurier DPD: <strong>14,99 zł</strong></li>
          <li>🏪 Odbiór w punkcie: <strong>9,99 zł</strong></li>
          <li>🔄 Zwrot do 30 dni od daty zakupu</li>
          <li>✉️ Reklamacje: sklep@fishstore.pl</li>
        </ul>
      </div>
    </div>
  <?php endif; ?>

  <!-- Podobne produkty -->
  <?php if (!empty($related_products)): ?>
    <div class="section">
      <div class="section-header">
        <h2 class="section-title">Podobne produkty</h2>
        <a href="<?= APP_URL ?>/pages/products.php?category=<?= e($product['cat_slug']) ?>" class="section-link">Więcej w tej kategorii →</a>
      </div>
      <div class="products-grid">
        <?php foreach ($related_products as $p): ?>
          <?php include __DIR__ . '/../includes/product_card.php'; ?>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endif; ?>

</div>

<script>
// Kontroler ilości
const qtyInput = document.getElementById('qty-input');
const qtyMinus = document.getElementById('qty-minus');
const qtyPlus  = document.getElementById('qty-plus');

if (qtyInput && qtyMinus && qtyPlus) {
  qtyMinus.addEventListener('click', () => {
    qtyInput.value = Math.max(1, parseInt(qtyInput.value) - 1);
  });
  qtyPlus.addEventListener('click', () => {
    const max = parseInt(qtyInput.getAttribute('max')) || 999;
    qtyInput.value = Math.min(max, parseInt(qtyInput.value) + 1);
  });
}

// Zakładki
document.querySelectorAll('.product-tab__btn').forEach(btn => {
  btn.addEventListener('click', () => {
    document.querySelectorAll('.product-tab__btn').forEach(b => b.classList.remove('product-tab__btn--active'));
    document.querySelectorAll('.product-tab__content').forEach(c => c.classList.add('product-tab__content--hidden'));
    btn.classList.add('product-tab__btn--active');
    document.getElementById('tab-' + btn.dataset.tab).classList.remove('product-tab__content--hidden');
  });
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
