<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/helpers.php';

// Już zalogowany — prześlij dalej
if (is_logged_in()) { redirect('/'); }

$errors = [];
$email  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $email    = trim($_POST['email']    ?? '');
    $password = trim($_POST['password'] ?? '');

    // Walidacja
    if (!$email)    { $errors['email']    = 'Podaj adres e-mail.'; }
    if (!$password) { $errors['password'] = 'Podaj hasło.'; }

    if (empty($errors)) {
        $stmt = $pdo->prepare(
            'SELECT u.*, r.name AS role_name
             FROM users u JOIN roles r ON r.id = u.role_id
             WHERE u.email = ?'
        );
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            // Zabezpieczenie przed session fixation
            session_regenerate_id(true);

            $_SESSION['user_id']   = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_email']= $user['email'];
            $_SESSION['user_role'] = $user['role_name'];

            flash('success', 'Witaj z powrotem, ' . $user['name'] . '! 👋');

            // Przekieruj admina do panelu
            if ($user['role_name'] === 'admin') {
                redirect('/admin/');
            } else {
                redirect('/');
            }
        } else {
            $errors['general'] = 'Nieprawidłowy adres e-mail lub hasło.';
        }
    }
}

$page_title = 'Logowanie';
include __DIR__ . '/../includes/header.php';
?>

<div class="container">
  <div class="auth-layout">

    <div class="auth-card">
      <div class="auth-card__header">
        <span class="auth-card__icon">🔐</span>
        <h1 class="auth-card__title">Zaloguj się</h1>
        <p class="auth-card__sub">Witaj z powrotem! Wpisz swoje dane.</p>
      </div>

      <?php if (!empty($errors['general'])): ?>
        <div class="alert alert--error">
          <span>✕</span> <?= e($errors['general']) ?>
        </div>
      <?php endif; ?>

      <form method="POST" action="" class="auth-form" novalidate>
        <?= csrf_field() ?>

        <div class="form-group <?= !empty($errors['email']) ? 'form-group--error' : '' ?>">
          <label class="form-label" for="email">E-mail</label>
          <input
            type="email" id="email" name="email"
            class="form-control"
            value="<?= e($email) ?>"
            autocomplete="email"
            placeholder="twoj@email.pl"
            required
          >
          <?php if (!empty($errors['email'])): ?>
            <span class="form-error"><?= e($errors['email']) ?></span>
          <?php endif; ?>
        </div>

        <div class="form-group <?= !empty($errors['password']) ? 'form-group--error' : '' ?>">
          <label class="form-label" for="password">
            Hasło
            <a href="#" class="form-label__link">Zapomniałeś hasła?</a>
          </label>
          <div class="input-password-wrap">
            <input
              type="password" id="password" name="password"
              class="form-control"
              autocomplete="current-password"
              placeholder="••••••••"
              required
            >
            <button type="button" class="password-toggle" data-target="password" aria-label="Pokaż/ukryj hasło">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
            </button>
          </div>
          <?php if (!empty($errors['password'])): ?>
            <span class="form-error"><?= e($errors['password']) ?></span>
          <?php endif; ?>
        </div>

        <button type="submit" class="btn btn--primary btn--full btn--lg">Zaloguj się</button>

      </form>

      <div class="auth-card__footer">
        Nie masz konta?
        <a href="<?= APP_URL ?>/pages/register.php" class="auth-link">Zarejestruj się</a>
      </div>

      <!-- Demo hint -->
      <div class="auth-demo">
        <strong>Demo:</strong>
        <code>admin@fishstore.pl</code> / <code>Admin123!</code>
      </div>
    </div>

  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
