<?php
require_once __DIR__ . '/../config/db.php';

/**
 * Get all active products, optionally filtered by category.
 */
function getAllProducts(PDO $pdo, $category = null) {
    if ($category) {
        $stmt = $pdo->prepare("SELECT * FROM products WHERE is_active = 1 AND category = ? ORDER BY name");
        $stmt->execute([$category]);
    } else {
        $stmt = $pdo->query("SELECT * FROM products WHERE is_active = 1 ORDER BY category, name");
    }
    return $stmt->fetchAll();
}

/**
 * Get a single product by id.
 */
function getProductById(PDO $pdo, $id) {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

/**
 * Distinct list of categories currently in stock — used to build the filter menu.
 */
function getCategories(PDO $pdo) {
    $stmt = $pdo->query("SELECT DISTINCT category FROM products WHERE is_active = 1 ORDER BY category");
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

/**
 * Create a customer + order + order_items in one transaction,
 * and reduce stock for whatever was bought.
 *
 * $cartItems is an array like: [ ['id' => 3, 'qty' => 2], ['id' => 5, 'qty' => 1] ]
 */
function createOrder(PDO $pdo, array $customer, array $cartItems) {
    $pdo->beginTransaction();
    try {
        // 1. Save the customer
        $stmt = $pdo->prepare(
            "INSERT INTO customers (full_name, email, phone, address) VALUES (?, ?, ?, ?)"
        );
        $stmt->execute([$customer['name'], $customer['email'], $customer['phone'], $customer['address']]);
        $customerId = $pdo->lastInsertId();

        // 2. Validate stock and work out the total
        $total = 0;
        foreach ($cartItems as $item) {
            $product = getProductById($pdo, $item['id']);
            if (!$product) {
                throw new Exception("Product #{$item['id']} no longer exists.");
            }
            if ($product['quantity_available'] < $item['qty']) {
                throw new Exception("Not enough stock for {$product['name']}.");
            }
            $total += $product['price'] * $item['qty'];
        }

        // 3. Create the order
        $stmt = $pdo->prepare("INSERT INTO orders (customer_id, total_amount) VALUES (?, ?)");
        $stmt->execute([$customerId, $total]);
        $orderId = $pdo->lastInsertId();

        // 4. Add order items and deduct stock
        $itemStmt  = $pdo->prepare(
            "INSERT INTO order_items (order_id, product_id, quantity, price_at_order) VALUES (?, ?, ?, ?)"
        );
        $stockStmt = $pdo->prepare(
            "UPDATE products SET quantity_available = quantity_available - ? WHERE id = ?"
        );

        foreach ($cartItems as $item) {
            $product = getProductById($pdo, $item['id']);
            $itemStmt->execute([$orderId, $item['id'], $item['qty'], $product['price']]);
            $stockStmt->execute([$item['qty'], $item['id']]);
        }

        $pdo->commit();
        return $orderId;

    } catch (Exception $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/* =========================================================
 * Admin-only functions below.
 * These deliberately include inactive/out-of-stock products
 * and full order history, which the public storefront never needs.
 * ========================================================= */

/**
 * All products for the admin list, active or not.
 */
function getAllProductsAdmin(PDO $pdo) {
    $stmt = $pdo->query("SELECT * FROM products ORDER BY is_active DESC, category, name");
    return $stmt->fetchAll();
}

/**
 * Insert a new product.
 */
function createProduct(PDO $pdo, array $data) {
    $stmt = $pdo->prepare(
        "INSERT INTO products (name, category, description, price, unit, quantity_available, image_url, is_active)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
    );
    $stmt->execute([
        $data['name'], $data['category'], $data['description'],
        $data['price'], $data['unit'], $data['quantity_available'],
        $data['image_url'] ?: null, $data['is_active'],
    ]);
    return $pdo->lastInsertId();
}

/**
 * Update an existing product.
 */
function updateProduct(PDO $pdo, $id, array $data) {
    $stmt = $pdo->prepare(
        "UPDATE products
         SET name = ?, category = ?, description = ?, price = ?, unit = ?,
             quantity_available = ?, image_url = ?, is_active = ?
         WHERE id = ?"
    );
    $stmt->execute([
        $data['name'], $data['category'], $data['description'],
        $data['price'], $data['unit'], $data['quantity_available'],
        $data['image_url'] ?: null, $data['is_active'], $id,
    ]);
}

/**
 * Soft-delete: hide from the storefront without losing order history
 * that references this product.
 */
function deactivateProduct(PDO $pdo, $id) {
    $stmt = $pdo->prepare("UPDATE products SET is_active = 0 WHERE id = ?");
    $stmt->execute([$id]);
}

/**
 * All orders with their customer info, newest first, for the admin order list.
 */
function getAllOrders(PDO $pdo, $status = null) {
    if ($status) {
        $stmt = $pdo->prepare(
            "SELECT o.*, c.full_name, c.email, c.phone, c.address
             FROM orders o JOIN customers c ON c.id = o.customer_id
             WHERE o.status = ?
             ORDER BY o.created_at DESC"
        );
        $stmt->execute([$status]);
    } else {
        $stmt = $pdo->query(
            "SELECT o.*, c.full_name, c.email, c.phone, c.address
             FROM orders o JOIN customers c ON c.id = o.customer_id
             ORDER BY o.created_at DESC"
        );
    }
    return $stmt->fetchAll();
}

/**
 * A single order plus its customer info.
 */
function getOrderById(PDO $pdo, $id) {
    $stmt = $pdo->prepare(
        "SELECT o.*, c.full_name, c.email, c.phone, c.address
         FROM orders o JOIN customers c ON c.id = o.customer_id
         WHERE o.id = ?"
    );
    $stmt->execute([$id]);
    return $stmt->fetch();
}

/**
 * Line items for an order, joined with product names.
 */
function getOrderItems(PDO $pdo, $orderId) {
    $stmt = $pdo->prepare(
        "SELECT oi.*, p.name AS product_name, p.unit
         FROM order_items oi JOIN products p ON p.id = oi.product_id
         WHERE oi.order_id = ?"
    );
    $stmt->execute([$orderId]);
    return $stmt->fetchAll();
}

/**
 * Move an order to a new status (pending -> confirmed -> delivered, or cancelled).
 */
function updateOrderStatus(PDO $pdo, $orderId, $status) {
    $allowed = ['pending', 'confirmed', 'delivered', 'cancelled'];
    if (!in_array($status, $allowed, true)) {
        throw new Exception('Invalid status.');
    }
    $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
    $stmt->execute([$status, $orderId]);
}

/**
 * Quick dashboard counts.
 */
function getDashboardStats(PDO $pdo) {
    return [
        'total_products' => (int)$pdo->query("SELECT COUNT(*) FROM products WHERE is_active = 1")->fetchColumn(),
        'low_stock'      => (int)$pdo->query("SELECT COUNT(*) FROM products WHERE is_active = 1 AND quantity_available <= 5")->fetchColumn(),
        'pending_orders' => (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'")->fetchColumn(),
        'orders_today'   => (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE DATE(created_at) = CURDATE()")->fetchColumn(),
    ];
}
