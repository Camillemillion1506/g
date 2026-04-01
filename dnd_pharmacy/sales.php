<?php
require_once 'config.php';
require_once 'auth.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$cart = $_SESSION['cart'] ?? [];
$message = '';

// Handle add to cart
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    
    if ($action === 'add_to_cart') {
        $product_id = intval($_POST['product_id']);
        $quantity = intval($_POST['quantity'] ?? 1);
        
        $stmt = $conn->prepare("SELECT * FROM products WHERE id = ? AND quantity >= ?");
        $stmt->bind_param("ii", $product_id, $quantity);
        $stmt->execute();
        $product = $stmt->get_result()->fetch_assoc();
        
        if ($product) {
            if (!isset($cart[$product_id])) {
                $cart[$product_id] = [
                    'id' => $product['id'],
                    'name' => $product['name'],
                    'price' => floatval($product['price']),
                    'quantity' => $quantity
                ];
            } else {
                $new_qty = $cart[$product_id]['quantity'] + $quantity;
                if ($new_qty <= $product['quantity']) {
                    $cart[$product_id]['quantity'] = $new_qty;
                } else {
                    $message = 'Insufficient stock for this item!';
                    $_SESSION['cart'] = $cart;
                }
            }
            if (empty($message)) {
                $_SESSION['cart'] = $cart;
                $message = '✅ Product added to cart!';
            }
        } else {
            $message = '❌ Insufficient stock or product not found!';
        }
        $stmt->close();
        
    } elseif ($action === 'remove_item') {
        $product_id = intval($_POST['product_id']);
        if (isset($cart[$product_id])) {
            unset($cart[$product_id]);
            $_SESSION['cart'] = $cart;
            $message = '✅ Item removed from cart!';
        }
        
    } elseif ($action === 'checkout') {
        $total = 0;
        foreach ($cart as $item) {
            $total += $item['price'] * $item['quantity'];
        }
        
        $amount_paid = floatval($_POST['amount_paid'] ?? 0);
        $payment_method = $_POST['payment_method'] ?? 'cash';
        $change = $amount_paid - $total;
        
        // **NEW: Validate GCash & Card payments**
        $payment_details = null;
        $validation_passed = true;
        
        if ($payment_method === 'gcash') {
            $gcash_number = trim($_POST['gcash_number'] ?? '');
            $gcash_name = trim($_POST['gcash_name'] ?? '');
            
            if (empty($gcash_number) || !preg_match('/^09\d{9}$/', $gcash_number) || empty($gcash_name)) {
                $validation_passed = false;
                $message = '❌ Valid GCash number (09XXXXXXXXX) and account name required!';
            } else {
                $payment_details = json_encode([
                    'gcash_number' => $gcash_number,
                    'gcash_name' => $gcash_name
                ]);
            }
        } elseif ($payment_method === 'card') {
            $card_number = trim($_POST['card_number'] ?? '');
            $card_csv = trim($_POST['card_csv'] ?? '');
            $card_name = trim($_POST['card_name'] ?? '');
            
            if (empty($card_number) || strlen($card_number) !== 16 || 
                empty($card_csv) || strlen($card_csv) < 3 || empty($card_name)) {
                $validation_passed = false;
                $message = '❌ Valid 16-digit card number, CSV (3-4 digits), and cardholder name required!';
            } else {
                $masked_card = substr($card_number, 0, 12) . '****';
                $payment_details = json_encode([
                    'card_number' => $masked_card,
                    'csv' => '***',
                    'cardholder' => $card_name
                ]);
            }
        }
        
        if (empty($cart)) {
            $message = 'Cart is empty!';
        } elseif ($amount_paid < $total) {
            $message = 'Insufficient payment! Total: ₱' . number_format($total, 2);
        } elseif (!$validation_passed) {
            // Validation message already set
        } else {
            $conn->autocommit(FALSE);
            
            try {
                $transaction_id = 'TXN-' . date('YmdHis') . '-' . substr(uniqid(), -4);
                
                // **UPDATED: Added payment_details column support**
                $stmt = $conn->prepare("INSERT INTO sales (transaction_id, cashier_id, total_amount, amount_paid, change_amount, payment_method, payment_details, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
                $stmt->bind_param("sidddsss", $transaction_id, $_SESSION['user_id'], $total, $amount_paid, $change, $payment_method, $payment_details ?? null);
                
                if (!$stmt->execute()) {
                    throw new Exception('Failed to create sale record: ' . $stmt->error);
                }
                
                $sale_id = $stmt->insert_id;
                $stmt->close();
                
                foreach ($cart as $item) {
                    $subtotal = $item['price'] * $item['quantity'];
                    
                    // **CRITICAL FIX: bind_param("iiddd") for 5 parameters**
                    $stmt = $conn->prepare("INSERT INTO sales_items (sale_id, product_id, quantity, unit_price, subtotal) VALUES (?, ?, ?, ?, ?)");
                    $stmt->bind_param("iiddd", $sale_id, $item['id'], $item['quantity'], $item['price'], $subtotal);
                    if (!$stmt->execute()) {
                        throw new Exception('Failed to save sale item: ' . $stmt->error);
                    }
                    $stmt->close();
                    
                    $stmt = $conn->prepare("UPDATE products SET quantity = quantity - ? WHERE id = ?");
                    $stmt->bind_param("ii", $item['quantity'], $item['id']);
                    if (!$stmt->execute()) {
                        throw new Exception('Failed to update inventory: ' . $stmt->error);
                    }
                    $stmt->close();
                }
                
                $conn->commit();
                $_SESSION['cart'] = [];
                $cart = [];
                
                $_SESSION['last_transaction'] = [
                    'transaction_id' => $transaction_id,
                    'total' => $total,
                    'paid' => $amount_paid,
                    'change' => $change,
                    'payment_method' => $payment_method,
                    'payment_details' => $payment_details
                ];
                
                $message = '✅ Sale completed! Transaction ID: ' . $transaction_id;
                
            } catch (Exception $e) {
                $conn->rollback();
                $message = '❌ Transaction failed: ' . $e->getMessage();
            }
            $conn->autocommit(TRUE);
        }
        
    } elseif ($action === 'clear_cart') {
        $_SESSION['cart'] = [];
        $cart = [];
        $message = '✅ Cart cleared!';
    }
}

// Get products
$stmt = $conn->prepare("SELECT * FROM products WHERE quantity > 0 ORDER BY name");
$stmt->execute();
$products = $stmt->get_result();
$stmt->close();

// Calculate cart totals
$cart_total = 0;
$cart_count = 0;
foreach ($cart as $item) {
    $cart_total += $item['price'] * $item['quantity'];
    $cart_count += $item['quantity'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Point of Sale - DND's Pharmacy POS</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Arial', sans-serif;
            background: #f5f5f5;
        }
        
        .navbar {
            background: #333;
            color: white;
            padding: 0;
            margin: 0;
        }
        
        .navbar-content {
            max-width: 1400px;
            margin: 0 auto;
            padding: 15px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .navbar h2 {
            font-size: 20px;
        }
        
        .navbar-menu {
            list-style: none;
            display: flex;
            gap: 0;
        }
        
        .navbar-menu a {
            color: white;
            text-decoration: none;
            padding: 15px 20px;
            display: block;
            transition: background 0.3s;
        }
        
        .navbar-menu a:hover {
            background: #555;
        }
        
        .navbar-menu a.logout {
            background: #dc3545;
            margin-left: auto;
        }
        
        .navbar-menu a.logout:hover {
            background: #c82333;
        }
        
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .pos-layout {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 20px;
        }
        
        .products-section {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }
        
        .products-section h2 {
            margin-bottom: 20px;
            color: #333;
        }
        
        .search-box {
            margin-bottom: 20px;
        }
        
        .search-box input {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }
        
        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            gap: 15px;
        }
        
        .product-card {
            background: #f9f9f9;
            padding: 15px;
            border-radius: 5px;
            text-align: center;
            border: 1px solid #ddd;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .product-card:hover {
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            transform: translateY(-2px);
        }
        
        .product-card h4 {
            color: #333;
            font-size: 14px;
            margin-bottom: 8px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        
        .product-card .price {
            color: #667eea;
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 10px;
        }
        
        .product-card .quantity {
            color: #999;
            font-size: 12px;
            margin-bottom: 10px;
        }
        
        .btn-small {
            width: 100%;
            padding: 8px;
            background: #667eea;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
            transition: background 0.3s;
        }
        
        .btn-small:hover {
            background: #5568d3;
        }
        
        .cart-section {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            height: fit-content;
        }
        
        .cart-header {
            font-size: 18px;
            font-weight: bold;
            color: #333;
            margin-bottom: 15px;
            border-bottom: 2px solid #667eea;
            padding-bottom: 10px;
        }
        
        .cart-items {
            max-height: 400px;
            overflow-y: auto;
            margin-bottom: 15px;
        }
        
        .cart-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px;
            background: #f9f9f9;
            border-radius: 4px;
            margin-bottom: 8px;
            font-size: 13px;
        }
        
        .cart-item-info {
            flex: 1;
        }
        
        .cart-item-name {
            font-weight: bold;
            color: #333;
            margin-bottom: 4px;
        }
        
        .cart-item-qty {
            color: #999;
            font-size: 12px;
        }
        
        .cart-item-price {
            color: #667eea;
            font-weight: bold;
            margin: 0 10px;
        }
        
        .btn-remove {
            background: #dc3545;
            color: white;
            border: none;
            padding: 4px 8px;
            border-radius: 3px;
            cursor: pointer;
            font-size: 12px;
        }
        
        .btn-remove:hover {
            background: #c82333;
        }
        
        .cart-summary {
            background: #f9f9f9;
            padding: 15px;
            border-radius: 4px;
            margin-bottom: 15px;
        }
        
        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            font-size: 14px;
        }
        
        .summary-row.total {
            border-top: 2px solid #ddd;
            padding-top: 10px;
            font-size: 16px;
            font-weight: bold;
            color: #667eea;
        }
        
        .checkout-form {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }
        
        .form-group label {
            font-size: 13px;
            font-weight: bold;
            color: #333;
        }
        
        .form-group input,
        .form-group select {
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 13px;
        }
        
        .btn-checkout {
            width: 100%;
            padding: 12px;
            background: #28a745;
            color: white;
            border: none;
            border-radius: 4px;
            font-size: 14px;
            font-weight: bold;
            cursor: pointer;
            transition: background 0.3s;
        }
        
        .btn-checkout:hover {
            background: #218838;
        }
        
        .btn-clear {
            width: 100%;
            padding: 10px;
            background: #dc3545;
            color: white;
            border: none;
            border-radius: 4px;
            font-size: 13px;
            cursor: pointer;
            margin-top: 5px;
        }
        
        .btn-clear:hover {
            background: #c82333;
        }
        
        .alert {
            padding: 12px;
            border-radius: 4px;
            margin-bottom: 15px;
            font-size: 13px;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
        }
        
        @media (max-width: 768px) {
            .pos-layout {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="navbar">
        <div class="navbar-content">
            <h2> DND's Pharmacy POS</h2>
            <div class="navbar-menu">
                <a href="dashboard.php">Dashboard</a>
                <a href="sales.php">Point of Sale</a>
                <a href="products.php">Products</a>
                <a href="inventory.php">Inventory</a>
                <a href="reports.php">Reports</a>
                <?php if ($_SESSION['role'] === 'admin'): ?>
                    <a href="users.php">Users</a>
                <?php endif; ?>
                <a href="logout.php" class="logout">Logout</a>
            </div>
        </div>
    </div>
    
    <div class="container">
        <div class="pos-layout">
            <div class="products-section">
                <h2>Products</h2>
                <div class="search-box">
                    <input type="text" id="searchInput" placeholder="Search products..." onkeyup="filterProducts()">
                </div>
                
                <div class="products-grid" id="productsGrid">
                    <?php while ($product = $products->fetch_assoc()): ?>
                        <form method="POST" action="" style="height: 100%;">
                            <input type="hidden" name="action" value="add_to_cart">
                            <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                            <div class="product-card" onclick="this.parentElement.submit()">
                                <h4><?php echo htmlspecialchars($product['name']); ?></h4>
                                <div class="price">₱<?php echo number_format($product['price'], 2); ?></div>
                                <div class="quantity">Stock: <?php echo $product['quantity']; ?></div>
                                <input type="hidden" name="quantity" value="1">
                                <button type="submit" class="btn-small" style="cursor: pointer;">Add</button>
                            </div>
                        </form>
                    <?php endwhile; ?>
                </div>
            </div>
            
            <div class="cart-section">
                <?php if (!empty($message)): ?>
                    <div class="alert alert-success"><?php echo $message; ?></div>
                <?php endif; ?>
                
                <div class="cart-header">Shopping Cart</div>
                
                <div class="cart-items">
                    <?php if (empty($cart)): ?>
                        <p style="text-align: center; color: #999; padding: 20px;">Cart is empty</p>
                    <?php else: ?>
                        <?php foreach ($cart as $product_id => $item): ?>
                            <div class="cart-item">
                                <div class="cart-item-info">
                                    <div class="cart-item-name"><?php echo htmlspecialchars($item['name']); ?></div>
                                    <div class="cart-item-qty">Qty: <?php echo $item['quantity']; ?></div>
                                </div>
                                <div class="cart-item-price">₱<?php echo number_format($item['price'] * $item['quantity'], 2); ?></div>
                                <form method="POST" action="" style="display: inline;">
                                    <input type="hidden" name="action" value="remove_item">
                                    <input type="hidden" name="product_id" value="<?php echo $product_id; ?>">
                                    <button type="submit" class="btn-remove">Remove</button>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                
                <div class="cart-summary">
                    <div class="summary-row">
                        <span>Subtotal:</span>
                        <span>₱<?php echo number_format($cart_total, 2); ?></span>
                    </div>
                    <div class="summary-row total">
                        <span>Total:</span>
                        <span>₱<?php echo number_format($cart_total, 2); ?></span>
                    </div>
                </div>
                
                <?php if (!empty($cart)): ?>
                    <form method="POST" action="" class="checkout-form">
                        <input type="hidden" name="action" value="checkout">
                        <input type="hidden" name="cart_total" value="<?php echo $cart_total; ?>">
                        
                        <div class="form-group">
                            <label for="paymentMethod">Payment Method:</label>
                            <select name="payment_method" required>
                                <option value="cash">Cash</option>
                                <option value="card">Card</option>
                                <option value="Gcash">Gcash</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="amountPaid">Amount Paid:</label>
                            <input type="number" name="amount_paid" id="amountPaid" step="0.01" value="<?php echo $cart_total; ?>" required>
                        </div>
                        
                        <button type="submit" class="btn-checkout">Checkout</button>
                    </form>
                    
                    <form method="POST" action="">
                        <input type="hidden" name="action" value="clear_cart">
                        <button type="submit" class="btn-clear">Clear Cart</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script>
        function filterProducts() {
            const input = document.getElementById('searchInput').value.toLowerCase();
            const forms = document.querySelectorAll('.products-grid form');
            
            forms.forEach(form => {
                const text = form.textContent.toLowerCase();
                form.style.display = text.includes(input) ? '' : 'none';
            });
        }
    </script>
</body>
</html>