<?php
/**
 * Admin order table partial.
 * Expects: $orders (array), $allowedStatuses (array), $emptyText (string).
 */
if (!defined('SITE_URL')) {
  http_response_code(403);
  exit('Forbidden');
}
?>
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
      <?php $nextStatuses = orderStatusTransitions()[$o['status']] ?? [$o['status']]; ?>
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
            <?php if (count($nextStatuses) > 1): ?>
            <form method="POST" style="display:flex;gap:6px;align-items:center;">
              <?php echo csrfField(); ?>
              <input type="hidden" name="order_id" value="<?php echo $o['id']; ?>">
              <input type="hidden" name="redirect_to" value="list">
              <select name="status" style="padding:6px;border-radius:6px;border:1px solid var(--border);font-family:inherit;font-size:0.8rem;">
                <?php foreach ($nextStatuses as $status): ?>
                  <option value="<?php echo $status; ?>" <?php echo $o['status'] === $status ? 'selected' : ''; ?>>
                    <?php echo ucwords(str_replace('_', ' ', $status)); ?>
                  </option>
                <?php endforeach; ?>
              </select>
              <button type="submit" name="update_status" class="btn-edit"><i class="fas fa-check"></i> Update</button>
            </form>
            <?php endif; ?>
            <?php if ($o['status'] === 'out_for_delivery'): ?>
            <form method="POST" onsubmit="return confirm('Mark order #<?php echo $o['id']; ?> as delivered?');">
              <?php echo csrfField(); ?>
              <input type="hidden" name="order_id" value="<?php echo $o['id']; ?>">
              <input type="hidden" name="status" value="delivered">
              <input type="hidden" name="redirect_to" value="list">
              <button type="submit" name="update_status" class="btn-delivered"><i class="fas fa-check-circle"></i> Delivered</button>
            </form>
            <?php endif; ?>
            <a href="orders.php?view=<?php echo $o['id']; ?>" class="btn-edit"><i class="fas fa-eye"></i> View</a>
          </div>
        </td>
      </tr>
      <?php endforeach; ?>
      <?php if (empty($orders)): ?>
      <tr><td colspan="9" style="text-align:center;color:var(--gray);"><?php echo htmlspecialchars($emptyText); ?></td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>
