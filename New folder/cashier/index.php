<?php
session_start();
require_once __DIR__ . '/../includes/db.php';

$pageTitle = 'Cashier Dashboard';
$message = '';
$cart = $_SESSION['cashier_cart'] ?? [];
$products = [];

function add_item_to_cart(array &$cart, array $product): void {
    foreach ($cart as $index => $item) {
        if ((int) $item['id'] === (int) $product['id']) {
            $cart[$index]['quantity'] = (int) $item['quantity'] + 1;
            return;
        }
    }

    $cart[] = [
        'id' => (int) $product['id'],
        'name' => $product['name'],
        'price' => (float) $product['price'],
        'stock' => (int) $product['stock'],
        'quantity' => 1,
    ];
}

try {
    $products = get_products();
} catch (Exception $e) {
    $message = $e->getMessage();
}

if (!isset($_SESSION['user'])) {
    header('Location: ../signup/login.php');
    exit;
}

$currentUser = $_SESSION['user'];
if (($currentUser['status'] ?? '') === 'admin') {
    header('Location: ../index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'scan';

    if ($action === 'scan') {
        $barcode = trim((string) ($_POST['barcode'] ?? ''));
        if ($barcode === '') {
            $message = 'Enter a barcode or product ID.';
        } else {
            $product = get_product_by_barcode($barcode);
            if ($product) {
                add_item_to_cart($cart, [
                    'id' => (int) $product['id'],
                    'name' => $product['name'],
                    'price' => (float) $product['price'],
                    'stock' => (int) $product['stock'],
                ]);
                $_SESSION['cashier_cart'] = $cart;
                $message = 'Product added to sale.';
            } else {
                $message = 'Product not found.';
            }
        }
    }

    if ($action === 'complete_sale') {
        $saleItems = $_POST['sale_items'] ?? [];
        if (empty($saleItems)) {
            $message = 'No products were selected for the sale.';
        } else {
            $total = 0;
            $saleProducts = [];

            foreach ($saleItems as $item) {
                $productId = (int) ($item['id'] ?? 0);
                $quantity = max(1, (int) ($item['quantity'] ?? 1));
                $product = get_product_by_id($productId);

                if (!$product) {
                    continue;
                }

                $availableStock = (int) $product['stock'];
                if ($availableStock < $quantity) {
                    $message = 'Insufficient stock for ' . htmlspecialchars($product['name']) . '.';
                    break;
                }

                $unitPrice = (float) $product['price'];
                $lineTotal = $unitPrice * $quantity;
                $total += $lineTotal;
                $saleProducts[] = [
                    'id' => $productId,
                    'new_stock' => $availableStock - $quantity,
                ];
            }

            if ($message === '') {
                $saleId = create_sale($total);

                foreach ($saleProducts as $saleProduct) {
                    update_product_stock($saleProduct['id'], $saleProduct['new_stock']);
                    add_sale_item($saleId, $saleProduct['id'], 1, (float) get_product_by_id($saleProduct['id'])['price'], (float) get_product_by_id($saleProduct['id'])['price']);
                }

                $products = get_products();
                unset($_SESSION['cashier_cart']);
                $cart = [];
                $message = 'Sale completed successfully.';
                header('Location: receipt.php?sale_id=' . $saleId);
                exit;
            }
        }
    }
}

$inventorySummary = [];
foreach ($products as $product) {
    $inventorySummary[] = [
        'name' => $product['name'],
        'stock' => (int) $product['stock'],
    ];
}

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
   

      <main class="main-content">
        <header class="topbar">
          <h1>Cashier Dashboard</h1>
          <a class="button-link" href="../index.php">Back to dashboard</a>
        </header>

        <?php if ($message !== ''): ?>
          <div class="alert"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <section class="cashier-shell">
          <div class="cashier-panel">
            <h2>Scan Product</h2>
            <form method="post" class="cashier-form">
              <input type="hidden" name="action" value="scan" />
              <div class="barcode-row">
                <input type="text" name="barcode" placeholder="Enter barcode or product ID" required />
                <button type="submit">Scan Product</button>
              </div>
            </form>

            <div class="cashier-summary">
              <div class="summary-card">
                <h4>Current Sale</h4>
                <p>Use the barcode field above to add items to the cart.</p>
              </div>
              <?php if (!empty($cart)): ?>
                <div class="product-found">
                  <h3>Added to Sale</h3>
                  <p><strong><?php echo htmlspecialchars($cart[count($cart) - 1]['name']); ?></strong></p>
                  <p>Price: <?php echo format_currency($cart[count($cart) - 1]['price']); ?></p>
                  <p>Qty: <?php echo (int) $cart[count($cart) - 1]['quantity']; ?></p>
                  <p>Current stock: <?php echo (int) $cart[count($cart) - 1]['stock']; ?></p>
                </div>
              <?php endif; ?>
            </div>

            <form method="post" class="cashier-form">
              <input type="hidden" name="action" value="complete_sale" />
              <?php if (!empty($cart)): ?>
                <ul class="cart-list">
                  <?php foreach ($cart as $index => $item): ?>
                    <li>
                      <span>
                        <strong><?php echo htmlspecialchars($item['name']); ?></strong><br />
                        <?php echo format_currency($item['price']); ?>
                      </span>
                      <span class="cart-pill">Qty <?php echo (int) $item['quantity']; ?></span>
                      <input type="hidden" name="sale_items[<?php echo $index; ?>][id]" value="<?php echo (int) $item['id']; ?>" />
                      <input type="hidden" name="sale_items[<?php echo $index; ?>][quantity]" value="<?php echo (int) $item['quantity']; ?>" />
                    </li>
                  <?php endforeach; ?>
                </ul>
                <div class="sale-actions">
                  <button type="submit">Complete Sale</button>
                  <span class="total-highlight">Total: <?php echo format_currency(array_reduce($cart, function ($carry, $item) { return $carry + ((float) $item['price'] * (int) $item['quantity']); }, 0)); ?></span>
                </div>
              <?php else: ?>
                <p>No products selected yet.</p>
              <?php endif; ?>
            </form>
          </div>

          <div class="cashier-panel">
            <h2>Inventory Overview</h2>
            <div class="inventory-list">
              <?php foreach ($inventorySummary as $product): ?>
                <div class="inventory-item">
                  <span><?php echo htmlspecialchars($product['name']); ?></span>
                  <span class="stock-pill <?php echo $product['stock'] < 5 ? 'low' : ''; ?>">Stock: <?php echo (int) $product['stock']; ?></span>
                </div>
              <?php endforeach; ?>
            </div>

            <div class="receipt-card">
              <h3>Receipt Flow</h3>
              <p>Completed sales are saved and you will be redirected to a dedicated receipt page.</p>
            </div>
          </div>
        </section>
      </main>
    </div>
  </body>
</html>
