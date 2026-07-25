<?php
session_start();
require_once __DIR__ . '/../includes/db.php';

if (!isset($_SESSION['user'])) {
    header('Location: ../signup/login.php');
    exit;
}

$saleId = isset($_GET['sale_id']) ? (int) $_GET['sale_id'] : 0;
$receiptData = $saleId > 0 ? get_sale_with_items($saleId) : null;
$pageTitle = 'Receipt';

function format_currency($value) {
    return '$' . number_format((float) $value, 2);
}
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?php echo htmlspecialchars($pageTitle); ?></title>
    <link rel="stylesheet" href="../styles.css" />
  </head>
  <body>
    <div class="layout">
      <aside class="sidebar">
        <h2>POS Admin</h2>
        <nav>
          <a href="../index.php">Dashboard</a>
          <a href="../products.php">Products</a>
          <a href="index.php">Cashier</a>
          <a href="../config.php">Config</a>
        </nav>
      </aside>

      <main class="main-content">
        <header class="topbar">
          <h1>Receipt</h1>
          <a class="button-link" href="index.php">New Sale</a>
        </header>

        <?php if ($receiptData && $receiptData['sale']): ?>
          <section class="cashier-panel">
            <h2>Sale Completed</h2>
            <p><strong>Sale ID:</strong> <?php echo (int) $receiptData['sale']['id']; ?></p>
            <p><strong>Date:</strong> <?php echo htmlspecialchars($receiptData['sale']['sale_date']); ?></p>
            <ul class="cart-list">
              <?php foreach ($receiptData['items'] as $item): ?>
                <li>
                  <span><?php echo htmlspecialchars($item['name'] ?? 'Product'); ?></span>
                  <span>Qty <?php echo (int) $item['quantity']; ?> · <?php echo format_currency($item['line_total']); ?></span>
                </li>
              <?php endforeach; ?>
            </ul>
            <p class="total-highlight">Total: <?php echo format_currency($receiptData['sale']['total']); ?></p>
            <button type="button" onclick="window.print();">Print Receipt</button>
          </section>
        <?php else: ?>
          <section class="cashier-panel">
            <h2>No receipt found</h2>
            <p>The sale could not be found.</p>
          </section>
        <?php endif; ?>
      </main>
    </div>
  </body>
</html>
