<?php
// ============================================================
// includes/helpers.php — Funkcje pomocnicze globalne
// ============================================================
 
// ---- Bezpieczeństwo ----------------------------------------
 
/** Escapuje HTML — chroni przed XSS */
function e(mixed $v): string {
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}
 
/** Generuje / zwraca token CSRF */
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}
 
/** Renderuje ukryte pole CSRF */
function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
}
 
/** Weryfikuje CSRF token (rzuca wyjątek lub przekierowuje przy błędzie) */
function verify_csrf(): void {
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals(csrf_token(), $token)) {
        flash('error', 'Nieprawidłowe żądanie. Spróbuj ponownie.');
        header('Location: ' . APP_URL);
        exit;
    }
}
 
// ---- Uwierzytelnianie --------------------------------------
 
/** Czy użytkownik jest zalogowany? */
function is_logged_in(): bool {
    return !empty($_SESSION['user_id']);
}
 
/** Czy zalogowany użytkownik jest adminem? */
function is_admin(): bool {
    return is_logged_in() && ($_SESSION['user_role'] ?? '') === 'admin';
}
 
/** Wymaga zalogowania — przekieruje do /pages/login.php */
function require_login(): void {
    if (!is_logged_in()) {
        flash('error', 'Musisz być zalogowany, aby uzyskać dostęp do tej strony.');
        header('Location: ' . APP_URL . '/pages/login.php');
        exit;
    }
}
 
/** Wymaga roli admina */
function require_admin(): void {
    if (!is_admin()) {
        flash('error', 'Brak uprawnień. Tylko administrator może zobaczyć tę stronę.');
        header('Location: ' . APP_URL);
        exit;
    }
}
 
// ---- Flash messages ----------------------------------------
 
/** Ustawia jednorazowy komunikat flash */
function flash(string $type, string $msg): void {
    $_SESSION['flash'][$type] = $msg;
}
 
/** Pobiera i czyści wszystkie flash messages */
function get_flashes(): array {
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}
 
/** Renderuje flash messages jako HTML */
function render_flashes(): string {
    $flashes = get_flashes();
    if (empty($flashes)) return '';
    $icons = ['success' => '✓', 'error' => '✕', 'warning' => '⚠', 'info' => 'ℹ'];
    $html  = '';
    foreach ($flashes as $type => $msg) {
        $icon = $icons[$type] ?? 'ℹ';
        $html .= '<div class="flash flash--' . e($type) . '" role="alert">'
               . '<span class="flash__icon">' . $icon . '</span>'
               . '<span>' . e($msg) . '</span>'
               . '<button class="flash__close" onclick="this.parentElement.remove()">×</button>'
               . '</div>';
    }
    return '<div class="flash-stack">' . $html . '</div>';
}
 
// ---- Koszyk -----------------------------------------------
 
/** Pobiera koszyk z sesji */
function cart_get(): array {
    return $_SESSION['cart'] ?? [];
}
 
/** Liczba pozycji w koszyku */
function cart_count(): int {
    $n = 0;
    foreach (cart_get() as $item) {
        $n += (int)($item['qty'] ?? 0);
    }
    return $n;
}
 
/** Laczna wartosc koszyka */
function cart_total(): float {
    $total = 0.0;
    foreach (cart_get() as $item) {
        // Struktura sesji: $item['product']['price'] i $item['qty']
        $price = (float)($item['product']['price'] ?? $item['price'] ?? 0);
        $qty   = (int)($item['qty'] ?? 0);
        $total += $price * $qty;
    }
    return round($total, 2);
}
 
// ---- Formatowanie -----------------------------------------
 
/** Formatuje cenę w PLN */
function price(float $v): string {
    return number_format($v, 2, ',', ' ') . ' zł';
}
 
/** Generuje slug z tekstu (obsługa polskich znaków) */
function slugify(string $text): string {
    $map  = ['ą'=>'a','ć'=>'c','ę'=>'e','ł'=>'l','ń'=>'n','ó'=>'o','ś'=>'s','ź'=>'z','ż'=>'z'];
    $text = mb_strtolower(trim($text), 'UTF-8');
    $text = strtr($text, $map);
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    return trim($text, '-');
}
 
/** URL zdjęcia produktu (fallback do placeholder) */
function product_image(string|null $img): string {
    if ($img && file_exists(UPLOAD_PATH . $img)) {
        return UPLOAD_URL . e($img);
    }
    return APP_URL . '/assets/img/placeholder.svg';
}
 
/** Gwiazdki ratingu HTML */
function stars_html(float $rating, int $count): string {
    $full  = floor($rating);
    $half  = ($rating - $full) >= 0.5 ? 1 : 0;
    $empty = 5 - $full - $half;
    $html  = '<span class="stars" aria-label="Ocena: ' . e($rating) . '/5">';
    $html .= str_repeat('<span class="star star--full">★</span>', (int)$full);
    $html .= str_repeat('<span class="star star--half">½</span>', $half);
    $html .= str_repeat('<span class="star star--empty">☆</span>', (int)$empty);
    $html .= ' <span class="stars__count">(' . $count . ')</span></span>';
    return $html;
}
 
/** Skraca tekst do podanej liczby znaków */
function truncate(string $text, int $len = 100): string {
    if (mb_strlen($text, 'UTF-8') <= $len) return $text;
    return rtrim(mb_substr($text, 0, $len, 'UTF-8')) . '…';
}
 
/** Przekierowanie względne do APP_URL */
function redirect(string $path): void {
    header('Location: ' . APP_URL . $path);
    exit;
}
 
/** Pobiera kategorię po ID (z cache w sesji dla szybkości) */
function get_categories(PDO $pdo): array {
    static $cache = null;
    if ($cache === null) {
        $cache = $pdo->query('SELECT * FROM categories ORDER BY sort_order ASC')->fetchAll();
    }
    return $cache;
}
 