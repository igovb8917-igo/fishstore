<?php
/**
 * pages/cart_ajax.php
 * Endpoint AJAX dla koszyka. Zawsze zwraca JSON.
 * NIE robi redirectow HTTP.
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/helpers.php';

// Najpierw naglowek JSON — zanim cokolwiek innego
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

// ----- Pomocnicze ------------------------------------------------

function ok(array $data = []): void {
    echo json_encode(['ok' => true] + $data, JSON_UNESCAPED_UNICODE);
    exit;
}

function fail(string $msg, int $code = 400): void {
    http_response_code($code);
    echo json_encode(['ok' => false, 'error' => $msg], JSON_UNESCAPED_UNICODE);
    exit;
}

// ----- Weryfikacja CSRF ------------------------------------------
// Uproszczona: jesli token z POST == token z sesji -> OK
// Jesli sesja nie ma tokena -> generujemy nowy i odrzucamy (klient
//   dostanie nowy token przy nastepnym render strony)

$post_token    = trim($_POST['csrf_token'] ?? '');
$session_token = $_SESSION['csrf_token']   ?? '';

if ($post_token === '' || $session_token === '' || !hash_equals($session_token, $post_token)) {
    // Regeneruj token dla nastepnego requestu
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    fail('Token CSRF wygasl - odswiez strone (F5) i sprobuj ponownie.', 403);
}

// ----- Akcja -----------------------------------------------------

$action = trim($_POST['action'] ?? '');

switch ($action) {

    // =============================================================
    case 'add':
    // =============================================================
        $pid = (int)($_POST['product_id'] ?? 0);
        $qty = max(1, (int)($_POST['qty'] ?? 1));

        if ($pid < 1) fail('Nieprawidlowy produkt.');

        $stmt = $pdo->prepare('SELECT id, name, price, stock, image FROM products WHERE id = ? AND is_active = 1');
        $stmt->execute([$pid]);
        $product = $stmt->fetch();

        if (!$product)              fail('Produkt nie istnieje.', 404);
        if ((int)$product['stock'] < 1) fail('Produkt niedostepny.');

        $in_cart = (int)($_SESSION['cart'][$pid]['qty'] ?? 0);
        $avail   = (int)$product['stock'] - $in_cart;

        if ($avail <= 0) fail('Masz juz maksymalna ilosc tego produktu w koszyku.');
        if ($qty > $avail) $qty = $avail;

        if (isset($_SESSION['cart'][$pid])) {
            $_SESSION['cart'][$pid]['qty'] += $qty;
        } else {
            $_SESSION['cart'][$pid] = [
                'product' => [
                    'id'    => (int)$product['id'],
                    'name'  => $product['name'],
                    'price' => (float)$product['price'],
                    'image' => $product['image'] ?? null,
                ],
                'qty' => $qty,
            ];
        }

        ok([
            'count'   => cart_count(),
            'total'   => price(cart_total()),
            'message' => $product['name'] . ' dodano do koszyka!',
        ]);

    // =============================================================
    case 'update':
    // =============================================================
        $pid = (int)($_POST['product_id'] ?? 0);
        $qty = (int)($_POST['qty'] ?? 0);

        if ($pid < 1) fail('Nieprawidlowy produkt.');

        if ($qty <= 0) {
            unset($_SESSION['cart'][$pid]);
        } elseif (isset($_SESSION['cart'][$pid])) {
            $_SESSION['cart'][$pid]['qty'] = $qty;
        }

        $item     = $_SESSION['cart'][$pid] ?? null;
        $subtotal = $item ? price((float)$item['product']['price'] * (int)$item['qty']) : null;

        ok([
            'count'      => cart_count(),
            'subtotal'   => $subtotal,
            'total'      => price(cart_total()),
            'cart_total' => cart_total(),
        ]);

    // =============================================================
    case 'remove':
    // =============================================================
        $pid = (int)($_POST['product_id'] ?? 0);
        unset($_SESSION['cart'][$pid]);

        ok([
            'count'      => cart_count(),
            'total'      => price(cart_total()),
            'cart_total' => cart_total(),
        ]);

    // =============================================================
    case 'clear':
    // =============================================================
        $_SESSION['cart'] = [];
        ok(['count' => 0, 'total' => price(0.0)]);

    // =============================================================
    case 'get':
    // =============================================================
        ok(['count' => cart_count(), 'total' => price(cart_total())]);

    // =============================================================
    default:
    // =============================================================
        fail('Nieznana akcja: ' . htmlspecialchars($action));
}
