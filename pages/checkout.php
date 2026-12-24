<?php
$pageTitle = 'Checkout';
require_once __DIR__ . '/../includes/db.php';
if (!isAuthenticated()) redirect(loginUrl('/pages/checkout.php'));

$items = cartItems();
if (empty($items)) redirect('/pages/cart.php');

$userResult = dbQuery("SELECT * FROM users WHERE id = ?", [$_SESSION['user_id']]);
$user = $userResult ? $userResult->fetch_assoc() : null;

$subtotal = 0;
foreach ($items as $item) $subtotal += $item['subtotal'];
$total = $subtotal + DELIVERY_FEE;

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $phone = sanitize($_POST['phone'] ?? '');
  $address = sanitize($_POST['address'] ?? '');
  $notes = sanitize($_POST['notes'] ?? '');

  if (!csrfValid($_POST['csrf_token'] ?? '')) {
    $error = 'Your session expired. Please refresh the page and try again.';
  } elseif (empty($phone) || empty($address)) {
    $error = 'Please provide a phone number and delivery address.';
  } elseif (exceedsLength($phone, 20)) {
    $error = 'Phone number must be 20 characters or fewer.';
  } elseif (exceedsLength($address, 500)) {
    $error = 'Delivery address must be 500 characters or fewer.';
  } elseif (exceedsLength($notes, 500)) {
    $error = 'Order notes must be 500 characters or fewer.';
  } else {
    $conn = getDB();
    $conn->begin_transaction();
    try {
      $orderId = dbInsert("INSERT INTO orders (user_id, total, delivery_fee, status, payment_method, delivery_address, phone, notes) VALUES (?, ?, ?, 'pending', 'cod', ?, ?, ?)",
        [$_SESSION['user_id'], $total, DELIVERY_FEE, $address, $phone, $notes]);
      if (!$orderId) throw new RuntimeException('Order insert failed');

      foreach ($items as $item) {
        dbInsert("INSERT INTO order_items (order_id, food_id, food_name, quantity, price) VALUES (?, ?, ?, ?, ?)",
          [$orderId, $item['id'], $item['name'], $item['quantity'], $item['price']]);
      }
      $conn->commit();
      $_SESSION['cart'] = [];
      redirect('/pages/orders.php?success=1');
    } catch (Throwable $e) {
      $conn->rollback();
      $error = 'Could not place your order. Please try again.';
    }
  }
}
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<div class="checkout-container">
  <h2><i class="fas fa-truck"></i> Checkout</h2>

  <?php if ($error): ?>
    <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></div>
  <?php endif; ?>

  <div class="checkout-grid">
    <form method="POST" action="" class="checkout-form" data-validate>
      <?php echo csrfField(); ?>
      <h3>Delivery Details</h3>
      <div class="form-group">
        <label for="phone">Phone Number</label>
        <input type="text" id="phone" name="phone" required maxlength="20" placeholder="98XXXXXXXX"
               value="<?php echo htmlspecialchars(isset($_POST['phone']) ? postValue('phone') : ($user['phone'] ?? '')); ?>">
        <div class="error-text">Please enter your phone number</div>
      </div>
      <div class="form-group">
        <label for="address">Delivery Address</label>
        <input type="text" id="address" name="address" required maxlength="500" placeholder="Street, area, city"
               value="<?php echo htmlspecialchars(isset($_POST['address']) ? postValue('address') : ($user['address'] ?? '')); ?>">
        <div class="error-text">Please enter your delivery address</div>
      </div>
      <div class="form-group">
        <label for="notes">Order Notes (optional)</label>
        <input type="text" id="notes" name="notes" maxlength="500" placeholder="Any special instructions?"
               value="<?php echo htmlspecialchars(postValue('notes')); ?>">
      </div>

      <h3 style="margin-top:28px;">Payment Method</h3>
      <div class="payment-option active">
        <i class="fas fa-money-bill-wave"></i>
        <div>
          <strong>Cash on Delivery</strong>
          <p>Pay with cash when your food arrives.</p>
        </div>
        <i class="fas fa-check-circle"></i>
      </div>

      <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;margin-top:24px;padding:16px;">
        <i class="fas fa-check-circle"></i> Place Order (<?php echo CURRENCY; ?><?php echo number_format($total, 2); ?>)
      </button>
    </form>

    <div class="checkout-summary">
      <h3>Your Order</h3>
      <?php foreach ($items as $item): ?>
        <div class="checkout-item">
          <span><?php echo (int)$item['quantity']; ?> &times; <?php echo htmlspecialchars($item['name']); ?></span>
          <span><?php echo CURRENCY; ?><?php echo number_format($item['subtotal'], 2); ?></span>
        </div>
      <?php endforeach; ?>
      <div class="checkout-item"><span>Subtotal</span><span><?php echo CURRENCY; ?><?php echo number_format($subtotal, 2); ?></span></div>
      <div class="checkout-item"><span>Delivery Fee</span><span><?php echo CURRENCY; ?><?php echo number_format(DELIVERY_FEE, 2); ?></span></div>
      <div class="checkout-item total"><span>Total</span><span><?php echo CURRENCY; ?><?php echo number_format($total, 2); ?></span></div>
      <p class="cod-note"><i class="fas fa-info-circle"></i> Pay in cash when your order is delivered.</p>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
