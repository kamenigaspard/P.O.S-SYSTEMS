<?php
session_start();
require_once __DIR__ . '/includes/db.php';

if (!isset($_SESSION['user'])) {
    header('Location: signup/login.php');
    exit;
}

$currentUser = $_SESSION['user'];
$showCashierLink = ($currentUser['status'] ?? '') !== 'admin';
$pageTitle = 'POS Admin Dashboard';

try {
    $products = get_products();
    $totalProducts = count($products);
    $lowStock = count(array_filter($products, function ($product) {
        return (int) $product['stock'] < 10;
    }));
    $totalValue = array_reduce($products, function ($carry, $product) {
        return $carry + ((float) $product['price'] * (int) $product['stock']);
    }, 0);
    $dbMessage = '';
} catch (Exception $e) {
    $dbMessage = $e->getMessage();
    $products = [];
    $totalProducts = 0;
    $lowStock = 0;
    $totalValue = 0;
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
          <h1>Dashboard</h1>
          <a class="button-link" href="products.php">Manage products</a>
        </header>

        <?php if ($dbMessage !== ''): ?>
          <div class="alert"><?php echo htmlspecialchars($dbMessage); ?></div>
        <?php endif; ?>

        <section class="stats-grid">
          <div class="card">
            <p>Total Products</p>
            <h3><?php echo $totalProducts; ?></h3>
          </div>
          <div class="card">
            <p>Low Stock</p>
            <h3><?php echo $lowStock; ?> Items</h3>
          </div>
          <div class="card">
            <p>Inventory Value</p>
            <h3><?php echo number_format($totalValue, 2)."XAF"; ?></h3>
          </div>
          <div class="card">
            <p>Ready for Sale</p>
            <h3><?php echo $totalProducts - $lowStock; ?> Products</h3>
          </div>
        </section>

        <section class="panel">
          <div class="panel-header">
            <h2>Recent Inventory</h2>
            <a href="products.php">View all</a>
          </div>
          <table>
            <thead>
              <tr>
                <th>Name</th>
                <th>Category</th>
                <th>Price</th>
                <th>Stock</th>
                 <th>Barcode</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($products)): ?>
                <tr>
                  <td colspan="4">No products available yet.</td>
                </tr>
              <?php else: ?>
                <?php foreach (array_slice($products, 0, 5) as $product): ?>
                  <tr>
                    <td><?php echo htmlspecialchars($product['name']); ?></td>
                    <td><?php echo htmlspecialchars($product['category']); ?></td>
                    <td><?php echo number_format((float) $product['price'],2); ?><b>XAF</b></td>
                    <td><?php echo (int) $product['stock']; ?></td>
                     <td><?php echo (int) $product['barcode']; ?></td>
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
