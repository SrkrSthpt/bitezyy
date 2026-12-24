</main>

<footer class="footer">
  <div class="footer-container">
    <div class="footer-grid">
      <div class="footer-col">
        <h4><i class="fas fa-utensils"></i> Bitezyy</h4>
        <p>Delicious food from nearby restaurants, delivered to your doorstep. Order in a few clicks.</p>
        <div class="footer-social">
          <a href="#"><i class="fab fa-facebook-f"></i></a>
          <a href="#"><i class="fab fa-instagram"></i></a>
          <a href="#"><i class="fab fa-twitter"></i></a>
          <a href="#"><i class="fab fa-youtube"></i></a>
        </div>
      </div>
      <div class="footer-col">
        <h4>Quick Links</h4>
        <ul>
          <li><a href="<?php echo SITE_URL; ?>/index.php">Home</a></li>
          <li><a href="<?php echo SITE_URL; ?>/pages/restaurants.php">Restaurants</a></li>
          <li><a href="<?php echo SITE_URL; ?>/pages/foods.php">Foods</a></li>
          <li><a href="<?php echo SITE_URL; ?>/pages/orders.php">My Orders</a></li>
        </ul>
      </div>
      <div class="footer-col">
        <h4>Support</h4>
        <ul>
          <li><a href="#">Help Center</a></li>
          <li><a href="#">Terms of Service</a></li>
          <li><a href="#">Privacy Policy</a></li>
          <li><a href="#">Contact Us</a></li>
        </ul>
      </div>
      <div class="footer-col">
        <h4>Contact Info</h4>
        <ul>
          <li><i class="fas fa-map-marker-alt"></i> Thamel, Kathmandu</li>
          <li><i class="fas fa-phone"></i> +977 980-000-0000</li>
          <li><i class="fas fa-envelope"></i> hello@bitezyy.com</li>
          <li><i class="fas fa-money-bill-wave"></i> Cash on Delivery</li>
        </ul>
      </div>
    </div>
    <div class="footer-bottom">
      <p>&copy; <?php echo date('Y'); ?> Bitezyy. All rights reserved.</p>
    </div>
  </div>
</footer>

<script>
  window.BITEZYY = {
    baseUrl: <?php echo json_encode(SITE_URL, JSON_UNESCAPED_SLASHES); ?>,
    currency: <?php echo json_encode(CURRENCY, JSON_UNESCAPED_UNICODE); ?>,
    csrfToken: <?php echo json_encode(csrfToken()); ?>
  };
</script>
<script src="<?php echo SITE_URL; ?>/assets/js/script.js"></script>
</body>
</html>
