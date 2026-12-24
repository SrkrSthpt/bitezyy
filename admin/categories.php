<?php
$pageTitle = 'Manage Categories';
require_once __DIR__ . '/../includes/db.php';
requireAdmin('/admin/categories.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
  if (!csrfValid($_POST['csrf_token'] ?? '')) redirect('/admin/categories.php');

  $name = sanitize($_POST['name'] ?? '');
  $icon = sanitize($_POST['icon'] ?? 'fa-utensils');
  $id = (int)($_POST['id'] ?? 0);

  if ($name === '') {
    redirect('/admin/categories.php?error=required');
  }

  if (exceedsLength($name, 100) || exceedsLength($icon, 50)) {
    redirect('/admin/categories.php?error=length');
  }

  $dupe = dbQuery("SELECT id FROM categories WHERE name = ? AND id != ?", [$name, $id]);
  if ($dupe && $dupe->num_rows > 0) {
    redirect('/admin/categories.php?error=duplicate');
  }

  if ($_POST['action'] === 'add') {
    dbInsert("INSERT INTO categories (name, icon) VALUES (?, ?)", [$name, $icon ?: 'fa-utensils']);
  } else {
    dbQuery("UPDATE categories SET name = ?, icon = ? WHERE id = ?", [$name, $icon ?: 'fa-utensils', $id]);
  }
  redirect('/admin/categories.php?saved=1');
}

$result = dbQuery("SELECT c.*, COUNT(f.id) AS food_count FROM categories c LEFT JOIN foods f ON f.category_id = c.id GROUP BY c.id ORDER BY c.name");
$categories = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<div class="admin-container">
  <?php include __DIR__ . '/sidebar.php'; ?>

  <div class="admin-content">
    <div class="admin-header">
      <h2>Manage Categories</h2>
      <button class="btn btn-primary" onclick="openCategoryModal()"><i class="fas fa-plus"></i> Add Category</button>
    </div>

    <?php if (($_GET['error'] ?? '') === 'duplicate'): ?>
      <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> A category with this name already exists.</div>
    <?php elseif (($_GET['error'] ?? '') === 'length'): ?>
      <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> Category name must be 100 characters or fewer and icon 50 characters or fewer.</div>
    <?php elseif (($_GET['error'] ?? '') === 'required'): ?>
      <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> Category name is required.</div>
    <?php elseif (isset($_GET['saved'])): ?>
      <div class="alert alert-success"><i class="fas fa-check-circle"></i> Category saved successfully.</div>
    <?php endif; ?>

    <div class="table-container">
      <div class="table-wrapper">
        <table>
          <thead>
            <tr>
              <th>ID</th>
              <th>Icon</th>
              <th>Name</th>
              <th>Foods</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($categories as $cat): ?>
            <tr>
              <td>#<?php echo $cat['id']; ?></td>
              <td><i class="fas <?php echo htmlspecialchars($cat['icon']); ?>" style="color:var(--primary);font-size:1.2rem;"></i></td>
              <td><strong><?php echo htmlspecialchars($cat['name']); ?></strong></td>
              <td><span class="badge badge-primary"><?php echo (int)$cat['food_count']; ?> foods</span></td>
              <td>
                <div class="action-btns">
                  <button class="btn-edit" onclick="openCategoryModal(<?php echo htmlspecialchars(json_encode($cat)); ?>)"><i class="fas fa-edit"></i> Edit</button>
                  <button class="btn-delete" onclick="deleteItem('category', <?php echo $cat['id']; ?>)"><i class="fas fa-trash"></i> Delete</button>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($categories)): ?>
            <tr><td colspan="5" style="text-align:center;color:var(--gray);">No categories yet</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<div class="modal-overlay" id="categoryModal">
  <div class="modal">
    <h3 id="categoryModalTitle">Add Category</h3>
    <form method="POST">
      <?php echo csrfField(); ?>
      <input type="hidden" name="action" id="categoryAction" value="add">
      <input type="hidden" name="id" id="categoryId" value="">
      <div class="form-group">
        <label>Category Name</label>
        <input type="text" name="name" id="categoryName" required maxlength="100" placeholder="e.g. Momo">
      </div>
      <div class="form-group">
        <label>Font Awesome Icon</label>
        <input type="text" name="icon" id="categoryIcon" maxlength="50" placeholder="e.g. fa-utensils" value="fa-utensils">
        <small style="color:var(--gray);">Icon class from Font Awesome 6, e.g. fa-cookie-bite, fa-bowl-rice</small>
      </div>
      <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;"><i class="fas fa-save"></i> Save</button>
    </form>
  </div>
</div>

<script>
function openCategoryModal(data) {
  const modal = document.getElementById('categoryModal');
  document.getElementById('categoryModalTitle').textContent = data ? 'Edit Category' : 'Add Category';
  document.getElementById('categoryAction').value = data ? 'edit' : 'add';
  document.getElementById('categoryId').value = data ? data.id : '';
  document.getElementById('categoryName').value = data ? data.name : '';
  document.getElementById('categoryIcon').value = data ? (data.icon || 'fa-utensils') : 'fa-utensils';
  modal.classList.add('active');
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
