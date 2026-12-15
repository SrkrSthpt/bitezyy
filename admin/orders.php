<?php require_once __DIR__ . '/../includes/db.php';
if (!isAdmin()) redirect('/pages/login.php');

$allowedStatuses = ['pending', 'preparing', 'out_for_delivery', 'delivered', 'cancelled'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
  $orderId = (int)($_POST['order_id'] ?? 0);
  $status = $_POST['status'] ?? '';
  if ($orderId > 0 && in_array($status, $allowedStatuses, true)) {
    dbQuery("UPDATE orders SET status = ? WHERE id = ?", [$status, $orderId]);
  }
  redirect('/admin/orders.php?view=' . $orderId);
}

$ordersResult = dbQuery("SELECT o.*, u.name AS customer_name, u.email,
                         (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.id) AS item_count
                         FROM orders o JOIN users u ON o.user_id = u.id
                         ORDER BY o.created_at DESC");
$orders = $ordersResult ? $ordersResult->fetch_all(MYSQLI_ASSOC) : [];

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
    </div>
    <?php endif; ?>

    <div class="table-container">
      <div class="table-wrapper">
        <table>
          <thead>
            <tr>
              <th>Order #</th>
              <th>Customer</th>
              <th>Phone</th>
              <th>Items</th>
              <th>Total</th>
              <th>Payment</th>
              <th>Status</th>
              <th>Date</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($orders as $o): ?>
            <tr>
              <td><strong>#<?php echo $o['id']; ?></strong></td>
              <td><?php echo htmlspecialchars($o['customer_name']); ?></td>
              <td><?php echo htmlspecialchars($o['phone']); ?></td>
              <td><?php echo (int)$o['item_count']; ?></td>
              <td><?php echo CURRENCY; ?><?php echo number_format($o['total'], 2); ?></td>
              <td><span class="badge badge-success">COD</span></td>
              <td><?php echo statusBadge($o['status']); ?></td>
              <td><?php echo date('M d, h:i A', strtotime($o['created_at'])); ?></td>
              <td>
                <div class="action-btns">
                  <form method="POST" style="display:flex;gap:6px;align-items:center;">
                    <input type="hidden" name="order_id" value="<?php echo $o['id']; ?>">
                    <select name="status" style="padding:6px;border-radius:6px;border:1px solid var(--border);font-family:inherit;font-size:0.8rem;">
                      <?php foreach ($allowedStatuses as $status): ?>
                        <option value="<?php echo $status; ?>" <?php echo $o['status'] === $status ? 'selected' : ''; ?>>
                          <?php echo ucwords(str_replace('_', ' ', $status)); ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                    <button type="submit" name="update_status" class="btn-edit"><i class="fas fa-check"></i></button>
                  </form>
                  <a href="orders.php?view=<?php echo $o['id']; ?>" class="btn-edit"><i class="fas fa-eye"></i> View</a>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($orders)): ?>
            <tr><td colspan="9" style="text-align:center;color:var(--gray);">No orders yet</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
