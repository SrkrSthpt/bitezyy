<?php
$pageTitle = 'Manage Foods';
require_once __DIR__ . '/../includes/db.php';
requireAdmin('/admin/foods.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
  if (!csrfValid($_POST['csrf_token'] ?? '')) redirect('/admin/foods.php');

  $name = sanitize($_POST['name'] ?? '');
  $restaurantId = (int)($_POST['restaurant_id'] ?? 0);
  $categoryId = (int)($_POST['category_id'] ?? 0);
  $description = sanitize($_POST['description'] ?? '');
  $price = (float)($_POST['price'] ?? 0);
  $ratingInput = sanitize($_POST['rating'] ?? '');
  $rating = $ratingInput === '' ? 4.5 : min(5, max(0, (float)$ratingInput));
  $imageUrl = sanitize($_POST['image_url'] ?? '');
  $available = !empty($_POST['is_available']) ? 1 : 0;
  $id = (int)($_POST['id'] ?? 0);

  if ($name === '' || $restaurantId <= 0 || $categoryId <= 0 || $price <= 0 || $price > 99999999.99) {
    redirect('/admin/foods.php?error=invalid');
  }

  if (exceedsLength($name, 150) || exceedsLength($description, 1000) || exceedsLength($imageUrl, 255)) {
    redirect('/admin/foods.php?error=length');
  }

  $restaurantExists = dbQuery("SELECT id FROM restaurants WHERE id = ?", [$restaurantId]);
  $categoryExists = dbQuery("SELECT id FROM categories WHERE id = ?", [$categoryId]);
  if (!$restaurantExists || $restaurantExists->num_rows === 0 || !$categoryExists || $categoryExists->num_rows === 0) {
    redirect('/admin/foods.php?error=invalid');
  }

  try {
    if ($_POST['action'] === 'add') {
      dbInsert("INSERT INTO foods (restaurant_id, category_id, name, description, price, rating, image_url, is_available) VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
        [$restaurantId, $categoryId, $name, $description, $price, $rating, $imageUrl, $available]);
    } else {
      dbQuery("UPDATE foods SET restaurant_id = ?, category_id = ?, name = ?, description = ?, price = ?, rating = ?, image_url = ?, is_available = ? WHERE id = ?",
        [$restaurantId, $categoryId, $name, $description, $price, $rating, $imageUrl, $available, $id]);
    }
  } catch (Throwable $e) {
    redirect('/admin/foods.php?error=invalid');
  }
  redirect('/admin/foods.php?saved=1');
}

$foodsResult = dbQuery("SELECT f.*, r.name AS restaurant_name, c.name AS category_name
                        FROM foods f
                        JOIN restaurants r ON f.restaurant_id = r.id
                        JOIN categories c ON f.category_id = c.id
                        ORDER BY f.name");
$foods = $foodsResult ? $foodsResult->fetch_all(MYSQLI_ASSOC) : [];

$restaurantsResult = dbQuery("SELECT * FROM restaurants ORDER BY name");
$restaurants = $restaurantsResult ? $restaurantsResult->fetch_all(MYSQLI_ASSOC) : [];

$categoriesResult = dbQuery("SELECT * FROM categories ORDER BY name");
$categories = $categoriesResult ? $categoriesResult->fetch_all(MYSQLI_ASSOC) : [];
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<div class="admin-container">
  <?php include __DIR__ . '/sidebar.php'; ?>

  <div class="admin-content">
    <div class="admin-header">
      <h2>Manage Foods</h2>
      <button class="btn btn-primary" onclick="openFoodModal()"><i class="fas fa-plus"></i> Add Food</button>
    </div>

    <?php if (($_GET['error'] ?? '') === 'length'): ?>
      <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> Food name (150), description (1000) and image URL (255) have maximum lengths.</div>
    <?php elseif (($_GET['error'] ?? '') === 'invalid'): ?>
      <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> Please enter a food name, choose a restaurant and category, and set a price between 0 and 99,999,999.99.</div>
    <?php elseif (isset($_GET['saved'])): ?>
      <div class="alert alert-success"><i class="fas fa-check-circle"></i> Food item saved successfully.</div>
    <?php endif; ?>

    <div class="table-container">
      <div class="table-wrapper">
        <table>
          <thead>
            <tr>
              <th>ID</th>
              <th>Name</th>
              <th>Restaurant</th>
              <th>Category</th>
              <th>Price</th>
              <th>Rating</th>
              <th>Available</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($foods as $food): ?>
            <tr>
              <td>#<?php echo $food['id']; ?></td>
              <td><strong><?php echo htmlspecialchars($food['name']); ?></strong></td>
              <td><span class="badge badge-secondary"><?php echo htmlspecialchars($food['restaurant_name']); ?></span></td>
              <td><span class="badge badge-primary"><?php echo htmlspecialchars($food['category_name']); ?></span></td>
              <td><?php echo CURRENCY; ?><?php echo number_format($food['price'], 2); ?></td>
              <td><i class="fas fa-star" style="color:var(--warning);font-size:0.8rem;"></i> <?php echo number_format((float)$food['rating'], 1); ?></td>
              <td>
                <span class="badge badge-<?php echo $food['is_available'] ? 'success' : 'danger'; ?>">
                  <?php echo $food['is_available'] ? 'Yes' : 'No'; ?>
                </span>
              </td>
              <td>
                <div class="action-btns">
                  <button class="btn-edit" onclick="openFoodModal(<?php echo htmlspecialchars(json_encode($food)); ?>)"><i class="fas fa-edit"></i> Edit</button>
                  <button class="btn-delete" onclick="deleteItem('food', <?php echo $food['id']; ?>)"><i class="fas fa-trash"></i> Delete</button>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($foods)): ?>
            <tr><td colspan="8" style="text-align:center;color:var(--gray);">No foods yet</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<div class="modal-overlay" id="foodModal">
  <div class="modal">
    <h3 id="foodModalTitle">Add Food</h3>
    <form method="POST">
      <?php echo csrfField(); ?>
      <input type="hidden" name="action" id="foodAction" value="add">
      <input type="hidden" name="id" id="foodId" value="">
      <div class="form-group">
        <label>Food Name</label>
        <input type="text" name="name" id="foodName" required maxlength="150" placeholder="e.g. Steam Buff Momo">
      </div>
      <div class="form-group">
        <label>Restaurant</label>
        <select name="restaurant_id" id="foodRestaurant" required>
          <option value="">Select Restaurant</option>
          <?php foreach ($restaurants as $r): ?>
            <option value="<?php echo $r['id']; ?>"><?php echo htmlspecialchars($r['name']); ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Category</label>
        <select name="category_id" id="foodCategory" required>
          <option value="">Select Category</option>
          <?php foreach ($categories as $cat): ?>
            <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Description</label>
        <input type="text" name="description" id="foodDescription" maxlength="1000" placeholder="Brief description">
      </div>
      <div class="form-group">
        <label>Price (Rs.)</label>
        <input type="number" name="price" id="foodPrice" step="0.01" min="0" max="99999999.99" required placeholder="0.00">
      </div>
      <div class="form-group">
        <label>Rating (0-5)</label>
        <input type="number" name="rating" id="foodRating" step="0.1" min="0" max="5" placeholder="4.5">
      </div>
      <div class="form-group">
        <label>Image URL (optional)</label>
        <input type="text" name="image_url" id="foodImage" maxlength="255" placeholder="https://...">
      </div>
      <div class="form-group" style="display:flex;align-items:center;gap:10px;">
        <input type="checkbox" name="is_available" id="foodAvailable" value="1" style="width:auto;">
        <label for="foodAvailable" style="margin:0;">Available for ordering</label>
      </div>
      <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;"><i class="fas fa-save"></i> Save</button>
    </form>
  </div>
</div>

<script>
function openFoodModal(data) {
  const modal = document.getElementById('foodModal');
  document.getElementById('foodModalTitle').textContent = data ? 'Edit Food' : 'Add Food';
  document.getElementById('foodAction').value = data ? 'edit' : 'add';
  document.getElementById('foodId').value = data ? data.id : '';
  document.getElementById('foodName').value = data ? data.name : '';
  document.getElementById('foodRestaurant').value = data ? data.restaurant_id : '';
  document.getElementById('foodCategory').value = data ? data.category_id : '';
  document.getElementById('foodDescription').value = data ? (data.description || '') : '';
  document.getElementById('foodPrice').value = data ? data.price : '';
  document.getElementById('foodRating').value = data ? data.rating : '';
  document.getElementById('foodImage').value = data ? (data.image_url || '') : '';
  document.getElementById('foodAvailable').checked = data ? Number(data.is_available) === 1 : true;
  modal.classList.add('active');
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
