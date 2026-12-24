<?php
$pageTitle = 'Browse Foods';
require_once __DIR__ . '/../includes/db.php';

$searchRaw = trim($_GET['search'] ?? '');
$search = sanitize($searchRaw);
$categoryId = (int)($_GET['category'] ?? 0);
$restaurantId = (int)($_GET['restaurant'] ?? 0);

$where = ["f.is_available = 1"];
$params = [];

if ($categoryId > 0) {
  $where[] = "f.category_id = ?";
  $params[] = $categoryId;
}
if ($restaurantId > 0) {
  $where[] = "f.restaurant_id = ?";
  $params[] = $restaurantId;
}
if ($searchRaw !== '') {
  $where[] = "(f.name LIKE ? OR f.description LIKE ? OR r.name LIKE ?)";
  $like = likePattern($searchRaw);
  $params[] = $like;
  $params[] = $like;
  $params[] = $like;
}

$sql = "SELECT f.*, r.name AS restaurant_name, c.name AS category_name
        FROM foods f
        JOIN restaurants r ON f.restaurant_id = r.id
        JOIN categories c ON f.category_id = c.id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY f.name";
$result = dbQuery($sql, $params);
$foods = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];

$catResult = dbQuery("SELECT * FROM categories ORDER BY name");
$categories = $catResult ? $catResult->fetch_all(MYSQLI_ASSOC) : [];

$restResult = dbQuery("SELECT id, name FROM restaurants ORDER BY name");
$restaurants = $restResult ? $restResult->fetch_all(MYSQLI_ASSOC) : [];
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<section class="section">
  <div class="section-header">
    <h2>Browse <span>Foods</span></h2>
    <p>Search dishes or filter by category and restaurant</p>
  </div>

  <form class="filter-bar" method="GET" action="">
    <input type="text" name="search" placeholder="Search dishes or restaurants..." value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>">
    <select name="category">
      <option value="0">All Categories</option>
      <?php foreach ($categories as $cat): ?>
        <option value="<?php echo $cat['id']; ?>" <?php echo $categoryId === (int)$cat['id'] ? 'selected' : ''; ?>>
          <?php echo htmlspecialchars($cat['name']); ?>
        </option>
      <?php endforeach; ?>
    </select>
    <select name="restaurant">
      <option value="0">All Restaurants</option>
      <?php foreach ($restaurants as $r): ?>
        <option value="<?php echo $r['id']; ?>" <?php echo $restaurantId === (int)$r['id'] ? 'selected' : ''; ?>>
          <?php echo htmlspecialchars($r['name']); ?>
        </option>
      <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Search</button>
    <?php if ($searchRaw !== '' || $categoryId || $restaurantId): ?>
      <a href="foods.php" class="btn btn-outline"><i class="fas fa-times"></i> Clear</a>
    <?php endif; ?>
  </form>

  <div class="category-pills">
    <?php
      $allQuery = [];
      if ($searchRaw !== '') $allQuery['search'] = $searchRaw;
      if ($restaurantId) $allQuery['restaurant'] = $restaurantId;
    ?>
    <a class="pill <?php echo $categoryId === 0 ? 'active' : ''; ?>" href="foods.php<?php echo $allQuery ? '?' . http_build_query($allQuery) : ''; ?>">All</a>
    <?php foreach ($categories as $cat): ?>
      <?php
        $query = ['category' => $cat['id']];
        if ($searchRaw !== '') $query['search'] = $searchRaw;
        if ($restaurantId) $query['restaurant'] = $restaurantId;
      ?>
      <a class="pill <?php echo $categoryId === (int)$cat['id'] ? 'active' : ''; ?>" href="foods.php?<?php echo http_build_query($query); ?>">
        <i class="fas <?php echo htmlspecialchars($cat['icon'] ?: 'fa-utensils'); ?>"></i> <?php echo htmlspecialchars($cat['name']); ?>
      </a>
    <?php endforeach; ?>
  </div>

  <?php if (count($foods) > 0): ?>
  <div class="menu-grid">
    <?php foreach ($foods as $item): ?>
      <div class="menu-item-card">
        <div class="menu-item-img" style="background-image: url('<?php echo htmlspecialchars(foodImageUrl($item['image_url']), ENT_QUOTES, 'UTF-8'); ?>')">
          <span class="menu-item-badge"><?php echo htmlspecialchars($item['category_name']); ?></span>
        </div>
        <div class="menu-item-body">
          <h3><?php echo htmlspecialchars($item['name']); ?></h3>
          <p class="food-restaurant"><i class="fas fa-store"></i> <?php echo htmlspecialchars($item['restaurant_name']); ?></p>
          <p class="food-description"><?php echo htmlspecialchars($item['description']); ?></p>
          <div class="menu-item-rating">
            <i class="fas fa-star"></i> <?php echo number_format((float)$item['rating'], 1); ?>
          </div>
          <div class="menu-item-footer">
            <span class="menu-item-price"><?php echo CURRENCY; ?><?php echo number_format($item['price'], 2); ?></span>
            <button class="btn-add-cart" onclick="addToCart(<?php echo $item['id']; ?>, this)">
              <i class="fas fa-shopping-cart"></i> Add
            </button>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
  <?php else: ?>
    <div class="empty-state">
      <i class="fas fa-search"></i>
      <h3>No foods found</h3>
      <p>Try a different search term or filter.</p>
      <a href="foods.php" class="btn btn-primary" style="margin-top:20px">Show All Foods</a>
    </div>
  <?php endif; ?>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
