<?php
$pageTitle = 'Home';
require_once __DIR__ . '/includes/db.php';
include __DIR__ . '/includes/header.php';
?>

<section class="hero">
  <div class="hero-slider">
    <div class="hero-slide active" style="background-image: url('https://images.unsplash.com/photo-1504674900247-0877df9cc836?w=1600')"></div>
    <div class="hero-slide" style="background-image: url('https://images.unsplash.com/photo-1565299624946-b28f40a0ae38?w=1600')"></div>
    <div class="hero-slide" style="background-image: url('https://images.unsplash.com/photo-1555939594-58d7cb561ad1?w=1600')"></div>
    <div class="hero-slide" style="background-image: url('https://images.unsplash.com/photo-1567620905732-2d1ec7ab7445?w=1600')"></div>
  </div>
  <div class="hero-overlay">
    <h1>Delicious Food, <span>Delivered Fast</span></h1>
    <p>Order from nearby restaurants. Fresh food, fast delivery, cash on delivery.</p>
    <form class="hero-search" method="GET" action="<?php echo SITE_URL; ?>/pages/foods.php">
      <input type="text" name="search" placeholder="Search for dishes or restaurants...">
      <button type="submit"><i class="fas fa-search"></i> Search</button>
    </form>
  </div>
</section>

<section class="section">
  <div class="section-header">
    <h2>Food <span>Categories</span></h2>
    <p>Pick a category and find your next favorite meal</p>
  </div>
  <div class="category-grid">
    <?php
    $categories = dbQuery("SELECT c.*, COUNT(f.id) AS food_count FROM categories c LEFT JOIN foods f ON f.category_id = c.id GROUP BY c.id ORDER BY c.name");
    if ($categories && $categories->num_rows > 0):
      while ($cat = $categories->fetch_assoc()):
    ?>
    <a class="category-card" href="<?php echo SITE_URL; ?>/pages/foods.php?category=<?php echo $cat['id']; ?>">
      <div class="category-icon"><i class="fas <?php echo htmlspecialchars($cat['icon'] ?: 'fa-utensils'); ?>"></i></div>
      <h3><?php echo htmlspecialchars($cat['name']); ?></h3>
      <p><?php echo (int)$cat['food_count']; ?> items</p>
    </a>
    <?php endwhile; else: ?>
    <p style="text-align:center;color:var(--gray);grid-column:1/-1;">No categories available yet.</p>
    <?php endif; ?>
  </div>
</section>

<section class="section" style="background: white; padding: 80px 20px; max-width: 100%;">
  <div class="section-header">
    <h2>Nearby <span>Restaurants</span></h2>
    <p>Browse the best restaurants around you</p>
  </div>
  <div style="max-width: 1200px; margin: 0 auto;">
    <div class="restaurant-grid">
      <?php
      $restaurants = dbQuery("SELECT r.*, COUNT(f.id) AS food_count, ROUND(AVG(f.rating), 1) AS avg_rating FROM restaurants r LEFT JOIN foods f ON f.restaurant_id = r.id GROUP BY r.id ORDER BY r.id DESC LIMIT 6");
      if ($restaurants && $restaurants->num_rows > 0):
        while ($r = $restaurants->fetch_assoc()):
          $img = restaurantImageUrl($r['image_url']);
      ?>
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
      <?php endwhile; else: ?>
      <p style="text-align:center;color:var(--gray);grid-column:1/-1;">No restaurants available yet.</p>
      <?php endif; ?>
    </div>
  </div>
</section>

<section class="section">
  <div class="section-header">
    <h2>Popular <span>Foods</span></h2>
    <p>Top-rated dishes from our restaurants</p>
  </div>
  <div class="menu-grid">
    <?php
    $popular = dbQuery("SELECT f.*, r.name AS restaurant_name, c.name AS category_name FROM foods f JOIN restaurants r ON f.restaurant_id = r.id JOIN categories c ON f.category_id = c.id WHERE f.is_available = 1 ORDER BY f.rating DESC, f.name LIMIT 8");
    if ($popular && $popular->num_rows > 0):
      while ($item = $popular->fetch_assoc()):
    ?>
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
    <?php endwhile; else: ?>
    <p style="grid-column:1/-1;text-align:center;color:var(--gray);">No foods available yet.</p>
    <?php endif; ?>
  </div>
</section>

<section class="section" style="background: white; padding: 80px 20px; max-width: 100%;">
  <div class="section-header">
    <h2>How It <span>Works</span></h2>
    <p>Three simple steps to get your food delivered</p>
  </div>
  <div class="features-grid">
    <div class="feature-card">
      <div class="feature-icon"><i class="fas fa-store"></i></div>
      <h3>Browse Restaurants</h3>
      <p>Find nearby restaurants and explore their menus.</p>
    </div>
    <div class="feature-card">
      <div class="feature-icon"><i class="fas fa-shopping-cart"></i></div>
      <h3>Add to Cart</h3>
      <p>Pick your favorite dishes and add them to your cart.</p>
    </div>
    <div class="feature-card">
      <div class="feature-icon"><i class="fas fa-money-bill-wave"></i></div>
      <h3>Cash on Delivery</h3>
      <p>Place your order and pay when it arrives at your door.</p>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
