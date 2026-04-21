<?php
// includes/product_card.php
// Wymaga zmiennej $p (tablica z danymi produktu)
?>
<article class="product-card">
  <?php if (!empty($p['badge'])): ?>
    <span class="product-card__badge"><?= e($p['badge']) ?></span>
  <?php endif; ?>
  <?php if (!empty($p['old_price'])): ?>
    <span class="product-card__sale">PROMOCJA</span>
  <?php endif; ?>

  <a href="<?= APP_URL ?>/pages/product.php?id=<?= (int)$p['id'] ?>" class="product-card__img-wrap" tabindex="-1">
    <img
      src="<?= product_image($p['image'] ?? null) ?>"
      alt="<?= e($p['name']) ?>"
      class="product-card__img"
      loading="lazy"
      width="320" height="240"
    >
  </a>

  <div class="product-card__body">
    <div class="product-card__cat"><?= e($p['cat_name'] ?? $p['category_name'] ?? '') ?></div>
    <h3 class="product-card__name">
      <a href="<?= APP_URL ?>/pages/product.php?id=<?= (int)$p['id'] ?>"><?= e($p['name']) ?></a>
    </h3>

    <?php if (!empty($p['rating_count'])): ?>
      <div class="product-card__rating">
        <?= stars_html((float)$p['rating'], (int)$p['rating_count']) ?>
      </div>
    <?php endif; ?>

    <div class="product-card__price-row">
      <div class="product-card__prices">
        <?php if (!empty($p['old_price'])): ?>
          <span class="price--old"><?= price((float)$p['old_price']) ?></span>
        <?php endif; ?>
        <span class="price--current"><?= price((float)$p['price']) ?></span>
      </div>

      <?php if ((int)($p['stock'] ?? 0) > 0): ?>
        <button
          class="btn btn--cart btn--icon"
          data-add-to-cart="<?= (int)$p['id'] ?>"
          title="Dodaj do koszyka"
          aria-label="Dodaj <?= e($p['name']) ?> do koszyka"
        >
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
        </button>
      <?php else: ?>
        <span class="badge badge--out">Brak</span>
      <?php endif; ?>
    </div>
  </div>
</article>
