</main><!-- /main-content -->

<!-- ========== FOOTER ========== -->
<footer class="footer">
  <div class="container footer__grid">

    <div class="footer__col footer__brand">
      <a href="<?= APP_URL ?>/" class="logo logo--footer">
        <span class="logo__icon">🎣</span>
        <span class="logo__text">Fish<em>Store</em></span>
      </a>
      <p>Profesjonalny sklep wędkarski. Sprzęt i akcesoria dla pasjonatów połowów — od spinningowania po karpiowe noce.</p>
      <div class="footer__social">
        <a href="#" class="social-btn" aria-label="Facebook">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/></svg>
        </a>
        <a href="#" class="social-btn" aria-label="Instagram">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="2" width="20" height="20" rx="5" ry="5"/><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"/></svg>
        </a>
        <a href="#" class="social-btn" aria-label="YouTube">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M22.54 6.42a2.78 2.78 0 0 0-1.94-1.96C18.88 4 12 4 12 4s-6.88 0-8.6.46A2.78 2.78 0 0 0 1.46 6.42 29 29 0 0 0 1 12a29 29 0 0 0 .46 5.58A2.78 2.78 0 0 0 3.4 19.54C5.12 20 12 20 12 20s6.88 0 8.6-.46a2.78 2.78 0 0 0 1.94-1.96A29 29 0 0 0 23 12a29 29 0 0 0-.46-5.58z"/><polygon fill="#000" points="9.75 15.02 15.5 12 9.75 8.98 9.75 15.02" style="fill:var(--bg-primary)"/></svg>
        </a>
      </div>
    </div>

    <div class="footer__col">
      <h4 class="footer__title">Sklep</h4>
      <ul class="footer__links">
        <?php foreach (get_categories($pdo) as $cat): ?>
          <li><a href="<?= APP_URL ?>/pages/products.php?category=<?= e($cat['slug']) ?>"><?= e($cat['icon']) ?> <?= e($cat['name']) ?></a></li>
        <?php endforeach; ?>
      </ul>
    </div>

    <div class="footer__col">
      <h4 class="footer__title">Konto</h4>
      <ul class="footer__links">
        <?php if (is_logged_in()): ?>
          <li><a href="<?= APP_URL ?>/pages/orders.php">Moje zamówienia</a></li>
          <li><a href="<?= APP_URL ?>/pages/logout.php">Wyloguj się</a></li>
        <?php else: ?>
          <li><a href="<?= APP_URL ?>/pages/login.php">Zaloguj się</a></li>
          <li><a href="<?= APP_URL ?>/pages/register.php">Rejestracja</a></li>
        <?php endif; ?>
        <li><a href="<?= APP_URL ?>/pages/cart.php">Koszyk</a></li>
      </ul>
    </div>

    <div class="footer__col">
      <h4 class="footer__title">Informacje</h4>
      <ul class="footer__links">
        <li><a href="#">O sklepie</a></li>
        <li><a href="#">Regulamin</a></li>
        <li><a href="#">Polityka prywatności</a></li>
        <li><a href="#">Dostawa i płatności</a></li>
        <li><a href="#">Zwroty i reklamacje</a></li>
        <li><a href="#">Kontakt</a></li>
      </ul>
    </div>

  </div>

  <div class="footer__bottom">
    <div class="container footer__bottom-inner">
      <span>© <?= date('Y') ?> FishStore. Wszelkie prawa zastrzeżone.</span>
      <div class="footer__payments">
        <span class="payment-badge">VISA</span>
        <span class="payment-badge">Mastercard</span>
        <span class="payment-badge">BLIK</span>
        <span class="payment-badge">Przelew</span>
      </div>
    </div>
  </div>
</footer>

<script src="<?= APP_URL ?>/assets/js/main.js"></script>
</body>
</html>
