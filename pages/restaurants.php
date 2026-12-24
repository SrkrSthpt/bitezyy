<?php
$pageTitle = 'Restaurants';
require_once __DIR__ . '/../includes/db.php';

$searchRaw = trim($_GET['search'] ?? '');
$search = sanitize($searchRaw);

$sql = "SELECT r.*, COUNT(f.id) AS food_count, ROUND(AVG(f.rating), 1) AS avg_rating FROM restaurants r LEFT JOIN foods f ON f.restaurant_id = r.id";
$params = [];
if ($searchRaw !== '') {
  $sql .= " WHERE r.name LIKE ? OR r.location LIKE ?";
  $like = likePattern($searchRaw);
  $params = [$like, $like];
}
$sql .= " GROUP BY r.id ORDER BY r.name";

$result = dbQuery($sql, $params);
$restaurants = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<section class="section">
  <div class="section-header">
    <h2>Nearby <span>Restaurants</span></h2>
    <p>Find restaurants around you and explore their menus</p>
  </div>

  <form class="filter-bar" method="GET" action="">
    <input type="text" name="search" placeholder="Search by restaurant name or area..." value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>">
    <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Search</button>
    <?php if ($searchRaw !== ''): ?>
      <a href="restaurants.php" class="btn btn-outline"><i class="fas fa-times"></i> Clear</a>
    <?php endif; ?>
  </form>

  <?php if (count($restaurants) > 0): ?>
  <div class="restaurant-grid">
    <?php foreach ($restaurants as $r): ?>
      <?php $img = restaurantImageUrl($r['image_url']); ?>
      <div class="restaurant-card" onclick="window.location.href='<?php echo SITE_URL; ?>/pages/restaurant.php?id=<?php echo $r['id']; ?>'">
        <div class="restaurant-card-img" style="background-image: url('<?php echo htmlspecialchars($img, ENT_QUOTES, 'UTF-8'); ?>')">
          <div class="overlay"></div>
          <?php if ($r['avg_rating'] !== null): ?>
            <div class="rating"><i class="fas fa-star"></i> <?php echo number_format((float)$r['avg_rating'], 1); ?></div>
          <?php else: ?>
            <div class="rating">New</div>
          <?php endif; ?>
        </div>
        <div class="restaurant-card-body">
          <h3><?php echo htmlspecialchars($r['name']); ?></h3>
          <p><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($r['location']); ?></p>
          <p style="color: var(--gray); font-size:0.8rem;"><i class="fas fa-utensils"></i> <?php echo (int)$r['food_count']; ?> items</p>
          <a href="<?php echo SITE_URL; ?>/pages/restaurant.php?id=<?php echo $r['id']; ?>" class="btn">View Menu <i class="fas fa-arrow-right"></i></a>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
  <?php else: ?>
    <div class="empty-state">
      <i class="fas fa-store"></i>
      <h3>No restaurants found</h3>
      <p>Try a different restaurant name or area.</p>
    </div>
  <?php endif; ?>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
