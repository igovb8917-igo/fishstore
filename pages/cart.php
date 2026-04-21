<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/helpers.php';

$page_title = 'Koszyk';
$cart       = cart_get();

include __DIR__ . '/../includes/header.php';
?>

<div class="container">
  <div class="breadcrumb">
    <a href="<?= APP_URL ?>/">Strona główna</a><span>/</span>
    <span>Koszyk</span>
  </div>

  <h1 class="page-title">Twój koszyk
    <span class="page-title__sub">(<?= cart_count() ?> produktów)</span>
  </h1>

  <?php if (empty($cart)): ?>
    <div class="empty-state">
      <span class="empty-state__icon">🛒</span>
      <h3>Twój koszyk jest pusty</h3>
      <p>Nie dodałeś jeszcze żadnych produktów.</p>
      <a href="<?= APP_URL ?>/pages/products.php" class="btn btn--primary btn--lg">Przeglądaj produkty</a>
    </div>
  <?php else: ?>
    <div class="cart-layout">

      <!-- TABELA KOSZYKA -->
      <div class="cart-main">
        <div class="cart-table-wrap">
          <table class="cart-table" id="cart-table">
            <thead>
              <tr>
                <th colspan="2">Produkt</th>
                <th>Cena jedn.</th>
                <th>Ilość</th>
                <th>Suma</th>
                <th></th>
              </tr>
            </thead>
            <tbody id="cart-tbody">
              <?php foreach ($cart as $pid => $item):
                $p = $item['product'] ?? [];
              ?>
              <tr class="cart-row" data-id="<?= (int)$pid ?>">
                <td class="cart-row__img">
                  <a href="<?= APP_URL ?>/pages/product.php?id=<?= (int)$pid ?>">
                    <img src="<?= product_image($p['image'] ?? null) ?>" alt="<?= e($p['name'] ?? '') ?>" width="72" height="54" loading="lazy">
                  </a>
                </td>
                <td class="cart-row__name">
                  <a href="<?= APP_URL ?>/pages/product.php?id=<?= (int)$pid ?>"><?= e($p['name'] ?? 'Produkt') ?></a>
                </td>
                <td class="cart-row__price" data-price="<?= e($p['price'] ?? 0) ?>">
                  <?= price((float)($p['price'] ?? 0)) ?>
                </td>
                <td class="cart-row__qty">
                  <div class="qty-control qty-control--sm">
                    <button class="qty-btn cart-qty-minus" data-id="<?= (int)$pid ?>">−</button>
                    <input type="number" class="qty-input cart-qty-input"
                           value="<?= (int)$item['qty'] ?>"
                           min="1" max="99"
                           data-id="<?= (int)$pid ?>"
                           aria-label="Ilość">
                    <button class="qty-btn cart-qty-plus" data-id="<?= (int)$pid ?>">+</button>
                  </div>
                </td>
                <td class="cart-row__subtotal" data-subtotal="<?= (int)$pid ?>">
                  <?= price((float)($p['price'] ?? 0) * (int)$item['qty']) ?>
                </td>
                <td class="cart-row__remove">
                  <button class="btn-remove cart-remove" data-id="<?= (int)$pid ?>" title="Usuń" aria-label="Usuń produkt">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4h6v2"/></svg>
                  </button>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <div class="cart-actions">
          <a href="<?= APP_URL ?>/pages/products.php" class="btn btn--ghost">
            ← Kontynuuj zakupy
          </a>
          <button id="clear-cart-btn" class="btn btn--danger-outline">
            🗑 Wyczyść koszyk
          </button>
        </div>
      </div>

      <!-- PODSUMOWANIE -->
      <aside class="cart-summary" id="cart-summary">
        <h2 class="cart-summary__title">Podsumowanie</h2>

        <div class="cart-summary__rows">
          <div class="cart-summary__row">
            <span>Produkty (<?= cart_count() ?> szt.)</span>
            <span id="summary-subtotal"><?= price(cart_total()) ?></span>
          </div>
          <div class="cart-summary__row">
            <span>Dostawa</span>
            <span id="summary-shipping">
              <?php if (cart_total() >= 299): ?>
                <span class="text-success">Gratis 🎉</span>
              <?php else: ?>
                12,99 zł
                <small>(gratis od 299 zł)</small>
              <?php endif; ?>
            </span>
          </div>
          <div class="cart-summary__row cart-summary__row--total">
            <strong>Razem</strong>
            <strong id="summary-total">
              <?php
                $total    = cart_total();
                $shipping = $total >= 299 ? 0 : 12.99;
                echo price($total + $shipping);
              ?>
            </strong>
          </div>
        </div>

        <?php if (cart_total() < 299): ?>
          <div class="cart-summary__free-shipping" id="free-shipping-bar">
            <span>Do darmowej dostawy brakuje: <strong><?= price(299 - cart_total()) ?></strong></span>
            <div class="progress-bar">
              <div class="progress-bar__fill" style="width: <?= min(100, round((cart_total()/299)*100)) ?>%"></div>
            </div>
          </div>
        <?php endif; ?>

        <a href="<?= APP_URL ?>/pages/checkout.php" class="btn btn--primary btn--full btn--lg">
          Przejdź do kasy →
        </a>
        <div class="cart-summary__secure">
          🔒 Bezpieczne płatności SSL
        </div>
      </aside>

    </div><!-- /cart-layout -->
  <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
