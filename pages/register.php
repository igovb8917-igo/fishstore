<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/helpers.php';

if (is_logged_in()) { redirect('/'); }

$errors = [];
$vals   = ['name' => '', 'email' => '', 'phone' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $vals['name']  = trim($_POST['name']     ?? '');
    $vals['email'] = trim($_POST['email']    ?? '');
    $vals['phone'] = trim($_POST['phone']    ?? '');
    $pass          = $_POST['password']       ?? '';
    $pass2         = $_POST['password2']      ?? '';

    // Walidacja
    if (!$vals['name'] || mb_strlen($vals['name']) < 2) {
        $errors['name'] = 'Imię i nazwisko musi mieć co najmniej 2 znaki.';
    }
    if (!filter_var($vals['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Podaj prawidłowy adres e-mail.';
    }
    if (strlen($pass) < 8) {
        $errors['password'] = 'Hasło musi mieć co najmniej 8 znaków.';
    } elseif (!preg_match('/[A-Z]/', $pass) || !preg_match('/[0-9]/', $pass)) {
        $errors['password'] = 'Hasło musi zawierać co najmniej 1 wielką literę i 1 cyfrę.';
    }
    if ($pass !== $pass2) {
        $errors['password2'] = 'Hasła nie są identyczne.';
    }

    // Sprawdź czy e-mail istnieje
    if (empty($errors['email'])) {
        $check = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $check->execute([$vals['email']]);
        if ($check->fetch()) {
            $errors['email'] = 'Ten adres e-mail jest już zarejestrowany.';
        }
    }

    if (empty($errors)) {
        $hash = password_hash($pass, PASSWORD_BCRYPT, ['cost' => 12]);
        $stmt = $pdo->prepare('INSERT INTO users (name, email, password, phone) VALUES (?,?,?,?)');
        $stmt->execute([$vals['name'], $vals['email'], $hash, $vals['phone']]);

        flash('success', 'Konto zostało utworzone! Możesz się teraz zalogować. 🎉');
        redirect('/pages/login.php');
    }
}

$page_title = 'Rejestracja';
include __DIR__ . '/../includes/header.php';
?>

<div class="container">
  <div class="auth-layout">

    <div class="auth-card auth-card--wide">
      <div class="auth-card__header">
        <span class="auth-card__icon">✨</span>
        <h1 class="auth-card__title">Stwórz konto</h1>
        <p class="auth-card__sub">Dołącz do FishStore — szybko i bezpłatnie.</p>
      </div>

      <form method="POST" action="" class="auth-form" id="register-form" novalidate>
        <?= csrf_field() ?>

        <div class="form-row-2">
          <div class="form-group <?= !empty($errors['name']) ? 'form-group--error' : '' ?>">
            <label class="form-label" for="name">Imię i nazwisko *</label>
            <input type="text" id="name" name="name" class="form-control"
                   value="<?= e($vals['name']) ?>"
                   placeholder="Jan Kowalski" autocomplete="name" required>
            <?php if (!empty($errors['name'])): ?>
              <span class="form-error"><?= e($errors['name']) ?></span>
            <?php endif; ?>
          </div>

          <div class="form-group <?= !empty($errors['email']) ? 'form-group--error' : '' ?>">
            <label class="form-label" for="email">Adres e-mail *</label>
            <input type="email" id="email" name="email" class="form-control"
                   value="<?= e($vals['email']) ?>"
                   placeholder="jan@example.pl" autocomplete="email" required>
            <?php if (!empty($errors['email'])): ?>
              <span class="form-error"><?= e($errors['email']) ?></span>
            <?php endif; ?>
          </div>
        </div>

        <div class="form-group">
          <label class="form-label" for="phone">Numer telefonu (opcjonalnie)</label>
          <input type="tel" id="phone" name="phone" class="form-control"
                 value="<?= e($vals['phone']) ?>"
                 placeholder="+48 600 100 200" autocomplete="tel">
        </div>

        <div class="form-row-2">
          <div class="form-group <?= !empty($errors['password']) ? 'form-group--error' : '' ?>">
            <label class="form-label" for="password">Hasło *</label>
            <div class="input-password-wrap">
              <input type="password" id="password" name="password" class="form-control"
                     placeholder="Min. 8 znaków" autocomplete="new-password" required>
              <button type="button" class="password-toggle" data-target="password">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
              </button>
            </div>
            <?php if (!empty($errors['password'])): ?>
              <span class="form-error"><?= e($errors['password']) ?></span>
            <?php endif; ?>
            <div class="password-strength" id="pwd-strength"></div>
          </div>

          <div class="form-group <?= !empty($errors['password2']) ? 'form-group--error' : '' ?>">
            <label class="form-label" for="password2">Potwierdź hasło *</label>
            <div class="input-password-wrap">
              <input type="password" id="password2" name="password2" class="form-control"
                     placeholder="Powtórz hasło" autocomplete="new-password" required>
              <button type="button" class="password-toggle" data-target="password2">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
              </button>
            </div>
            <?php if (!empty($errors['password2'])): ?>
              <span class="form-error"><?= e($errors['password2']) ?></span>
            <?php endif; ?>
          </div>
        </div>

        <div class="form-group">
          <label class="form-check">
            <input type="checkbox" name="terms" required>
            <span>Akceptuję <a href="#" class="auth-link">regulamin</a> i <a href="#" class="auth-link">politykę prywatności</a> *</span>
          </label>
        </div>

        <button type="submit" class="btn btn--primary btn--full btn--lg">Zarejestruj się</button>

      </form>

      <div class="auth-card__footer">
        Masz już konto?
        <a href="<?= APP_URL ?>/pages/login.php" class="auth-link">Zaloguj się</a>
      </div>
    </div>

  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
