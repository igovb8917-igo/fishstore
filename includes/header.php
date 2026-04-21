<!DOCTYPE html>
<html lang="pl" data-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($page_title ?? APP_NAME) ?> — FishStore</title>
  <meta name="description" content="<?= e($page_desc ?? 'Profesjonalny sklep wedkarski FishStore — wedki, kolowrotki, przynety i akcesoria.') ?>">
  <meta name="app-url" content="<?= APP_URL ?>">
  <meta name="csrf-token" content="<?= csrf_token() ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:ital,wght@0,300;0,500;0,700;1,300&family=Barlow:wght@300;400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
</head>
<body>

<!-- ========== TOPBAR ========== -->
<div class="topbar">
  <div class="container topbar__inner">
    <span>📦 Darmowa dostawa od 299 zł</span>
    <span class="topbar__sep">|</span>
    <span>📞 Infolinia: 800 100 200</span>
    <span class="topbar__sep">|</span>
    <?php if (is_logged_in()): ?>
      <span>Witaj, <strong><?= e($_SESSION['user_name']) ?></strong></span>
      <?php if (is_admin()): ?>
        <a href="<?= APP_URL ?>/admin/" class="topbar__link">⚙ Admin</a>
      <?php endif; ?>
      <a href="<?= APP_URL ?>/pages/logout.php" class="topbar__link">Wyloguj</a>
    <?php else: ?>
      <a href="<?= APP_URL ?>/pages/login.php"    class="topbar__link">Zaloguj się</a>
      <a href="<?= APP_URL ?>/pages/register.php" class="topbar__link">Rejestracja</a>
    <?php endif; ?>
  </div>
</div>

<!-- ========== HEADER / NAV ========== -->
<header class="header">
  <div class="container header__inner">

    <!-- Logo -->
    <a href="<?= APP_URL ?>/" class="logo">
      <span class="logo__icon">🎣</span>
      <span class="logo__text">Fish<em>Store</em></span>
    </a>

    <!-- Wyszukiwarka -->
    <form class="header__search" action="<?= APP_URL ?>/pages/products.php" method="GET" role="search">
      <input
        type="search"
        name="q"
        class="search__input"
        placeholder="Szukaj wędek, przynęt, akcesoriów…"
        value="<?= e($_GET['q'] ?? '') ?>"
        autocomplete="off"
        aria-label="Szukaj produktów"
      >
      <button type="submit" class="search__btn" aria-label="Szukaj">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
      </button>
    </form>

    <!-- Akcje prawe -->
    <div class="header__actions">
      <?php if (is_logged_in()): ?>
        <a href="<?= APP_URL ?>/pages/orders.php" class="header__action" title="Moje zamówienia">
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
          <span>Zamówienia</span>
        </a>
      <?php endif; ?>

      <a href="<?= APP_URL ?>/pages/cart.php" class="header__action header__cart" title="Koszyk">
        <span class="cart-icon">
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
          <span class="cart-badge" id="cart-count"><?= cart_count() ?: '' ?></span>
        </span>
        <span>Koszyk</span>
      </a>
    </div>

    <!-- Mobile hamburger -->
    <button class="header__burger" id="nav-toggle" aria-label="Otwórz menu" aria-expanded="false">
      <span></span><span></span><span></span>
    </button>

  </div>

  <!-- ---- Mega nav / kategorie ---- -->
  <nav class="main-nav" id="main-nav" aria-label="Kategorie produktów">
    <div class="container main-nav__inner">
      <a href="<?= APP_URL ?>/" class="main-nav__link">Strona główna</a>
      <a href="<?= APP_URL ?>/pages/products.php" class="main-nav__link main-nav__link--all">Wszystkie produkty</a>
      <?php foreach (get_categories($pdo) as $cat): ?>
        <a href="<?= APP_URL ?>/pages/products.php?category=<?= e($cat['slug']) ?>"
           class="main-nav__link <?= (($_GET['category'] ?? '') === $cat['slug']) ? 'main-nav__link--active' : '' ?>">
          <?= e($cat['icon']) ?> <?= e($cat['name']) ?>
        </a>
      <?php endforeach; ?>
    </div>
  </nav>
</header>

<!-- ========== FLASH MESSAGES ========== -->
<?= render_flashes() ?>

<!-- ========== MAIN ========== -->
<main class="main-content">
