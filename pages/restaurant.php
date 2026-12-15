<?php require_once __DIR__ . '/../includes/db.php';

$restaurantId = (int)($_GET['id'] ?? 0);
$result = dbQuery("SELECT * FROM restaurants WHERE id = ?", [$restaurantId]);
$restaurant = $result ? $result->fetch_assoc() : null;
if (!$restaurant) redirect('/pages/restaurants.php');

$foodsResult = dbQuery("SELECT f.*, c.name AS category_name FROM foods f JOIN categories c ON f.category_id = c.id WHERE f.restaurant_id = ? AND f.is_available = 1 ORDER BY f.name", [$restaurantId]);
$foods = $foodsResult ? $foodsResult->fetch_all(MYSQLI_ASSOC) : [];

$img = !empty($restaurant['image_url']) ? $restaurant['image_url'] : 'https://images.unsplash.com/photo-1517248135467-4c7edcad34c4?w=1600';
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<div class="restaurant-hero" style="background-image: url('<?php echo htmlspecialchars($img); ?>')">
  <div class="restaurant-hero-overlay">
    <h1><?php echo htmlspecialchars($restaurant['name']); ?></h1>
    <p><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($restaurant['location']); ?></p>
    <?php if (!empty($restaurant['phone'])): ?>
      <p><i class="fas fa-phone"></i> <?php echo htmlspecialchars($restaurant['phone']); ?></p>
    <?php endif; ?>
    <p><i class="fas fa-utensils"></i> <?php echo count($foods); ?> items available</p>
  </div>
</div>

<section class="section" style="padding-top:20px;">
  <div style="margin-bottom:24px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
    <h2 style="font-size:1.5rem;">Menu</h2>
    <a href="restaurants.php" class="btn btn-outline" style="padding:8px 20px;font-size:0.85rem;">
      <i class="fas fa-arrow-left"></i> All Restaurants
    </a>
  </div>

  <div class="menu-grid">
    <?php if (count($foods) > 0): ?>
      <?php foreach ($foods as $item): ?>
        <div class="menu-item-card">
          <div class="menu-item-body">
            <span class="food-category"><?php echo htmlspecialchars($item['category_name']); ?></span>
            <h3><?php echo htmlspecialchars($item['name']); ?></h3>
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
    <?php else: ?>
      <div class="empty-state" style="grid-column:1/-1;">
        <i class="fas fa-utensils"></i>
        <h3>No menu items yet</h3>
        <p>This restaurant has not added any dishes yet.</p>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
