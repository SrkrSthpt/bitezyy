<?php
$pageTitle = 'Your Cart';
require_once __DIR__ . '/../includes/db.php';
if (!isAuthenticated()) redirect(loginUrl('/pages/cart.php'));

$items = cartItems();
$subtotal = 0;
foreach ($items as $item) $subtotal += $item['subtotal'];
$total = $subtotal + DELIVERY_FEE;
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<div class="cart-container">
  <h2><i class="fas fa-shopping-cart"></i> Your Cart</h2>

  <?php if (empty($items)): ?>
    <div class="cart-empty">
      <i class="fas fa-shopping-cart"></i>
      <h3>Your cart is empty</h3>
      <p>Looks like you haven't added anything yet.</p>
      <a href="foods.php" class="btn btn-primary" style="margin-top:20px">
        <i class="fas fa-utensils"></i> Browse Foods
      </a>
    </div>
  <?php else: ?>
    <div class="cart-items-container">
      <?php foreach ($items as $item): ?>
      <div class="cart-item" data-id="<?php echo $item['id']; ?>">
        <div class="cart-item-info">
          <h4><?php echo htmlspecialchars($item['name']); ?></h4>
          <p class="cart-item-restaurant"><i class="fas fa-store"></i> <?php echo htmlspecialchars($item['restaurant_name']); ?></p>
        </div>
        <div class="cart-item-qty" data-id="<?php echo $item['id']; ?>">
          <button onclick="updateCartItem(<?php echo $item['id']; ?>, -1)">&minus;</button>
          <span><?php echo $item['quantity']; ?></span>
          <button onclick="updateCartItem(<?php echo $item['id']; ?>, 1)">+</button>
        </div>
        <div class="cart-item-price" data-subtotal="<?php echo number_format($item['subtotal'], 2, '.', ''); ?>"><?php echo CURRENCY; ?><?php echo number_format($item['subtotal'], 2); ?></div>
        <button class="cart-item-remove" onclick="removeCartItem(<?php echo $item['id']; ?>)">
          <i class="fas fa-trash-alt"></i>
        </button>
      </div>
      <?php endforeach; ?>
    </div>

    <div class="cart-summary" data-delivery-fee="<?php echo DELIVERY_FEE; ?>">
      <h3 style="margin-bottom:16px;">Order Summary</h3>
      <div class="cart-summary-row">
        <span>Subtotal</span>
        <span id="cart-subtotal"><?php echo CURRENCY; ?><?php echo number_format($subtotal, 2); ?></span>
      </div>
      <div class="cart-summary-row">
        <span>Delivery Fee</span>
        <span><?php echo CURRENCY; ?><?php echo number_format(DELIVERY_FEE, 2); ?></span>
      </div>
      <div class="cart-summary-row total">
        <span>Total</span>
        <span id="cart-total"><?php echo CURRENCY; ?><?php echo number_format($total, 2); ?></span>
      </div>
      <a href="checkout.php" class="btn btn-primary" style="width:100%;justify-content:center;margin-top:20px;">
        <i class="fas fa-money-bill-wave"></i> Proceed to Checkout
      </a>
      <p class="cod-note"><i class="fas fa-info-circle"></i> Cash on Delivery only</p>
    </div>
  <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
