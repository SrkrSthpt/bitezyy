<?php
$pageTitle = 'Manage Orders';
require_once __DIR__ . '/../includes/db.php';
if (!isAdmin()) redirect(loginUrl('/admin/orders.php'));

$allowedStatuses = ['pending', 'preparing', 'out_for_delivery', 'delivered', 'cancelled'];
$statusTransitions = orderStatusTransitions();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
  $orderId = (int)($_POST['order_id'] ?? 0);
  $status = $_POST['status'] ?? '';

  if (csrfValid($_POST['csrf_token'] ?? '') && $orderId > 0 && in_array($status, $allowedStatuses, true)) {
    $currentResult = dbQuery("SELECT status FROM orders WHERE id = ?", [$orderId]);
    $currentOrder = $currentResult ? $currentResult->fetch_assoc() : null;
    $allowedNext = $currentOrder ? ($statusTransitions[$currentOrder['status']] ?? []) : [];
    if (in_array($status, $allowedNext, true)) {
      dbQuery("UPDATE orders SET status = ? WHERE id = ?", [$status, $orderId]);
    }
  }
  if (($_POST['redirect_to'] ?? '') === 'list') redirect('/admin/orders.php');
  redirect('/admin/orders.php?view=' . $orderId);
}

$ordersResult = dbQuery("SELECT o.*, u.name AS customer_name, u.email,
                         (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.id) AS item_count
                         FROM orders o JOIN users u ON o.user_id = u.id
                         ORDER BY o.created_at DESC");
$orders = $ordersResult ? $ordersResult->fetch_all(MYSQLI_ASSOC) : [];

// Group orders by status so each status gets its own section.
$statusGroups = [];
foreach ($allowedStatuses as $status) {
  $statusGroups[$status] = [];
}
foreach ($orders as $o) {
  if (isset($statusGroups[$o['status']])) {
    $statusGroups[$o['status']][] = $o;
  }
}

$statusSections = [
  'pending'          => ['label' => 'Pending Orders',    'icon' => 'fa-clock',        'badge' => 'primary',   'empty' => 'No pending orders.'],
  'preparing'        => ['label' => 'Preparing Orders',  'icon' => 'fa-fire',         'badge' => 'secondary', 'empty' => 'No orders are being prepared.'],
  'out_for_delivery' => ['label' => 'On the Way',        'icon' => 'fa-motorcycle',   'badge' => 'info',      'empty' => 'No orders on the way.'],
  'delivered'        => ['label' => 'Delivered Orders',  'icon' => 'fa-check-circle', 'badge' => 'success',   'empty' => 'No delivered orders yet.'],
  'cancelled'        => ['label' => 'Cancelled Orders',  'icon' => 'fa-times-circle', 'badge' => 'danger',    'empty' => 'No cancelled orders.'],
];

$viewOrder = null;
$viewItems = [];
$viewId = (int)($_GET['view'] ?? 0);
if ($viewId > 0) {
  $viewResult = dbQuery("SELECT o.*, u.name AS customer_name, u.email FROM orders o JOIN users u ON o.user_id = u.id WHERE o.id = ?", [$viewId]);
  $viewOrder = $viewResult ? $viewResult->fetch_assoc() : null;
  if ($viewOrder) {
    $itemsResult = dbQuery("SELECT * FROM order_items WHERE order_id = ?", [$viewId]);
    $viewItems = $itemsResult ? $itemsResult->fetch_all(MYSQLI_ASSOC) : [];
  }
}
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<div class="admin-container">
  <?php include __DIR__ . '/sidebar.php'; ?>

  <div class="admin-content">
    <div class="admin-header">
      <h2>Manage Orders</h2>
    </div>

    <?php if ($viewOrder): ?>
    <div class="order-detail-panel">
      <div class="order-header">
        <span class="order-id"><i class="fas fa-receipt"></i> Order #<?php echo $viewOrder['id']; ?></span>
        <?php echo statusBadge($viewOrder['status']); ?>
        <a href="orders.php" class="btn btn-outline" style="margin-left:auto;padding:6px 16px;font-size:0.8rem;"><i class="fas fa-times"></i> Close</a>
      </div>
      <div class="order-detail-grid">
        <div>
          <p><strong>Customer:</strong> <?php echo htmlspecialchars($viewOrder['customer_name']); ?></p>
          <p><strong>Email:</strong> <?php echo htmlspecialchars($viewOrder['email']); ?></p>
          <p><strong>Phone:</strong> <?php echo htmlspecialchars($viewOrder['phone']); ?></p>
          <p><strong>Address:</strong> <?php echo htmlspecialchars($viewOrder['delivery_address']); ?></p>
          <?php if (!empty($viewOrder['notes'])): ?>
            <p><strong>Notes:</strong> <?php echo htmlspecialchars($viewOrder['notes']); ?></p>
          <?php endif; ?>
          <p><strong>Payment:</strong> <span class="badge badge-success">Cash on Delivery</span></p>
          <p><strong>Placed:</strong> <?php echo date('M d, Y h:i A', strtotime($viewOrder['created_at'])); ?></p>
        </div>
        <div>
          <table class="mini-table">
            <thead><tr><th>Item</th><th>Qty</th><th>Price</th><th>Subtotal</th></tr></thead>
            <tbody>
              <?php foreach ($viewItems as $item): ?>
              <tr>
                <td><?php echo htmlspecialchars($item['food_name']); ?></td>
                <td><?php echo (int)$item['quantity']; ?></td>
                <td><?php echo CURRENCY; ?><?php echo number_format($item['price'], 2); ?></td>
                <td><?php echo CURRENCY; ?><?php echo number_format($item['price'] * $item['quantity'], 2); ?></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
          <p style="text-align:right;margin-top:12px;font-size:0.95rem;color:var(--gray);">
            Item Subtotal: <?php echo CURRENCY; ?><?php echo number_format($viewOrder['total'] - $viewOrder['delivery_fee'], 2); ?><br>
            Delivery Charge: <?php echo CURRENCY; ?><?php echo number_format($viewOrder['delivery_fee'], 2); ?>
          </p>
          <p style="text-align:right;margin-top:6px;font-size:1.1rem;"><strong>Final Bill: <?php echo CURRENCY; ?><?php echo number_format($viewOrder['total'], 2); ?></strong></p>
        </div>
      </div>

      <?php $nextStatuses = $statusTransitions[$viewOrder['status']] ?? [$viewOrder['status']]; ?>
      <div class="admin-status-form">
        <?php if (count($nextStatuses) > 1): ?>
        <form method="POST">
          <?php echo csrfField(); ?>
          <input type="hidden" name="order_id" value="<?php echo $viewOrder['id']; ?>">
          <input type="hidden" name="redirect_to" value="view">
          <label for="order-status">Order status</label>
          <select name="status" id="order-status">
            <?php foreach ($nextStatuses as $status): ?>
              <option value="<?php echo $status; ?>" <?php echo $viewOrder['status'] === $status ? 'selected' : ''; ?>>
                <?php echo ucwords(str_replace('_', ' ', $status)); ?>
              </option>
            <?php endforeach; ?>
          </select>
          <button type="submit" name="update_status" class="btn btn-primary"><i class="fas fa-save"></i> Save Status</button>
        </form>
        <?php else: ?>
          <span style="color:var(--gray);font-size:0.9rem;">This order is closed &mdash; no further status changes are allowed.</span>
        <?php endif; ?>

        <?php if ($viewOrder['status'] === 'out_for_delivery'): ?>
        <form method="POST" onsubmit="return confirm('Mark order #<?php echo $viewOrder['id']; ?> as delivered?');">
          <?php echo csrfField(); ?>
          <input type="hidden" name="order_id" value="<?php echo $viewOrder['id']; ?>">
          <input type="hidden" name="status" value="delivered">
          <input type="hidden" name="redirect_to" value="view">
          <button type="submit" name="update_status" class="btn btn-success"><i class="fas fa-check-circle"></i> Mark as Delivered</button>
        </form>
        <?php endif; ?>
      </div>
    </div>
    <?php endif; ?>

    <?php foreach ($statusSections as $status => $section): ?>
    <details class="table-container admin-order-group" data-collapse-key="admin-orders-<?php echo $status; ?>" <?php echo empty($statusGroups[$status]) ? '' : 'open'; ?>>
      <summary class="admin-group-head">
        <span class="admin-group-title"><i class="fas <?php echo $section['icon']; ?>"></i> <?php echo $section['label']; ?></span>
        <span class="badge badge-<?php echo $section['badge']; ?>"><?php echo count($statusGroups[$status]); ?></span>
        <i class="fas fa-chevron-down group-chevron"></i>
      </summary>
      <?php $orders = $statusGroups[$status]; $emptyText = $section['empty']; include __DIR__ . '/order-table.php'; ?>
    </details>
    <?php endforeach; ?>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
