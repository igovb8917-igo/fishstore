<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/helpers.php';

$page_title = 'Produkty';

// --- Filtry ---
$category_slug = trim($_GET['category'] ?? '');
$search        = trim($_GET['q'] ?? '');
$sort          = $_GET['sort'] ?? 'default';
$page_num      = max(1, (int)($_GET['page'] ?? 1));
$per_page      = PRODUCTS_PER_PAGE;

// Sprawdź kategorię
$active_cat = null;
if ($category_slug !== '') {
    $stmt = $pdo->prepare('SELECT * FROM categories WHERE slug = ?');
    $stmt->execute([$category_slug]);
    $active_cat = $stmt->fetch();
    if ($active_cat) {
        $page_title = e($active_cat['name']);
    }
}

// --- Buduj WHERE ---
$where  = ['p.is_active = 1'];
$params = [];

if ($active_cat) {
    $where[]  = 'p.category_id = ?';
    $params[] = $active_cat['id'];
}
if ($search !== '') {
    $where[]  = '(p.name LIKE ? OR p.description LIKE ?)';
    $like      = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
}

$where_sql = implode(' AND ', $where);

// --- ORDER BY ---
$order_map = [
    'price_asc'  => 'p.price ASC',
    'price_desc' => 'p.price DESC',
    'name_asc'   => 'p.name ASC',
    'newest'     => 'p.created_at DESC',
    'rating'     => 'p.rating DESC, p.rating_count DESC',
    'default'    => 'p.rating_count DESC, p.created_at DESC',
];
$order_sql = $order_map[$sort] ?? $order_map['default'];

// --- Zlicz total ---
$count_stmt = $pdo->prepare("SELECT COUNT(*) FROM products p WHERE $where_sql");
$count_stmt->execute($params);
$total = (int)$count_stmt->fetchColumn();

$total_pages = max(1, (int)ceil($total / $per_page));
$page_num    = min($page_num, $total_pages);
$offset      = ($page_num - 1) * $per_page;

// --- Pobierz produkty ---
$products_stmt = $pdo->prepare(
    "SELECT p.*, c.name AS cat_name
     FROM products p JOIN categories c ON c.id = p.category_id
     WHERE $where_sql
     ORDER BY $order_sql
     LIMIT ? OFFSET ?"
);
$products_stmt->execute([...$params, $per_page, $offset]);
$products = $products_stmt->fetchAll();

$categories = get_categories($pdo);

// Buduj base URL dla paginacji
function build_url(array $overrides = []): string {
    $params = array_merge($_GET, $overrides);
    unset($params['page']); // zawsze resetuj stronę przy innych filtrach
    return '?' . http_build_query(array_filter($params));
}

include __DIR__ . '/../includes/header.php';
?>

<div class="container">

  <!-- Breadcrumb -->
  <nav class="breadcrumb" aria-label="Breadcrumb">
    <a href="<?= APP_URL ?>/">Strona główna</a>
    <span>/</span>
    <?php if ($active_cat): ?>
      <a href="<?= APP_URL ?>/pages/products.php">Produkty</a>
      <span>/</span>
      <span><?= e($active_cat['name']) ?></span>
    <?php elseif ($search): ?>
      <a href="<?= APP_URL ?>/pages/products.php">Produkty</a>
      <span>/</span>
      <span>Szukaj: "<?= e($search) ?>"</span>
    <?php else: ?>
      <span>Wszystkie produkty</span>
    <?php endif; ?>
  </nav>

  <!-- Layout: sidebar + grid -->
  <div class="shop-layout">

    <!-- ===== SIDEBAR FILTRY ===== -->
    <aside class="shop-sidebar">
      <div class="sidebar-block">
        <h3 class="sidebar-block__title">Kategorie</h3>
        <ul class="sidebar-cats">
          <li>
            <a href="<?= APP_URL ?>/pages/products.php" class="sidebar-cat <?= !$active_cat && !$search ? 'sidebar-cat--active' : '' ?>">
              <span>Wszystkie</span>
              <span class="sidebar-cat__count">
                <?php
                  echo $pdo->query('SELECT COUNT(*) FROM products WHERE is_active=1')->fetchColumn();
                ?>
              </span>
            </a>
          </li>
          <?php foreach ($categories as $cat):
            $cnt = $pdo->prepare('SELECT COUNT(*) FROM products WHERE category_id=? AND is_active=1');
            $cnt->execute([$cat['id']]);
          ?>
          <li>
            <a href="<?= APP_URL ?>/pages/products.php?category=<?= e($cat['slug']) ?>"
               class="sidebar-cat <?= ($active_cat && $active_cat['id'] == $cat['id']) ? 'sidebar-cat--active' : '' ?>">
              <span><?= e($cat['icon']) ?> <?= e($cat['name']) ?></span>
              <span class="sidebar-cat__count"><?= (int)$cnt->fetchColumn() ?></span>
            </a>
          </li>
          <?php endforeach; ?>
        </ul>
      </div>

      <div class="sidebar-block">
        <h3 class="sidebar-block__title">Szukaj</h3>
        <form action="" method="GET">
          <?php if ($category_slug): ?>
            <input type="hidden" name="category" value="<?= e($category_slug) ?>">
          <?php endif; ?>
          <div class="sidebar-search">
            <input type="search" name="q" class="form-control" placeholder="Wpisz frazę…" value="<?= e($search) ?>">
            <button type="submit" class="btn btn--primary btn--sm">Szukaj</button>
          </div>
        </form>
      </div>
    </aside>

    <!-- ===== GŁÓWNA SEKCJA ===== -->
    <section class="shop-main">

      <!-- Toolbar -->
      <div class="shop-toolbar">
        <div class="shop-toolbar__info">
          <?php if ($search): ?>
            <span>Wyniki dla <strong>"<?= e($search) ?>"</strong>: <?= $total ?> produktów</span>
          <?php elseif ($active_cat): ?>
            <span><?= e($active_cat['icon'] ?? '') ?> <strong><?= e($active_cat['name']) ?></strong> — <?= $total ?> produktów</span>
          <?php else: ?>
            <span>Wszystkie produkty: <strong><?= $total ?></strong></span>
          <?php endif; ?>
        </div>

        <form class="shop-toolbar__sort" method="GET" id="sort-form">
          <?php if ($category_slug): ?><input type="hidden" name="category" value="<?= e($category_slug) ?>"><?php endif; ?>
          <?php if ($search):         ?><input type="hidden" name="q" value="<?= e($search) ?>"><?php endif; ?>
          <label for="sort-select">Sortuj:</label>
          <select id="sort-select" name="sort" class="form-control form-control--sm" onchange="this.form.submit()">
            <option value="default"    <?= $sort==='default'    ? 'selected':'' ?>>Polecane</option>
            <option value="newest"     <?= $sort==='newest'     ? 'selected':'' ?>>Najnowsze</option>
            <option value="price_asc"  <?= $sort==='price_asc'  ? 'selected':'' ?>>Cena ↑</option>
            <option value="price_desc" <?= $sort==='price_desc' ? 'selected':'' ?>>Cena ↓</option>
            <option value="rating"     <?= $sort==='rating'     ? 'selected':'' ?>>Ocena</option>
            <option value="name_asc"   <?= $sort==='name_asc'   ? 'selected':'' ?>>Nazwa A–Z</option>
          </select>
        </form>
      </div>

      <!-- Produkty -->
      <?php if (empty($products)): ?>
        <div class="empty-state">
          <span class="empty-state__icon">🔍</span>
          <h3>Brak produktów</h3>
          <p>Nie znaleziono produktów spełniających kryteria wyszukiwania.</p>
          <a href="<?= APP_URL ?>/pages/products.php" class="btn btn--primary">Pokaż wszystkie</a>
        </div>
      <?php else: ?>
        <div class="products-grid">
          <?php foreach ($products as $p): ?>
            <?php include __DIR__ . '/../includes/product_card.php'; ?>
          <?php endforeach; ?>
        </div>

        <!-- Paginacja -->
        <?php if ($total_pages > 1): ?>
          <nav class="pagination" aria-label="Strony wyników">
            <?php if ($page_num > 1): ?>
              <a href="<?= build_url(['page' => $page_num - 1]) ?>&page=<?= $page_num-1 ?>" class="pagination__btn">&laquo; Poprzednia</a>
            <?php endif; ?>

            <?php
              $start = max(1, $page_num - 2);
              $end   = min($total_pages, $page_num + 2);
            ?>
            <?php if ($start > 1): ?>
              <a href="<?= build_url() ?>&page=1" class="pagination__btn">1</a>
              <?php if ($start > 2): ?><span class="pagination__dots">…</span><?php endif; ?>
            <?php endif; ?>

            <?php for ($i = $start; $i <= $end; $i++): ?>
              <a href="<?= build_url() ?>&page=<?= $i ?>"
                 class="pagination__btn <?= $i === $page_num ? 'pagination__btn--active' : '' ?>">
                <?= $i ?>
              </a>
            <?php endfor; ?>

            <?php if ($end < $total_pages): ?>
              <?php if ($end < $total_pages - 1): ?><span class="pagination__dots">…</span><?php endif; ?>
              <a href="<?= build_url() ?>&page=<?= $total_pages ?>" class="pagination__btn"><?= $total_pages ?></a>
            <?php endif; ?>

            <?php if ($page_num < $total_pages): ?>
              <a href="<?= build_url() ?>&page=<?= $page_num+1 ?>" class="pagination__btn">Następna &raquo;</a>
            <?php endif; ?>
          </nav>
        <?php endif; ?>
      <?php endif; ?>

    </section>
  </div><!-- /shop-layout -->
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
