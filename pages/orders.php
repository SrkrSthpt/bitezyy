<?php require_once __DIR__ . '/../includes/db.php';
if (!isAuthenticated()) redirect('/pages/login.php');

$ordersResult = dbQuery("SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC", [$_SESSION['user_id']]);
$ordersList = $ordersResult ? $ordersResult->fetch_all(MYSQLI_ASSOC) : [];

$statusMap = ['pending' => 0, 'preparing' => 1, 'out_for_delivery' => 2, 'delivered' => 3];
$steps = orderStatusSteps();
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<div class="tracking-container">
  <h2 style="margin-bottom:24px;"><i class="fas fa-truck"></i> My Orders</h2>

  <?php if (isset($_GET['success'])): ?>
    <div class="alert alert-success">
      <i class="fas fa-check-circle"></i> Your order has been placed! Pay cash when it is delivered.
    </div>
  <?php endif; ?>

  <?php if (empty($ordersList)): ?>
    <div class="empty-state">
      <i class="fas fa-box-open"></i>
      <h3>No orders yet</h3>
      <p>Place your first order to see it here.</p>
      <a href="foods.php" class="btn btn-primary" style="margin-top:20px">
        <i class="fas fa-utensils"></i> Order Now
      </a>
    </div>
  <?php else: ?>
    <?php foreach ($ordersList as $order):
      $itemsResult = dbQuery("SELECT * FROM order_items WHERE order_id = ?", [$order['id']]);
      $orderItems = $itemsResult ? $itemsResult->fetch_all(MYSQLI_ASSOC) : [];
      $currentStep = $statusMap[$order['status']] ?? 0;
      $cancelled = $order['status'] === 'cancelled';
    ?>
    <div class="order-card">
      <div class="order-header">
        <span class="order-id"><i class="fas fa-receipt"></i> Order #<?php echo $order['id']; ?></span>
        <?php echo statusBadge($order['status']); ?>
      </div>

      <?php if (!$cancelled): ?>
      <div class="progress-container">
        <div class="progress-bar-fill" style="width:0%"></div>
        <?php $idx = 0; foreach ($steps as $status => $step): ?>
          <div class="progress-step <?php echo $idx < $currentStep ? 'completed' : ($idx === $currentStep ? 'active' : ''); ?>">
            <div class="step-icon"><i class="fas <?php echo $step['icon']; ?>"></i></div>
            <span class="step-label"><?php echo $step['label']; ?></span>
          </div>
        <?php $idx++; endforeach; ?>
      </div>
      <?php else: ?>
        <div class="alert alert-danger" style="margin:16px 0;"><i class="fas fa-times-circle"></i> This order was cancelled.</div>
      <?php endif; ?>

      <div class="order-items">
        <?php foreach ($orderItems as $item): ?>
          <div class="order-item-row">
            <span><?php echo (int)$item['quantity']; ?> &times; <?php echo htmlspecialchars($item['food_name']); ?></span>
            <span><?php echo CURRENCY; ?><?php echo number_format($item['price'] * $item['quantity'], 2); ?></span>
          </div>
        <?php endforeach; ?>
      </div>

      <div class="order-bill">
        <div class="order-bill-row">
          <span>Item Subtotal</span>
          <span><?php echo CURRENCY; ?><?php echo number_format($order['total'] - $order['delivery_fee'], 2); ?></span>
        </div>
        <div class="order-bill-row">
          <span>Delivery Charge</span>
          <span><?php echo CURRENCY; ?><?php echo number_format($order['delivery_fee'], 2); ?></span>
        </div>
        <div class="order-bill-row total">
          <span>Final Bill</span>
          <span><?php echo CURRENCY; ?><?php echo number_format($order['total'], 2); ?></span>
        </div>
      </div>

      <div class="order-meta">
        <span><i class="fas fa-calendar"></i> <?php echo date('M d, Y h:i A', strtotime($order['created_at'])); ?></span>
        <span><i class="fas fa-money-bill-wave"></i> Cash on Delivery</span>
        <span><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($order['delivery_address']); ?></span>
      </div>
    </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
