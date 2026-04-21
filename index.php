<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/helpers.php';

$page_title = 'Strona główna';

// Produkty na featured (bestsellery + nowości)
$featured = $pdo->query(
    "SELECT p.*, c.name AS cat_name
     FROM products p JOIN categories c ON c.id = p.category_id
     WHERE p.is_active = 1 AND p.badge IN ('BESTSELLER','NOWOŚĆ','TOP')
     ORDER BY p.rating DESC, p.rating_count DESC LIMIT 8"
)->fetchAll();

// Ostatnio dodane
$newest = $pdo->query(
    "SELECT p.*, c.name AS cat_name
     FROM products p JOIN categories c ON c.id = p.category_id
     WHERE p.is_active = 1
     ORDER BY p.created_at DESC LIMIT 4"
)->fetchAll();

$categories = get_categories($pdo);

include __DIR__ . '/includes/header.php';
?>

<!-- ========== HERO ========== -->
<section class="hero">
  <div class="hero__bg">
    <div class="hero__orb hero__orb--1"></div>
    <div class="hero__orb hero__orb--2"></div>
  </div>
  <div class="container hero__content">
    <div class="hero__kicker">Sezon 2025 już trwa 🎣</div>
    <h1 class="hero__headline">
      Sprzęt dla<br>
      <em>prawdziwych</em><br>
      wędkarzy
    </h1>
    <p class="hero__sub">Profesjonalne wędki, kołowrotki i akcesoria.<br>Szybka dostawa · Najniższe ceny · Gwarancja jakości</p>
    <div class="hero__ctas">
      <a href="<?= APP_URL ?>/pages/products.php" class="btn btn--primary btn--lg">
        Przeglądaj produkty
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
      </a>
      <a href="#categories" class="btn btn--ghost btn--lg">Kategorie</a>
    </div>
    <div class="hero__stats">
      <div class="hero__stat"><span class="hero__stat-num">2 400+</span><span>produktów</span></div>
      <div class="hero__stat"><span class="hero__stat-num">48h</span><span>dostawa</span></div>
      <div class="hero__stat"><span class="hero__stat-num">4.9★</span><span>ocena</span></div>
    </div>
  </div>
</section>

<!-- ========== KATEGORIE ========== -->
<section class="section" id="categories">
  <div class="container">
    <div class="section-header">
      <h2 class="section-title">Kategorie</h2>
      <a href="<?= APP_URL ?>/pages/products.php" class="section-link">Wszystkie →</a>
    </div>
    <div class="categories-grid">
      <?php foreach ($categories as $cat): ?>
        <a href="<?= APP_URL ?>/pages/products.php?category=<?= e($cat['slug']) ?>" class="cat-card">
          <span class="cat-card__icon"><?= e($cat['icon']) ?></span>
          <span class="cat-card__name"><?= e($cat['name']) ?></span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ========== WYRÓŻNIONE PRODUKTY ========== -->
<section class="section section--alt">
  <div class="container">
    <div class="section-header">
      <h2 class="section-title">Polecane produkty</h2>
      <a href="<?= APP_URL ?>/pages/products.php" class="section-link">Zobacz wszystkie →</a>
    </div>
    <div class="products-grid">
      <?php foreach ($featured as $p): ?>
        <?php include __DIR__ . '/includes/product_card.php'; ?>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ========== BANER PROMO ========== -->
<section class="promo-banner">
  <div class="container promo-banner__inner">
    <div class="promo-banner__text">
      <div class="promo-banner__kicker">Limitowana oferta</div>
      <h2>Połów sezonu zaczyna się tutaj</h2>
      <p>Skorzystaj z darmowej dostawy przy zamówieniach powyżej 299 zł.</p>
      <a href="<?= APP_URL ?>/pages/products.php" class="btn btn--primary">Skorzystaj teraz</a>
    </div>
    <div class="promo-banner__deco">
      <div class="promo-deco-ring"></div>
      <span class="promo-deco-emoji">🎣</span>
    </div>
  </div>
</section>

<!-- ========== NOWOŚCI ========== -->
<section class="section">
  <div class="container">
    <div class="section-header">
      <h2 class="section-title">Nowości</h2>
      <a href="<?= APP_URL ?>/pages/products.php?sort=newest" class="section-link">Zobacz wszystkie →</a>
    </div>
    <div class="products-grid products-grid--4">
      <?php foreach ($newest as $p): ?>
        <?php include __DIR__ . '/includes/product_card.php'; ?>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ========== USP PASY ========== -->
<section class="usp-strip">
  <div class="container usp-strip__inner">
    <div class="usp">
      <span class="usp__icon">🚚</span>
      <div><strong>Darmowa dostawa</strong><span>Zamówienia od 299 zł</span></div>
    </div>
    <div class="usp">
      <span class="usp__icon">🔄</span>
      <div><strong>30 dni na zwrot</strong><span>Bez pytań</span></div>
    </div>
    <div class="usp">
      <span class="usp__icon">🛡️</span>
      <div><strong>Gwarancja jakości</strong><span>Tylko oryginalne marki</span></div>
    </div>
    <div class="usp">
      <span class="usp__icon">📞</span>
      <div><strong>Wsparcie 7 dni</strong><span>Chętnie pomożemy</span></div>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
