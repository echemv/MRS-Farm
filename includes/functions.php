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
 * Create an order for an already-logged-in customer, in one transaction.
 *
 * $cartItems is an array like: [ ['id' => 3, 'qty' => 2], ['id' => 5, 'qty' => 1] ]
 */
function createOrder(PDO $pdo, int $customerId, string $deliveryAddress, array $cartItems) {
    $pdo->beginTransaction();
    try {
        // 1. Look up current prices and work out the total.
        // NOTE: this no longer checks stock — that check used to happen here,
        // against a value read before the transaction had committed anything,
        // which is exactly what let two simultaneous checkouts both pass the
        // check for the same last unit of stock. The real check now happens
        // atomically in step 3, at the moment of the write.
        $total = 0;
        foreach ($cartItems as $item) {
            $product = getProductById($pdo, $item['id']);
            if (!$product) {
                throw new Exception("Product #{$item['id']} no longer exists.");
            }
            $total += $product['price'] * $item['qty'];
        }

        // 2. Create the order
        $stmt = $pdo->prepare(
            "INSERT INTO orders (customer_id, total_amount, delivery_address) VALUES (?, ?, ?)"
        );
        $stmt->execute([$customerId, $total, $deliveryAddress]);
        $orderId = $pdo->lastInsertId();

        // 3. Add order items and atomically check-and-deduct stock.
        // The WHERE clause re-checks quantity_available at the instant of the
        // write, not against a value read earlier — so a second, concurrent
        // checkout for the same product can no longer slip past a stock
        // check that's already gone stale by the time it runs.
        $itemStmt  = $pdo->prepare(
            "INSERT INTO order_items (order_id, product_id, quantity, price_at_order) VALUES (?, ?, ?, ?)"
        );
        $stockStmt = $pdo->prepare(
            "UPDATE products
             SET quantity_available = quantity_available - ?
             WHERE id = ? AND quantity_available >= ?"
        );

        foreach ($cartItems as $item) {
            $product = getProductById($pdo, $item['id']);
            $itemStmt->execute([$orderId, $item['id'], $item['qty'], $product['price']]);

            $stockStmt->execute([$item['qty'], $item['id'], $item['qty']]);
            if ($stockStmt->rowCount() === 0) {
                // Either the product vanished, or someone else just took the
                // remaining stock between step 1 and now. Either way, this
                // whole order rolls back below — nothing partial is saved.
                throw new Exception("Not enough stock for {$product['name']}.");
            }
        }

        $pdo->commit();
        return $orderId;

    } catch (Exception $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/* =========================================================
 * Customer account functions (registration, login, order history).
 * ========================================================= */

function findCustomerByEmail(PDO $pdo, string $email) {
    $stmt = $pdo->prepare("SELECT * FROM customers WHERE email = ?");
    $stmt->execute([$email]);
    return $stmt->fetch();
}

function findCustomerById(PDO $pdo, int $id) {
    $stmt = $pdo->prepare("SELECT * FROM customers WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

/**
 * Register a new customer. Returns the new id, or throws if the email is taken.
 */
function registerCustomer(PDO $pdo, array $data) {
    if (findCustomerByEmail($pdo, $data['email'])) {
        throw new Exception('An account with that email already exists.');
    }
    $stmt = $pdo->prepare(
        "INSERT INTO customers (full_name, email, password_hash, phone, address) VALUES (?, ?, ?, ?, ?)"
    );
    $stmt->execute([
        $data['full_name'],
        $data['email'],
        password_hash($data['password'], PASSWORD_DEFAULT),
        $data['phone'],
        $data['address'],
    ]);
    return $pdo->lastInsertId();
}

/**
 * Check email + password. Returns the customer row on success, or false.
 */
function authenticateCustomer(PDO $pdo, string $email, string $password) {
    $customer = findCustomerByEmail($pdo, $email);
    if ($customer && password_verify($password, $customer['password_hash'])) {
        return $customer;
    }
    return false;
}

/**
 * Order history for a logged-in customer, newest first.
 */
function getOrdersByCustomer(PDO $pdo, int $customerId) {
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE customer_id = ? ORDER BY created_at DESC");
    $stmt->execute([$customerId]);
    return $stmt->fetchAll();
}

/**
 * A single order, but only if it belongs to this customer — prevents
 * one customer from viewing another's order by guessing the order id in the URL.
 */
function getCustomerOrder(PDO $pdo, int $customerId, int $orderId) {
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ? AND customer_id = ?");
    $stmt->execute([$orderId, $customerId]);
    return $stmt->fetch();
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
