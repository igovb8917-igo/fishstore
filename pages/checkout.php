<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/helpers.php';

$cart = cart_get();
if (empty($cart)) {
    flash('warning', 'Koszyk jest pusty. Dodaj produkty, by przejść do kasy.');
    redirect('/pages/products.php');
}

$errors = [];
$vals   = [
    'first_name'  => '',
    'last_name'   => '',
    'email'       => is_logged_in() ? ($_SESSION['user_email'] ?? '') : '',
    'phone'       => '',
    'address'     => '',
    'city'        => '',
    'postal_code' => '',
    'notes'       => '',
];

// Prefill dla zalogowanych
if (is_logged_in()) {
    $user_row = $pdo->prepare('SELECT * FROM users WHERE id=?');
    $user_row->execute([$_SESSION['user_id']]);
    $u = $user_row->fetch();
    if ($u) {
        $vals['email'] = $u['email'];
        $vals['phone'] = $u['phone'] ?? '';
        $names = explode(' ', $u['name'], 2);
        $vals['first_name'] = $names[0] ?? '';
        $vals['last_name']  = $names[1] ?? '';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    // Zbierz dane
    foreach (array_keys($vals) as $key) {
        $vals[$key] = trim($_POST[$key] ?? '');
    }

    // Walidacja
    $required = ['first_name','last_name','email','phone','address','city','postal_code'];
    $labels   = [
        'first_name'  => 'Imię',
        'last_name'   => 'Nazwisko',
        'email'       => 'E-mail',
        'phone'       => 'Telefon',
        'address'     => 'Adres',
        'city'        => 'Miasto',
        'postal_code' => 'Kod pocztowy',
    ];

    foreach ($required as $field) {
        if (empty($vals[$field])) {
            $errors[$field] = 'Pole " . $labels[$field] . " jest wymagane.';
        }
    }

    if (!empty($vals['email']) && !filter_var($vals['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Podaj prawidłowy adres e-mail.';
    }

    if (!empty($vals['postal_code']) && !preg_match('/^\d{2}-\d{3}$/', $vals['postal_code'])) {
        $errors['postal_code'] = 'Kod pocztowy musi być w formacie 00-000.';
    }

    if (empty($errors)) {
        // Oblicz łączną kwotę
        $total    = cart_total();
        $shipping = $total >= 299 ? 0 : 12.99;
        $grand    = round($total + $shipping, 2);

        // Wstaw zamówienie
        $stmt = $pdo->prepare(
            'INSERT INTO orders (user_id, first_name, last_name, email, phone, address, city, postal_code, total_price, status, notes)
             VALUES (?,?,?,?,?,?,?,?,?,?,?)'
        );
        $stmt->execute([
            is_logged_in() ? $_SESSION['user_id'] : null,
            $vals['first_name'], $vals['last_name'], $vals['email'],
            $vals['phone'], $vals['address'], $vals['city'], $vals['postal_code'],
            $grand, 'pending', $vals['notes'],
        ]);
        $order_id = (int)$pdo->lastInsertId();

        // Wstaw pozycje
        $item_stmt = $pdo->prepare(
            'INSERT INTO order_items (order_id, product_id, product_name, product_price, quantity, subtotal)
             VALUES (?,?,?,?,?,?)'
        );
        foreach ($cart as $pid => $item) {
            $sub = round($item['product']['price'] * $item['qty'], 2);
            $item_stmt->execute([
                $order_id,
                $pid,
                $item['product']['name'],
                $item['product']['price'],
                $item['qty'],
                $sub,
            ]);
        }

        // Wyczyść koszyk
        $_SESSION['cart'] = [];

        // Symulacja płatności — ustaw status paid i wygeneruj ref
        $pay_ref = 'FS-' . strtoupper(bin2hex(random_bytes(4)));
        $pdo->prepare('UPDATE orders SET status=?, payment_ref=? WHERE id=?')
            ->execute(['paid', $pay_ref, $order_id]);

        flash('success', 'Zamówienie #' . $order_id . ' zostało złożone i opłacone! 🎉');
        redirect('/pages/order_success.php?id=' . $order_id);
    }
}

$subtotal = cart_total();
$shipping = $subtotal >= 299 ? 0 : 12.99;
$grand    = round($subtotal + $shipping, 2);

$page_title = 'Zamówienie — kasa';
include __DIR__ . '/../includes/header.php';
?>

<div class="container">
  <div class="breadcrumb">
    <a href="<?= APP_URL ?>/">Strona główna</a><span>/</span>
    <a href="<?= APP_URL ?>/pages/cart.php">Koszyk</a><span>/</span>
    <span>Kasa</span>
  </div>

  <h1 class="page-title">Finalizacja zamówienia</h1>

  <!-- Steps -->
  <div class="checkout-steps">
    <div class="checkout-step checkout-step--done">
      <span class="checkout-step__num">✓</span>
      <span>Koszyk</span>
    </div>
    <div class="checkout-step checkout-step--active">
      <span class="checkout-step__num">2</span>
      <span>Dane dostawy</span>
    </div>
    <div class="checkout-step">
      <span class="checkout-step__num">3</span>
      <span>Płatność</span>
    </div>
  </div>

  <form method="POST" action="" id="checkout-form" novalidate>
    <?= csrf_field() ?>

    <div class="checkout-layout">

      <!-- FORMULARZ DOSTAWY -->
      <div class="checkout-form-col">

        <div class="checkout-section">
          <h2 class="checkout-section__title">📦 Dane dostawy</h2>

          <div class="form-row-2">
            <div class="form-group <?= !empty($errors['first_name']) ? 'form-group--error' : '' ?>">
              <label class="form-label" for="first_name">Imię *</label>
              <input type="text" id="first_name" name="first_name" class="form-control"
                     value="<?= e($vals['first_name']) ?>" placeholder="Jan" autocomplete="given-name" required>
              <?php if (!empty($errors['first_name'])): ?><span class="form-error"><?= e($errors['first_name']) ?></span><?php endif; ?>
            </div>
            <div class="form-group <?= !empty($errors['last_name']) ? 'form-group--error' : '' ?>">
              <label class="form-label" for="last_name">Nazwisko *</label>
              <input type="text" id="last_name" name="last_name" class="form-control"
                     value="<?= e($vals['last_name']) ?>" placeholder="Kowalski" autocomplete="family-name" required>
              <?php if (!empty($errors['last_name'])): ?><span class="form-error"><?= e($errors['last_name']) ?></span><?php endif; ?>
            </div>
          </div>

          <div class="form-row-2">
            <div class="form-group <?= !empty($errors['email']) ? 'form-group--error' : '' ?>">
              <label class="form-label" for="email">E-mail *</label>
              <input type="email" id="email" name="email" class="form-control"
                     value="<?= e($vals['email']) ?>" placeholder="jan@example.pl" autocomplete="email" required>
              <?php if (!empty($errors['email'])): ?><span class="form-error"><?= e($errors['email']) ?></span><?php endif; ?>
            </div>
            <div class="form-group <?= !empty($errors['phone']) ? 'form-group--error' : '' ?>">
              <label class="form-label" for="phone">Telefon *</label>
              <input type="tel" id="phone" name="phone" class="form-control"
                     value="<?= e($vals['phone']) ?>" placeholder="+48 600 100 200" autocomplete="tel" required>
              <?php if (!empty($errors['phone'])): ?><span class="form-error"><?= e($errors['phone']) ?></span><?php endif; ?>
            </div>
          </div>

          <div class="form-group <?= !empty($errors['address']) ? 'form-group--error' : '' ?>">
            <label class="form-label" for="address">Ulica i numer *</label>
            <input type="text" id="address" name="address" class="form-control"
                   value="<?= e($vals['address']) ?>" placeholder="ul. Wędkarska 12/3" autocomplete="street-address" required>
            <?php if (!empty($errors['address'])): ?><span class="form-error"><?= e($errors['address']) ?></span><?php endif; ?>
          </div>

          <div class="form-row-2">
            <div class="form-group <?= !empty($errors['city']) ? 'form-group--error' : '' ?>">
              <label class="form-label" for="city">Miasto *</label>
              <input type="text" id="city" name="city" class="form-control"
                     value="<?= e($vals['city']) ?>" placeholder="Warszawa" autocomplete="address-level2" required>
              <?php if (!empty($errors['city'])): ?><span class="form-error"><?= e($errors['city']) ?></span><?php endif; ?>
            </div>
            <div class="form-group <?= !empty($errors['postal_code']) ? 'form-group--error' : '' ?>">
              <label class="form-label" for="postal_code">Kod pocztowy *</label>
              <input type="text" id="postal_code" name="postal_code" class="form-control"
                     value="<?= e($vals['postal_code']) ?>" placeholder="00-000"
                     pattern="\d{2}-\d{3}" maxlength="6" autocomplete="postal-code" required>
              <?php if (!empty($errors['postal_code'])): ?><span class="form-error"><?= e($errors['postal_code']) ?></span><?php endif; ?>
            </div>
          </div>

          <div class="form-group">
            <label class="form-label" for="notes">Uwagi do zamówienia (opcjonalnie)</label>
            <textarea id="notes" name="notes" class="form-control form-textarea"
                      placeholder="Specjalne życzenia, wskazówki dla kuriera…"><?= e($vals['notes']) ?></textarea>
          </div>
        </div>

        <!-- Metoda płatności (symulacja) -->
        <div class="checkout-section">
          <h2 class="checkout-section__title">💳 Metoda płatności</h2>
          <div class="payment-methods">
            <label class="payment-method payment-method--selected">
              <input type="radio" name="payment" value="blik" checked>
              <span class="payment-method__icon">📱</span>
              <span class="payment-method__name">BLIK</span>
              <span class="payment-method__badge">Szybkie</span>
            </label>
            <label class="payment-method">
              <input type="radio" name="payment" value="card">
              <span class="payment-method__icon">💳</span>
              <span class="payment-method__name">Karta płatnicza</span>
            </label>
            <label class="payment-method">
              <input type="radio" name="payment" value="transfer">
              <span class="payment-method__icon">🏦</span>
              <span class="payment-method__name">Przelew bankowy</span>
            </label>
          </div>
          <div class="payment-sim-notice">
            🔒 To jest projekt demonstracyjny — płatność zostanie zasymulowana.
          </div>
        </div>

      </div>

      <!-- PODSUMOWANIE ZAMÓWIENIA -->
      <aside class="checkout-summary">
        <h2 class="checkout-summary__title">Twoje zamówienie</h2>

        <div class="checkout-items">
          <?php foreach ($cart as $pid => $item):
            $p = $item['product'];
          ?>
          <div class="checkout-item">
            <img src="<?= product_image($p['image'] ?? null) ?>" alt="<?= e($p['name']) ?>" width="52" height="40" loading="lazy">
            <div class="checkout-item__info">
              <span class="checkout-item__name"><?= e($p['name']) ?></span>
              <span class="checkout-item__qty">× <?= (int)$item['qty'] ?></span>
            </div>
            <span class="checkout-item__price"><?= price($p['price'] * $item['qty']) ?></span>
          </div>
          <?php endforeach; ?>
        </div>

        <div class="checkout-totals">
          <div class="checkout-total-row">
            <span>Produkty</span>
            <span><?= price($subtotal) ?></span>
          </div>
          <div class="checkout-total-row">
            <span>Dostawa</span>
            <span><?= $shipping > 0 ? price($shipping) : '<span class="text-success">Gratis</span>' ?></span>
          </div>
          <div class="checkout-total-row checkout-total-row--grand">
            <strong>Do zapłaty</strong>
            <strong class="price-grand"><?= price($grand) ?></strong>
          </div>
        </div>

        <button type="submit" class="btn btn--primary btn--full btn--lg">
          🔒 Zamawiam i płacę <?= price($grand) ?>
        </button>

        <div class="checkout-secure">
          <span>🛡️ Transakcja zabezpieczona protokołem SSL</span>
        </div>
      </aside>

    </div><!-- /checkout-layout -->
  </form>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
