<?php
require_once 'config.php';
require_once 'auth.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Get dashboard statistics
$stats = [];

// Total sales today
$today = date('Y-m-d');
$result = $conn->query("SELECT SUM(total_amount) as total FROM sales WHERE DATE(created_at) = '$today'");
$stats['today_sales'] = $result->fetch_assoc()['total'] ?? 0;

// Total transactions today
$result = $conn->query("SELECT COUNT(*) as count FROM sales WHERE DATE(created_at) = '$today'");
$stats['today_transactions'] = $result->fetch_assoc()['count'] ?? 0;

// Low stock products
$result = $conn->query("SELECT COUNT(*) as count FROM products WHERE quantity <= reorder_level");
$stats['low_stock'] = $result->fetch_assoc()['count'] ?? 0;

// Total products
$result = $conn->query("SELECT COUNT(*) as count FROM products");
$stats['total_products'] = $result->fetch_assoc()['count'] ?? 0;

// Recent sales
$recent_sales = $conn->query("SELECT s.*, u.full_name FROM sales s JOIN users u ON s.cashier_id = u.id ORDER BY s.created_at DESC LIMIT 5");

// Get welcome message based on role
$welcome_message = '';
if ($_SESSION['role'] === 'admin') {
    $welcome_message = 'Welcome, Admin';
} elseif ($_SESSION['role'] === 'cashier') {
    $welcome_message = 'Welcome, Cashier';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - DND's Pharmacy POS</title>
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
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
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
            margin: 0;
        }
        
        .navbar-menu {
            list-style: none;
            display: flex;
            gap: 0;
            align-items: center;
            margin: 0;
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
        
        .header-info h1 {
            color: #333;
            margin-bottom: 5px;
        }
        
        .header-info p {
            color: #666;
            font-size: 14px;
        }
        
        .header-actions {
            display: flex;
            gap: 10px;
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
        
        .btn-danger {
            background: #dc3545;
            color: white;
        }
        
        .btn-danger:hover {
            background: #c82333;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }
        
        .stat-card h3 {
            color: #666;
            font-size: 14px;
            margin-bottom: 10px;
            text-transform: uppercase;
        }
        
        .stat-card .value {
            font-size: 32px;
            font-weight: bold;
            color: #667eea;
        }
        
        .stat-card.warning .value {
            color: #ff9800;
        }
        
        .content {
            display: grid;
            grid-template-columns: 1fr 1fr;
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
        }
        
        .table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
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
        
        @media (max-width: 768px) {
            .content {
                grid-template-columns: 1fr;
            }
            
            .navbar-menu {
                flex-wrap: wrap;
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
                <a href="logout.php" class="logout">Logout</a>
            </div>
        </div>
    </div>
    
    <div class="container">
        <div class="header">
            <div class="header-info">
                <h1><?php echo $welcome_message; ?></h1>
                <p>Role: <?php echo ucfirst($_SESSION['role']); ?></p>
            </div>
            <div class="header-actions">
                <a href="sales.php" class="btn btn-primary">New Sale</a>
                <a href="logout.php" class="btn btn-danger">Logout</a>
            </div>
        </div>
        
        <div class="stats-grid">
            <div class="stat-card">
                <h3>Today's Sales</h3>
                <div class="value">₱<?php echo number_format($stats['today_sales'], 2); ?></div>
            </div>
            <div class="stat-card">
                <h3>Transactions</h3>
                <div class="value"><?php echo $stats['today_transactions']; ?></div>
            </div>
            <div class="stat-card warning">
                <h3>Low Stock Items</h3>
                <div class="value"><?php echo $stats['low_stock']; ?></div>
            </div>
            <div class="stat-card">
                <h3>Total Products</h3>
                <div class="value"><?php echo $stats['total_products']; ?></div>
            </div>
        </div>
        
        <div class="content">
            <div class="card">
                <h2>Recent Sales</h2>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Transaction ID</th>
                            <th>Cashier</th>
                            <th>Amount</th>
                            <th>Time</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $recent_sales->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['transaction_id']); ?></td>
                                <td><?php echo htmlspecialchars($row['full_name']); ?></td>
                                <td>₱<?php echo number_format($row['total_amount'], 2); ?></td>
                                <td><?php echo date('H:i', strtotime($row['created_at'])); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            
            <div class="card">
                <h2>Quick Actions</h2>
                <div style="display: flex; flex-direction: column; gap: 10px;">
                    <a href="sales.php" class="btn btn-primary" style="text-align: center;"> Process Sale</a>
                    <a href="products.php" class="btn btn-primary" style="text-align: center;"> Manage Products</a>
                    <a href="inventory.php" class="btn btn-primary" style="text-align: center;"> Check Inventory</a>
                    <a href="reports.php" class="btn btn-primary" style="text-align: center;">View Reports</a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>