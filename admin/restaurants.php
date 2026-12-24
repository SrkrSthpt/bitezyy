<?php
$pageTitle = 'Manage Restaurants';
require_once __DIR__ . '/../includes/db.php';
requireAdmin('/admin/restaurants.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
  if (!csrfValid($_POST['csrf_token'] ?? '')) redirect('/admin/restaurants.php');

  $name = sanitize($_POST['name'] ?? '');
  $location = sanitize($_POST['location'] ?? '');
  $phone = sanitize($_POST['phone'] ?? '');
  $imageUrl = sanitize($_POST['image_url'] ?? '');
  $id = (int)($_POST['id'] ?? 0);

  if ($name === '') {
    redirect('/admin/restaurants.php?error=required');
  }

  if (exceedsLength($name, 150) || exceedsLength($location, 255) || exceedsLength($phone, 20) || exceedsLength($imageUrl, 255)) {
    redirect('/admin/restaurants.php?error=length');
  }

  $dupe = dbQuery("SELECT id FROM restaurants WHERE name = ? AND location = ? AND id != ?", [$name, $location, $id]);
  if ($dupe && $dupe->num_rows > 0) {
    redirect('/admin/restaurants.php?error=duplicate');
  }

  if ($_POST['action'] === 'add') {
    dbInsert("INSERT INTO restaurants (name, location, phone, image_url) VALUES (?, ?, ?, ?)",
      [$name, $location, $phone, $imageUrl]);
  } else {
    dbQuery("UPDATE restaurants SET name = ?, location = ?, phone = ?, image_url = ? WHERE id = ?",
      [$name, $location, $phone, $imageUrl, $id]);
  }
  redirect('/admin/restaurants.php?saved=1');
}

$result = dbQuery("SELECT r.*, COUNT(f.id) AS food_count FROM restaurants r LEFT JOIN foods f ON f.restaurant_id = r.id GROUP BY r.id ORDER BY r.name");
$restaurants = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<div class="admin-container">
  <?php include __DIR__ . '/sidebar.php'; ?>

  <div class="admin-content">
    <div class="admin-header">
      <h2>Manage Restaurants</h2>
      <button class="btn btn-primary" onclick="openRestaurantModal()"><i class="fas fa-plus"></i> Add Restaurant</button>
    </div>

    <?php if (($_GET['error'] ?? '') === 'duplicate'): ?>
      <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> A restaurant with this name and location already exists.</div>
    <?php elseif (($_GET['error'] ?? '') === 'length'): ?>
      <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> Name (150), location (255), phone (20) and image URL (255) have maximum lengths.</div>
    <?php elseif (($_GET['error'] ?? '') === 'required'): ?>
      <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> Restaurant name is required.</div>
    <?php elseif (isset($_GET['saved'])): ?>
      <div class="alert alert-success"><i class="fas fa-check-circle"></i> Restaurant saved successfully.</div>
    <?php endif; ?>

    <div class="table-container">
      <div class="table-wrapper">
        <table>
          <thead>
            <tr>
              <th>ID</th>
              <th>Name</th>
              <th>Location</th>
              <th>Phone</th>
              <th>Foods</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($restaurants as $r): ?>
            <tr>
              <td>#<?php echo $r['id']; ?></td>
              <td><strong><?php echo htmlspecialchars($r['name']); ?></strong></td>
              <td><?php echo htmlspecialchars($r['location']); ?></td>
              <td><?php echo htmlspecialchars($r['phone']); ?></td>
              <td><span class="badge badge-primary"><?php echo (int)$r['food_count']; ?> foods</span></td>
              <td>
                <div class="action-btns">
                  <button class="btn-edit" onclick="openRestaurantModal(<?php echo htmlspecialchars(json_encode($r)); ?>)"><i class="fas fa-edit"></i> Edit</button>
                  <button class="btn-delete" onclick="deleteItem('restaurant', <?php echo $r['id']; ?>)"><i class="fas fa-trash"></i> Delete</button>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($restaurants)): ?>
            <tr><td colspan="6" style="text-align:center;color:var(--gray);">No restaurants yet</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<div class="modal-overlay" id="restaurantModal">
  <div class="modal">
    <h3 id="restaurantModalTitle">Add Restaurant</h3>
    <form method="POST">
      <?php echo csrfField(); ?>
      <input type="hidden" name="action" id="restaurantAction" value="add">
      <input type="hidden" name="id" id="restaurantId" value="">
      <div class="form-group">
        <label>Restaurant Name</label>
        <input type="text" name="name" id="restaurantName" required maxlength="150" placeholder="e.g. Momo Hut">
      </div>
      <div class="form-group">
        <label>Location</label>
        <input type="text" name="location" id="restaurantLocation" maxlength="255" placeholder="e.g. Thamel, Kathmandu">
      </div>
      <div class="form-group">
        <label>Phone</label>
        <input type="text" name="phone" id="restaurantPhone" maxlength="20" placeholder="98XXXXXXXX">
      </div>
      <div class="form-group">
        <label>Image URL (optional)</label>
        <input type="text" name="image_url" id="restaurantImage" maxlength="255" placeholder="https://...">
      </div>
      <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;"><i class="fas fa-save"></i> Save</button>
    </form>
  </div>
</div>

<script>
function openRestaurantModal(data) {
  const modal = document.getElementById('restaurantModal');
  document.getElementById('restaurantModalTitle').textContent = data ? 'Edit Restaurant' : 'Add Restaurant';
  document.getElementById('restaurantAction').value = data ? 'edit' : 'add';
  document.getElementById('restaurantId').value = data ? data.id : '';
  document.getElementById('restaurantName').value = data ? data.name : '';
  document.getElementById('restaurantLocation').value = data ? (data.location || '') : '';
  document.getElementById('restaurantPhone').value = data ? (data.phone || '') : '';
  document.getElementById('restaurantImage').value = data ? (data.image_url || '') : '';
  modal.classList.add('active');
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
