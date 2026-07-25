<?php
session_start();
require_once __DIR__ . '/includes/db.php';

if (!isset($_SESSION['user'])) {
    header('Location: signup/login.php');
    exit;
}

$currentUser = $_SESSION['user'];
$showCashierLink = ($currentUser['status'] ?? '') !== 'admin';
$pageTitle = 'Products';
$message = '';
$mode = 'create';
$editingProduct = null;

try {
    $products = get_products();
} catch (Exception $e) {
    $message = $e->getMessage();
    $products = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'create';

    if ($action === 'delete' && isset($_POST['id'])) {
        $id = (int) $_POST['id'];
        if (delete_product($id)) {
         echo '<script>alert("Product deleted successfully.");</script>';
            $products = get_products();
        } else {
            $message = 'Failed to delete product.';
         
        }
    } else {
        $name = trim($_POST['name'] ?? '');
        $category = trim($_POST['category'] ?? '');
        $price = (float) ($_POST['price'] ?? 0);
        $stock = (int) ($_POST['stock'] ?? 0);
        $barcode = (int) ($_POST['barcode'] ?? 0);
        $description = trim($_POST['description'] ?? '');

        if ($name === '' || $category === '') {
            echo '<script>alert("Please fill in all required fields.");</script>';
        } else {
            if ($action === 'edit' && isset($_POST['id'])) {
                $id = (int) $_POST['id'];
                if (update_product($id, $name, $category, $price, $stock,$barcode, $description)) {
                   echo '<script>alert("Product updated successfully.");</script>';
                } else {
                    $message = 'Failed to update product.';
                }
            } else {
                if (add_product($name, $category, $price, $stock,$barcode, $description)) {

                 echo '<script>alert("Product added successfully.");</script>';
                } else {
                    $message = 'Failed to add product.';
                }
            }

            $products = get_products();
        }
    }
}

if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $mode = 'edit';
    $editingProduct = get_product_by_id((int) $_GET['edit']);
}
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?php echo htmlspecialchars($pageTitle); ?></title>
    <link rel="stylesheet" href="styles.css" />
  </head>
  <body>
    <div class="layout">
      <aside class="sidebar">
        <h2>POS Admin</h2>
        <nav>
           <?php if (!$showCashierLink): ?>
          <a href="index.php">Dashboard</a>
          <a class="active" href="products.php">Products</a>
          <?php endif; ?>
          <?php if ($showCashierLink): header("Location: cashier/index.php");
            ?>
            <a href="cashier/">Cashier</a>
          <?php endif; ?>
        </nav>
      </aside>

      <main class="main-content">
        <header class="topbar">
          <h1>Products</h1>
          <a class="button-link" href="index.php">Back to dashboard</a>
        </header>

        <?php if ($message !== ''): ?>
          <div class="alert"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <section class="panel">
          <div class="panel-header">
            <h2><?php echo $mode === 'edit' ? 'Edit Product' : 'Add Product'; ?></h2>
          </div>

          <form method="post" class="product-form">
            <input type="hidden" name="action" value="<?php echo $mode === 'edit' ? 'edit' : 'create'; ?>" />
            <?php if ($mode === 'edit' && $editingProduct): ?>
              <input type="hidden" name="id" value="<?php echo (int) $editingProduct['id']; ?>" />
            <?php endif; ?>

            <input type="text" name="name" placeholder="Product name" required value="<?php echo htmlspecialchars($editingProduct['name'] ?? ''); ?>" />
            <input type="number" name="barcode" placeholder="Barcode" required value="<?php echo htmlspecialchars((string) ($editingProduct['barcode'] ?? '')); ?>" />
            <select name="category" id="category" required>
              <option value="">Select Category</option>
              <option value="Electronics" <?php echo ($editingProduct['category'] ?? '') === 'Electronics' ? 'selected' : ''; ?>>Electronics</option>
              <option value="Clothing" <?php echo ($editingProduct['category'] ?? '') === 'Clothing' ? 'selected' : ''; ?>>Clothing</option>
              <option value="Groceries" <?php echo ($editingProduct['category'] ?? '') === 'Groceries' ? 'selected' : ''; ?>>Groceries</option>
            </select>
            <input type="number" name="stock" placeholder="Stock" required value="<?php echo htmlspecialchars((string) ($editingProduct['stock'] ?? '')); ?>" />
            <textarea name="description" placeholder="Description"><?php echo htmlspecialchars($editingProduct['description'] ?? ''); ?></textarea>
            <input type="number" step="0.01" name="price" placeholder="Price" required value="<?php echo htmlspecialchars((string) ($editingProduct['price'] ?? '')); ?>" /><b>XAF</b>
            <button type="submit"><?php echo $mode === 'edit' ? 'Update Product' : 'Add Product'; ?></button>
          </form>
        </section>

        <section class="panel table-panel">
          <div class="panel-header">
            <h2>All Products</h2>
          </div>
          <table>
            <thead>
              <tr>
                <th>Name</th>
                <th>Category</th>
                <th>Price</th>
                <th>Stock</th>
                <th>Barcode</th>
                <th>Description</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($products)): ?>
                <tr>
                  <td colspan="7">No products yet. Add one to get started.</td>
                </tr>
              <?php else: ?>
                <?php foreach ($products as $product): ?>
                  <tr>
                    <td><?php echo htmlspecialchars($product['name']); ?></td>
                    <td><?php echo htmlspecialchars($product['category']); ?></td>
                    <td><?php echo number_format((float) $product['price'],2); ?><b>XAF</b></td>
                    <td><?php echo (int) $product['stock']; ?></td>
                    <td><?php echo (int) $product['barcode']; ?></td>
                    <td><?php echo htmlspecialchars($product['description']); ?></td>
                    <td class="actions">
                      <a class="link-btn" href="products.php?edit=<?php echo (int) $product['id']; ?>">Edit</a>
                      <form method="post" class="inline-form" onsubmit="return confirm('Delete this product?');">
                        <input type="hidden" name="action" value="delete" />
                        <input type="hidden" name="id" value="<?php echo (int) $product['id']; ?>" />
                        <button type="submit">Delete</button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </section>
      </main>
    </div>
  </body>
</html>
