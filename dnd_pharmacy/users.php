<?php
require_once 'config.php';
require_once 'auth.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: dashboard.php');
    exit();
}

$message = '';
$action = $_GET['action'] ?? '';

// Handle add/edit user
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $full_name = trim($_POST['full_name'] ?? '');
    $role = $_POST['role'] ?? 'cashier';
    $password = trim($_POST['password'] ?? '');
    
    if ($action === 'edit') {
        $user_id = intval($_GET['id'] ?? 0);
        
        if (!empty($password)) {
            $hashedPassword = hash('sha256', $password);
            $stmt = $conn->prepare("UPDATE users SET username=?, email=?, full_name=?, role=?, password=? WHERE id=?");
            $stmt->bind_param("sssssi", $username, $email, $full_name, $role, $hashedPassword, $user_id);
        } else {
            $stmt = $conn->prepare("UPDATE users SET username=?, email=?, full_name=?, role=? WHERE id=?");
            $stmt->bind_param("ssssi", $username, $email, $full_name, $role, $user_id);
        }
        
        if ($stmt->execute()) {
            $message = 'User updated successfully!';
        } else {
            $message = 'Error updating user: ' . $stmt->error;
        }
    } else {
        if (empty($password)) {
            $message = 'Password is required for new users';
        } else {
            $hashedPassword = hash('sha256', $password);
            $stmt = $conn->prepare("INSERT INTO users (username, email, full_name, role, password) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("sssss", $username, $email, $full_name, $role, $hashedPassword);
            
            if ($stmt->execute()) {
                $message = 'User created successfully!';
            } else {
                $message = 'Error creating user: ' . $stmt->error;
            }
        }
    }
}

// Get users
$users = $conn->query("SELECT * FROM users ORDER BY full_name");

// Get user for editing
$user_to_edit = null;
if ($action === 'edit' && isset($_GET['id'])) {
    $user_id = intval($_GET['id']);
    $stmt = $conn->prepare("SELECT * FROM users WHERE id=?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $user_to_edit = $stmt->get_result()->fetch_assoc();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Users - DND's Pharmacy POS</title>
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
        .form-group select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 13px;
        }
        
        .form-group input:focus,
        .form-group select:focus {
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
        
        .badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: bold;
        }
        
        .badge-admin {
            background: #dc3545;
            color: white;
        }
        
        .badge-cashier {
            background: #667eea;
            color: white;
        }
        
        @media (max-width: 768px) {
            .content {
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
                <a href="users.php">Users</a>
                <a href="logout.php" class="logout"> Logout</a>
            </div>
        </div>
    </div>
    
    <div class="container">
        <div class="header">
            <h1><?php echo ($action === 'edit') ? 'Edit User' : 'Users Management'; ?></h1>
            <?php if ($action !== 'edit'): ?>
                <a href="users.php?action=edit" class="btn btn-primary">Add New User</a>
            <?php endif; ?>
        </div>
        
        <?php if (!empty($message)): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        
        <div class="content">
            <div class="card">
                <h2><?php echo ($action === 'edit' && $user_to_edit) ? 'Edit User' : 'Add New User'; ?></h2>
                
                <form method="POST" action="<?php echo ($action === 'edit' && isset($_GET['id'])) ? '?action=edit&id=' . $_GET['id'] : ''; ?>">
                    <div class="form-group">
                        <label for="full_name">Full Name *</label>
                        <input type="text" id="full_name" name="full_name" value="<?php echo $user_to_edit['full_name'] ?? ''; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="username">Username *</label>
                        <input type="text" id="username" name="username" value="<?php echo $user_to_edit['username'] ?? ''; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" value="<?php echo $user_to_edit['email'] ?? ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="password">Password <?php echo ($action !== 'edit') ? '*' : '(leave blank to keep current)'; ?></label>
                        <input type="password" id="password" name="password" <?php echo ($action !== 'edit') ? 'required' : ''; ?>>
                    </div>
                    
                    <div class="form-group">
                        <label for="role">Role *</label>
                        <select id="role" name="role" required>
                            <option value="cashier" <?php echo ($user_to_edit['role'] === 'cashier') ? 'selected' : ''; ?>>Cashier</option>
                            <option value="admin" <?php echo ($user_to_edit['role'] === 'admin') ? 'selected' : ''; ?>>Admin</option>
                        </select>
                    </div>
                    
                    <button type="submit" class="btn-submit">Save User</button>
                </form>
                
                <?php if ($action === 'edit' && $user_to_edit): ?>
                    <a href="users.php" class="btn btn-primary" style="width: 100%; text-align: center; margin-top: 10px;">Back to Users</a>
                <?php endif; ?>
            </div>
            
            <div class="card">
                <h2>Users List (<?php echo $conn->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count']; ?>)</h2>
                
                <table class="table">
                    <thead>
                        <tr>
                            <th>Full Name</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($user = $users->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($user['username']); ?></td>
                                <td><?php echo htmlspecialchars($user['email'] ?? ''); ?></td>
                                <td>
                                    <span class="badge badge-<?php echo $user['role']; ?>">
                                        <?php echo ucfirst($user['role']); ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="?action=edit&id=<?php echo $user['id']; ?>" class="btn btn-warning">Edit</a>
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