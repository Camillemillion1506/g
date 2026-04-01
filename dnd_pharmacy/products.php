<?php
require_once 'config.php';
require_once 'auth.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$message = '';
$action = $_GET['action'] ?? '';

// Handle add/edit product
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $barcode = trim($_POST['barcode'] ?? '');
    $name = trim($_POST['name'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $price = floatval($_POST['price'] ?? 0);
    $cost_price = floatval($_POST['cost_price'] ?? 0);
    $quantity = intval($_POST['quantity'] ?? 0);
    $reorder_level = intval($_POST['reorder_level'] ?? 10);
    $expiry_date = $_POST['expiry_date'] ?? null;
    $description = trim($_POST['description'] ?? '');
    
    if ($action === 'edit') {
        $product_id = intval($_GET['id'] ?? 0);
        $stmt = $conn->prepare("UPDATE products SET barcode=?, name=?, description=?, category=?, price=?, cost_price=?, quantity=?, reorder_level=?, expiry_date=? WHERE id=?");
        $stmt->bind_param("ssssdddii", $barcode, $name, $description, $category, $price, $cost_price, $quantity, $reorder_level, $expiry_date, $product_id);
        
        if ($stmt->execute()) {
            $message = 'Product updated successfully!';
        } else {
            $message = 'Error updating product: ' . $stmt->error;
        }
    } else {
        $stmt = $conn->prepare("INSERT INTO products (barcode, name, description, category, price, cost_price, quantity, reorder_level, expiry_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssdddii", $barcode, $name, $description, $category, $price, $cost_price, $quantity, $reorder_level, $expiry_date);
        
        if ($stmt->execute()) {
            $message = 'Product added successfully!';
        } else {
            $message = 'Error adding product: ' . $stmt->error;
        }
    }
}

// Get products
$products = $conn->query("SELECT * FROM products ORDER BY name");

// Get product for editing
$product_to_edit = null;
if ($action === 'edit' && isset($_GET['id'])) {
    $product_id = intval($_GET['id']);
    $stmt = $conn->prepare("SELECT * FROM products WHERE id=?");
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $product_to_edit = $stmt->get_result()->fetch_assoc();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products - DND's Pharmacy POS</title>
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
        
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .header {
            background: white;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
        }
        
        .btn-primary {
            background: #667eea;
            color: white;
        }
        
        .btn-primary:hover {
            background: #5568d3;
        }
        
        .btn-warning {
            background: #ff9800;
            color: white;
            padding: 6px 12px;
            font-size: 12px;
        }
        
        .btn-warning:hover {
            background: #e68900;
        }
        
        .content {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 20px;
        }
        
        .card {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }
        
        .card h2 {
            color: #333;
            margin-bottom: 15px;
            font-size: 18px;
            border-bottom: 2px solid #667eea;
            padding-bottom: 10px;
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 6px;
            color: #333;
            font-weight: bold;
            font-size: 13px;
        }
        
        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 13px;
        }
        
        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 5px rgba(102, 126, 234, 0.3);
        }
        
        .btn-submit {
            width: 100%;
            padding: 12px;
            background: #28a745;
            color: white;
            border: none;
            border-radius: 4px;
            font-size: 14px;
            font-weight: bold;
            cursor: pointer;
            margin-top: 10px;
        }
        
        .btn-submit:hover {
            background: #218838;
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
        
        .table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }
        
        .table th {
            background: #f5f5f5;
            padding: 10px;
            text-align: left;
            color: #333;
            border-bottom: 2px solid #ddd;
        }
        
        .table td {
            padding: 10px;
            border-bottom: 1px solid #ddd;
        }
        
        .table tr:hover {
            background: #f9f9f9;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }
        
        @media (max-width: 768px) {
            .content {
                grid-template-columns: 1fr;
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="navbar">
        <div class="navbar-content">
            <h2>DND's Pharmacy POS</h2>
            <div class="navbar-menu">
                <a href="dashboard.php">Dashboard</a>
                <a href="sales.php">Point of Sale</a>
                <a href="products.php">Products</a>
                <a href="inventory.php">Inventory</a>
                <a href="reports.php">Reports</a>
                <?php if ($_SESSION['role'] === 'admin'): ?>
                    <a href="users.php">Users</a>
                <?php endif; ?>
                <a href="logout.php">Logout</a>
            </div>
        </div>
    </div>
    
    <div class="container">
        <div class="header">
            <h1><?php echo ($action === 'edit') ? 'Edit Product' : 'Products Management'; ?></h1>
            <?php if ($action !== 'edit'): ?>
                <a href="products.php?action=edit" class="btn btn-primary">+ Add New Product</a>
            <?php endif; ?>
        </div>
        
        <?php if (!empty($message)): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        
        <div class="content">
            <div class="card">
                <h2><?php echo ($action === 'edit' && $product_to_edit) ? 'Edit Product' : 'Add New Product'; ?></h2>
                
                <form method="POST" action="<?php echo ($action === 'edit' && isset($_GET['id'])) ? '?action=edit&id=' . $_GET['id'] : ''; ?>">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Product Name *</label>
                            <input type="text" name="name" value="<?php echo $product_to_edit['name'] ?? ''; ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Barcode</label>
                            <input type="text" name="barcode" value="<?php echo $product_to_edit['barcode'] ?? ''; ?>">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Description</label>
                        <textarea name="description"><?php echo $product_to_edit['description'] ?? ''; ?></textarea>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Category</label>
                            <input type="text" name="category" value="<?php echo $product_to_edit['category'] ?? ''; ?>">
                        </div>
                        <div class="form-group">
                            <label>Selling Price *</label>
                            <input type="number" name="price" step="0.01" value="<?php echo $product_to_edit['price'] ?? ''; ?>" required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Cost Price</label>
                            <input type="number" name="cost_price" step="0.01" value="<?php echo $product_to_edit['cost_price'] ?? ''; ?>">
                        </div>
                        <div class="form-group">
                            <label>Quantity</label>
                            <input type="number" name="quantity" value="<?php echo $product_to_edit['quantity'] ?? '0'; ?>">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Reorder Level</label>
                            <input type="number" name="reorder_level" value="<?php echo $product_to_edit['reorder_level'] ?? '10'; ?>">
                        </div>
                        <div class="form-group">
                            <label>Expiry Date</label>
                            <input type="date" name="expiry_date" value="<?php echo $product_to_edit['expiry_date'] ?? ''; ?>">
                        </div>
                    </div>
                    
                    <button type="submit" class="btn-submit">Save Product</button>
                </form>
                
                <?php if ($action === 'edit' && $product_to_edit): ?>
                    <a href="products.php" class="btn btn-primary" style="width: 100%; text-align: center; margin-top: 10px;">Back to Products</a>
                <?php endif; ?>
            </div>
            
            <div class="card">
                <h2>Products List (<?php echo $conn->query("SELECT COUNT(*) as count FROM products")->fetch_assoc()['count']; ?>)</h2>
                
                <table class="table">
                    <thead>
                        <tr>
                            <th>Barcode</th>
                            <th>Name</th>
                            <th>Category</th>
                            <th>Price</th>
                            <th>Qty</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($product = $products->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($product['barcode'] ?? ''); ?></td>
                                <td><?php echo htmlspecialchars($product['name']); ?></td>
                                <td><?php echo htmlspecialchars($product['category'] ?? ''); ?></td>
                                <td>₱<?php echo number_format($product['price'], 2); ?></td>
                                <td><?php echo $product['quantity']; ?></td>
                                <td>
                                    <a href="?action=edit&id=<?php echo $product['id']; ?>" class="btn btn-warning">Edit</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>