<?php
/**
 * Order card partial.
 * Expects: $order, $orderItems, $currentStep, $cancelled, $steps.
 */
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

  <?php if ($order['status'] === 'out_for_delivery'): ?>
    <div class="order-arrived">
      <p><i class="fas fa-motorcycle"></i> Your order has arrived at your doorstep. Please confirm once you receive it.</p>
      <form method="POST" action="" onsubmit="return confirm('Confirm that order #<?php echo (int)$order['id']; ?> was delivered to you?');">
        <?php echo csrfField(); ?>
        <input type="hidden" name="order_id" value="<?php echo (int)$order['id']; ?>">
        <button type="submit" name="mark_delivered" value="1" class="btn btn-success">
          <i class="fas fa-check-circle"></i> Order Received &mdash; Mark as Delivered
        </button>
      </form>
    </div>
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
