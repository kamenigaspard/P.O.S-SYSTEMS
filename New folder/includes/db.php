<?php
//require_once __DIR__ . '/../db_config.php';

function connect_db() {
    //global $host, $user, $pass, $dbname;
    $host = 'localhost';
    $user = 'root';
    $pass = '';
    $dbname = 'p.o.sdb';
    $conn = new mysqli($host, $user, $pass, $dbname);

    if ($conn->connect_error) {
        throw new Exception($conn->connect_error);
    }
    return $conn;
}

function ensure_users_table() {
    $conn = connect_db();
    $conn->query('CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(100) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        status VARCHAR(20) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )');
    $conn->close();
}

function register_user($username, $status, $password) {
    ensure_users_table();
    $conn = connect_db();

    $checkStmt = $conn->prepare('SELECT id FROM users WHERE username = ? LIMIT 1');
    $checkStmt->bind_param('s', $username);
    $checkStmt->execute();
    $existing = $checkStmt->get_result()->fetch_assoc();
    $checkStmt->close();

    if ($existing) {
        $conn->close();
        return null;
    }

    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    $insertStmt = $conn->prepare('INSERT INTO users (username, password, status) VALUES (?, ?, ?)');
    $insertStmt->bind_param('sss', $username, $hashedPassword, $status);
    $success = $insertStmt->execute();
    $insertStmt->close();
    $conn->close();

    if (!$success) {
        return null;
    }

    return [
        'id' => $conn->insert_id ?? null,
        'username' => $username,
        'status' => $status,
    ];
}

function authenticate_user($username, $password) {
    ensure_users_table();
    $conn = connect_db();
    $stmt = $conn->prepare('SELECT * FROM users WHERE username = ? LIMIT 1');
    $stmt->bind_param('s', $username);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();
    $conn->close();

    if (!$user) {
        return null;
    }

    if (password_verify($password, $user['password'])) {
        return [
            'id' => (int) $user['id'],
            'username' => $user['username'],
            'status' => $user['status'],
        ];
    }

    return null;
}

function get_products() {
    $conn = connect_db();
    $result = $conn->query('SELECT * FROM products ORDER BY id DESC');
    $products = [];

    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $products[] = $row;
        }
    }

    $conn->close();
    return $products;
}


function get_product_by_barcode($barcode) {
    $conn = connect_db();
    $barcode = trim((int) $barcode);
    $stmt = $conn->prepare('SELECT * FROM products WHERE barcode = ? LIMIT 1');
    $stmt->bind_param('i', $barcode);
    $stmt->execute();
    $result = $stmt->get_result();
    $product = $result->fetch_assoc();
    $stmt->close();
    $conn->close();
    return $product;
}

function update_product_stock($id, $stock) {
    $conn = connect_db();
    $stmt = $conn->prepare('UPDATE products SET stock = ? WHERE id = ?');
    $stmt->bind_param('ii', $stock, $id);
    $success = $stmt->execute();
    $stmt->close();
    $conn->close();
    return $success;
}



function create_sale($total) {
    $conn = connect_db();
    $saleDate = date('Y-m-d H:i:s');
    $stmt = $conn->prepare('INSERT INTO sales (sale_date, total) VALUES (?, ?)');
    $stmt->bind_param('sd', $saleDate, $total);
    $stmt->execute();
    $saleId = $stmt->insert_id;
    $stmt->close();
    $conn->close();
    return $saleId;
}

function add_sale_item($saleId, $productId, $quantity, $unitPrice, $lineTotal) {
    $conn = connect_db();
    $stmt = $conn->prepare('INSERT INTO sale_items (sale_id, product_id, quantity, unit_price, line_total) VALUES (?, ?, ?, ?, ?)');
    $stmt->bind_param('iiidd', $saleId, $productId, $quantity, $unitPrice, $lineTotal);
    $success = $stmt->execute();
    $stmt->close();
    $conn->close();
    return $success;
}

function get_sale_with_items($saleId) {
    $conn = connect_db();
    $stmt = $conn->prepare('SELECT * FROM sales WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $saleId);
    $stmt->execute();
    $saleResult = $stmt->get_result();
    $sale = $saleResult->fetch_assoc();
    $stmt->close();

    if (!$sale) {
        $conn->close();
        return null;
    }

    $itemsStmt = $conn->prepare('SELECT si.*, p.name FROM sale_items si LEFT JOIN products p ON p.id = si.product_id WHERE si.sale_id = ? ORDER BY si.id ASC');
    $itemsStmt->bind_param('i', $saleId);
    $itemsStmt->execute();
    $itemsResult = $itemsStmt->get_result();
    $items = [];

    while ($row = $itemsResult->fetch_assoc()) {
        $items[] = $row;
    }

    $itemsStmt->close();
    $conn->close();

    return [
        'sale' => $sale,
        'items' => $items,
    ];
}

function add_product($name, $category, $price, $stock, $barcode, $description) {
    $conn = connect_db();
    $stmt = $conn->prepare('INSERT INTO products (name, category, price, stock, barcode, description) VALUES (?, ?, ?, ?, ?, ?)');
    $stmt->bind_param('ssdiis', $name, $category, $price, $stock, $barcode, $description);
    $success = $stmt->execute();
    $stmt->close();
    $conn->close();
    return $success;
}

function update_product($id, $name, $category, $price, $stock, $barcode, $description) {
    $conn = connect_db();
    $stmt = $conn->prepare('UPDATE products SET name=?, category=?, price=?, stock=?, barcode=?, description=? WHERE id=?');
    $stmt->bind_param('ssdiisi', $name, $category, $price, $stock, $barcode, $description, $id);
    $success = $stmt->execute();
    $stmt->close();
    $conn->close();
    return $success;
}

function delete_product($id) {
    $conn = connect_db();
    $stmt = $conn->prepare('DELETE FROM products WHERE id=?');
    $stmt->bind_param('i', $id);
    $success = $stmt->execute();
    $stmt->close();
    $conn->close();
    return $success;
}

function get_product_by_id($id) {
    $conn = connect_db();
    $stmt = $conn->prepare('SELECT * FROM products WHERE id=?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $product = $result->fetch_assoc();
    $stmt->close();
    $conn->close();
    return $product;
}
