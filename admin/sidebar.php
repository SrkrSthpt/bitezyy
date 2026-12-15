<?php
if (!defined('SITE_URL')) {
  http_response_code(403);
  exit('Forbidden');
}
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<div class="admin-sidebar">
  <h3><i class="fas fa-utensils"></i> Bitezyy Admin</h3>
  <a href="index.php" class="<?php echo $currentPage === 'index.php' ? 'active' : ''; ?>"><i class="fas fa-chart-pie"></i> Dashboard</a>
  <a href="categories.php" class="<?php echo $currentPage === 'categories.php' ? 'active' : ''; ?>"><i class="fas fa-tags"></i> Categories</a>
  <a href="foods.php" class="<?php echo $currentPage === 'foods.php' ? 'active' : ''; ?>"><i class="fas fa-utensils"></i> Foods</a>
  <a href="restaurants.php" class="<?php echo $currentPage === 'restaurants.php' ? 'active' : ''; ?>"><i class="fas fa-store"></i> Restaurants</a>
  <a href="orders.php" class="<?php echo $currentPage === 'orders.php' ? 'active' : ''; ?>"><i class="fas fa-truck"></i> Orders</a>
  <a href="<?php echo SITE_URL; ?>/index.php"><i class="fas fa-arrow-left"></i> Back to Site</a>
</div>
