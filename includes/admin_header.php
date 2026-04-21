<!DOCTYPE html>
<html lang="pl" data-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($page_title ?? 'Admin') ?> — FishStore Admin</title>
  <meta name="app-url" content="<?= APP_URL ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:ital,wght@0,300;0,500;0,700;1,300&family=Barlow:wght@300;400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/admin.css">
</head>
<body class="admin-body">

<div class="admin-layout">

  <!-- ===== SIDEBAR ===== -->
  <aside class="admin-sidebar" id="admin-sidebar">
    <div class="admin-sidebar__logo">
      <a href="<?= APP_URL ?>/admin/" class="logo">
        <span class="logo__icon">🎣</span>
        <span class="logo__text">Fish<em>Store</em></span>
      </a>
      <span class="admin-sidebar__label">Panel Admina</span>
    </div>

    <nav class="admin-nav" aria-label="Nawigacja admina">
      <div class="admin-nav__section">
        <span class="admin-nav__section-title">Główne</span>
        <a href="<?= APP_URL ?>/admin/" class="admin-nav__link <?= (basename($_SERVER['PHP_SELF']) === 'index.php' && strpos($_SERVER['PHP_SELF'], 'admin') !== false) ? 'admin-nav__link--active' : '' ?>">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/></svg>
          Dashboard
        </a>
      </div>

      <div class="admin-nav__section">
        <span class="admin-nav__section-title">Sklep</span>
        <a href="<?= APP_URL ?>/admin/pages/products.php" class="admin-nav__link <?= (basename($_SERVER['PHP_SELF']) === 'products.php') ? 'admin-nav__link--active' : '' ?>">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
          Produkty
        </a>
        <a href="<?= APP_URL ?>/admin/pages/products_add.php" class="admin-nav__link <?= (basename($_SERVER['PHP_SELF']) === 'products_add.php') ? 'admin-nav__link--active' : '' ?>">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="16"/><line x1="8" y1="12" x2="16" y2="12"/></svg>
          Dodaj produkt
        </a>
        <a href="<?= APP_URL ?>/admin/pages/categories.php" class="admin-nav__link <?= (basename($_SERVER['PHP_SELF']) === 'categories.php') ? 'admin-nav__link--active' : '' ?>">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/></svg>
          Kategorie
        </a>
        <a href="<?= APP_URL ?>/admin/pages/orders.php" class="admin-nav__link <?= (basename($_SERVER['PHP_SELF']) === 'orders.php') ? 'admin-nav__link--active' : '' ?>">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
          Zamówienia
          <?php
            $pending_cnt = $pdo->query("SELECT COUNT(*) FROM orders WHERE status='pending'")->fetchColumn();
            if ($pending_cnt > 0): ?>
            <span class="admin-nav__badge"><?= $pending_cnt ?></span>
          <?php endif; ?>
        </a>
        <a href="<?= APP_URL ?>/admin/pages/users.php" class="admin-nav__link <?= (basename($_SERVER['PHP_SELF']) === 'users.php') ? 'admin-nav__link--active' : '' ?>">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>
          Użytkownicy
        </a>
      </div>

      <div class="admin-nav__section">
        <span class="admin-nav__section-title">Konto</span>
        <a href="<?= APP_URL ?>/" class="admin-nav__link" target="_blank">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 8 8 12 12 16"/><line x1="16" y1="12" x2="8" y2="12"/></svg>
          Powrót do sklepu
        </a>
        <a href="<?= APP_URL ?>/pages/logout.php" class="admin-nav__link admin-nav__link--logout">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
          Wyloguj się
        </a>
      </div>
    </nav>
  </aside>

  <!-- ===== MAIN AREA ===== -->
  <div class="admin-main">

    <!-- Top bar -->
    <header class="admin-topbar">
      <button class="admin-topbar__toggle" id="sidebar-toggle" aria-label="Przełącz sidebar">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
      </button>
      <div class="admin-topbar__breadcrumb">
        <a href="<?= APP_URL ?>/admin/">Admin</a>
        <?php if (isset($admin_breadcrumb)): ?>
          <span>/</span> <span><?= e($admin_breadcrumb) ?></span>
        <?php endif; ?>
      </div>
      <div class="admin-topbar__user">
        <span class="admin-topbar__avatar"><?= mb_substr($_SESSION['user_name'] ?? 'A', 0, 1) ?></span>
        <span><?= e($_SESSION['user_name'] ?? '') ?></span>
      </div>
    </header>

    <!-- Flash messages -->
    <?= render_flashes() ?>
