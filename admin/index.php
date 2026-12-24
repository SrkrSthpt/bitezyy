<?php
$pageTitle = 'Admin Dashboard';
require_once __DIR__ . '/../includes/db.php';
if (!isAdmin()) redirect(loginUrl('/admin/index.php'));

function scalar($sql, $params = []) {
  $result = dbQuery($sql, $params);
  return $result ? (float)$result->fetch_row()[0] : 0;
}

$totalRevenue = scalar("SELECT COALESCE(SUM(total), 0) FROM orders WHERE status = 'delivered'");
$totalOrders = scalar("SELECT COUNT(*) FROM orders");
$activeOrders = scalar("SELECT COUNT(*) FROM orders WHERE status NOT IN ('delivered', 'cancelled')");
$totalCustomers = scalar("SELECT COUNT(*) FROM users WHERE role = 'customer'");
$totalFoods = scalar("SELECT COUNT(*) FROM foods");
$totalCategories = scalar("SELECT COUNT(*) FROM categories");
$totalRestaurants = scalar("SELECT COUNT(*) FROM restaurants");

$recentResult = dbQuery("SELECT o.*, u.name AS customer_name FROM orders o JOIN users u ON o.user_id = u.id ORDER BY o.created_at DESC LIMIT 8");
$recentOrders = $recentResult ? $recentResult->fetch_all(MYSQLI_ASSOC) : [];
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<div class="admin-container">
  <?php include __DIR__ . '/sidebar.php'; ?>

  <div class="admin-content">
    <div class="admin-header">
      <h2>Dashboard</h2>
      <span style="color:var(--gray);">Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
    </div>

    <div class="stat-grid">
      <div class="stat-card">
        <div class="stat-icon" style="background:rgba(40,167,69,0.1);color:var(--success);"><i class="fas fa-money-bill-wave"></i></div>
        <div class="stat-number"><?php echo CURRENCY; ?><?php echo number_format($totalRevenue, 2); ?></div>
        <div class="stat-label">Revenue (Delivered)</div>
      </div>
      <div class="stat-card">
        <div class="stat-icon" style="background:rgba(255,107,53,0.1);color:var(--primary);"><i class="fas fa-shopping-bag"></i></div>
        <div class="stat-number"><?php echo (int)$totalOrders; ?></div>
        <div class="stat-label">Total Orders</div>
      </div>
      <div class="stat-card">
        <div class="stat-icon" style="background:rgba(0,78,137,0.1);color:var(--secondary);"><i class="fas fa-spinner"></i></div>
        <div class="stat-number"><?php echo (int)$activeOrders; ?></div>
        <div class="stat-label">Active Orders</div>
      </div>
      <div class="stat-card">
        <div class="stat-icon" style="background:rgba(255,193,7,0.1);color:var(--warning);"><i class="fas fa-users"></i></div>
        <div class="stat-number"><?php echo (int)$totalCustomers; ?></div>
        <div class="stat-label">Customers</div>
      </div>
      <div class="stat-card">
        <div class="stat-icon" style="background:rgba(111,66,193,0.1);color:#6f42c1;"><i class="fas fa-utensils"></i></div>
        <div class="stat-number"><?php echo (int)$totalFoods; ?></div>
        <div class="stat-label">Foods</div>
      </div>
      <div class="stat-card">
        <div class="stat-icon" style="background:rgba(23,162,184,0.1);color:var(--info);"><i class="fas fa-tags"></i></div>
        <div class="stat-number"><?php echo (int)$totalCategories; ?></div>
        <div class="stat-label">Categories</div>
      </div>
      <div class="stat-card">
        <div class="stat-icon" style="background:rgba(220,53,69,0.1);color:var(--danger);"><i class="fas fa-store"></i></div>
        <div class="stat-number"><?php echo (int)$totalRestaurants; ?></div>
        <div class="stat-label">Restaurants</div>
      </div>
    </div>

    <div class="table-container">
      <h3>Recent Orders</h3>
      <div class="table-wrapper">
        <table>
          <thead>
            <tr>
              <th>Order #</th>
              <th>Customer</th>
              <th>Total</th>
              <th>Payment</th>
              <th>Status</th>
              <th>Date</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($recentOrders as $o): ?>
            <tr>
              <td><strong>#<?php echo $o['id']; ?></strong></td>
              <td><?php echo htmlspecialchars($o['customer_name']); ?></td>
              <td><?php echo CURRENCY; ?><?php echo number_format($o['total'], 2); ?></td>
              <td><span class="badge badge-success">Cash on Delivery</span></td>
              <td><?php echo statusBadge($o['status']); ?></td>
              <td><?php echo date('M d, h:i A', strtotime($o['created_at'])); ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($recentOrders)): ?>
            <tr><td colspan="6" style="text-align:center;color:var(--gray);">No orders yet</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
