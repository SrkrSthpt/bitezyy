<?php require_once __DIR__ . '/../config.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo htmlspecialchars(!empty($pageTitle) ? $pageTitle . ' - ' . SITE_NAME : SITE_NAME . ' - Food Ordering', ENT_QUOTES, 'UTF-8'); ?></title>
  <meta name="csrf-token" content="<?php echo htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8'); ?>">
  <link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/style.css">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

<nav class="navbar">
  <div class="nav-container">
    <a href="<?php echo SITE_URL; ?>/index.php" class="nav-logo">
      <i class="fas fa-utensils"></i> Bitezyy
    </a>
    <div class="nav-toggle" id="navToggle">
      <span></span><span></span><span></span>
    </div>
    <ul class="nav-menu" id="navMenu">
      <li><a href="<?php echo SITE_URL; ?>/index.php"><i class="fas fa-home"></i> Home</a></li>
      <li><a href="<?php echo SITE_URL; ?>/pages/restaurants.php"><i class="fas fa-store"></i> Restaurants</a></li>
      <li><a href="<?php echo SITE_URL; ?>/pages/foods.php"><i class="fas fa-book-open"></i> Foods</a></li>
      <?php if (isAuthenticated()): ?>
        <?php $headerCartCount = cartCount(); ?>
        <li><a href="<?php echo SITE_URL; ?>/pages/cart.php"><i class="fas fa-shopping-cart"></i> Cart <span id="cart-count" class="cart-badge"<?php echo $headerCartCount === 0 ? ' style="display:none"' : ''; ?>><?php echo $headerCartCount; ?></span></a></li>
        <li><a href="<?php echo SITE_URL; ?>/pages/orders.php"><i class="fas fa-truck"></i> My Orders</a></li>
        <li><a href="<?php echo SITE_URL; ?>/pages/change-password.php"><i class="fas fa-key"></i> Password</a></li>
        <?php if (isAdmin()): ?>
          <li><a href="<?php echo SITE_URL; ?>/admin/index.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
        <?php endif; ?>
        <li><a href="<?php echo SITE_URL; ?>/pages/logout.php?token=<?php echo urlencode(csrfToken()); ?>"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        <li class="nav-user"><i class="fas fa-user-circle"></i> <?php echo htmlspecialchars($_SESSION['user_name']); ?></li>
      <?php else: ?>
        <li><a href="<?php echo SITE_URL; ?>/pages/login.php"><i class="fas fa-sign-in-alt"></i> Login</a></li>
        <li><a href="<?php echo SITE_URL; ?>/pages/signup.php" class="btn-nav-signup"><i class="fas fa-user-plus"></i> Sign Up</a></li>
      <?php endif; ?>
    </ul>
  </div>
</nav>

<main class="main-content">
