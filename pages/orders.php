<?php
$pageTitle = 'My Orders';
require_once __DIR__ . '/../includes/db.php';
if (!isAuthenticated()) redirect(loginUrl('/pages/orders.php'));

// Customer confirms the order arrived at their doorstep.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_delivered'])) {
  if (!csrfValid($_POST['csrf_token'] ?? '')) redirect('/pages/orders.php');
  $orderId = (int)($_POST['order_id'] ?? 0);
  $existingResult = $orderId > 0
    ? dbQuery("SELECT id, status FROM orders WHERE id = ? AND user_id = ?", [$orderId, $_SESSION['user_id']])
    : null;
  $existingOrder = $existingResult ? $existingResult->fetch_assoc() : null;
  if ($existingOrder && $existingOrder['status'] === 'out_for_delivery') {
    dbQuery("UPDATE orders SET status = 'delivered' WHERE id = ? AND user_id = ?", [$orderId, $_SESSION['user_id']]);
    redirect('/pages/orders.php?received=' . $orderId);
  }
  redirect('/pages/orders.php');
}

$ordersResult = dbQuery("SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC", [$_SESSION['user_id']]);
$ordersList = $ordersResult ? $ordersResult->fetch_all(MYSQLI_ASSOC) : [];

$statusMap = ['pending' => 0, 'preparing' => 1, 'out_for_delivery' => 2, 'delivered' => 3];
$steps = orderStatusSteps();

// Each status gets its own section on the page.
$statusSections = [
  'pending'          => ['label' => 'Pending Orders',    'icon' => 'fa-clock',        'badge' => 'primary',   'empty' => 'No pending orders.'],
  'preparing'        => ['label' => 'Preparing Orders',  'icon' => 'fa-fire',         'badge' => 'secondary', 'empty' => 'No orders being prepared.'],
  'out_for_delivery' => ['label' => 'On the Way',        'icon' => 'fa-motorcycle',   'badge' => 'info',      'empty' => 'No orders on the way.'],
  'delivered'        => ['label' => 'Delivered Orders',  'icon' => 'fa-check-circle', 'badge' => 'success',   'empty' => 'No delivered orders yet.'],
  'cancelled'        => ['label' => 'Cancelled Orders',  'icon' => 'fa-times-circle', 'badge' => 'danger',    'empty' => 'No cancelled orders.'],
];

$statusGroups = [];
foreach ($statusSections as $status => $section) {
  $statusGroups[$status] = [];
}
foreach ($ordersList as $order) {
  if (isset($statusGroups[$order['status']])) {
    $statusGroups[$order['status']][] = $order;
  }
}

function renderOrderCard($order, $steps, $statusMap) {
  $itemsResult = dbQuery("SELECT * FROM order_items WHERE order_id = ?", [$order['id']]);
  $orderItems = $itemsResult ? $itemsResult->fetch_all(MYSQLI_ASSOC) : [];
  $currentStep = $statusMap[$order['status']] ?? 0;
  $cancelled = $order['status'] === 'cancelled';
  include __DIR__ . '/../includes/order-card.php';
}
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<div class="tracking-container">
  <h2 style="margin-bottom:24px;"><i class="fas fa-truck"></i> My Orders</h2>

  <?php if (isset($_GET['success'])): ?>
    <div class="alert alert-success">
      <i class="fas fa-check-circle"></i> Your order has been placed! Pay cash when it is delivered.
    </div>
  <?php endif; ?>

  <?php if (isset($_GET['received'])): ?>
    <div class="alert alert-success">
      <i class="fas fa-check-circle"></i> Order #<?php echo (int)$_GET['received']; ?> marked as delivered. Thanks for confirming!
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

    <?php foreach ($statusSections as $status => $section): ?>
    <details class="order-group" data-collapse-key="customer-orders-<?php echo $status; ?>" <?php echo empty($statusGroups[$status]) ? '' : 'open'; ?>>
      <summary class="orders-section-head">
        <h3><i class="fas <?php echo $section['icon']; ?>"></i> <?php echo $section['label']; ?></h3>
        <span class="badge badge-<?php echo $section['badge']; ?>"><?php echo count($statusGroups[$status]); ?></span>
        <i class="fas fa-chevron-down group-chevron"></i>
      </summary>

      <?php if (empty($statusGroups[$status])): ?>
        <p class="history-empty"><?php echo $section['empty']; ?></p>
      <?php else: ?>
        <?php foreach ($statusGroups[$status] as $order): ?>
          <?php renderOrderCard($order, $steps, $statusMap); ?>
        <?php endforeach; ?>
      <?php endif; ?>
    </details>
    <?php endforeach; ?>

  <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
