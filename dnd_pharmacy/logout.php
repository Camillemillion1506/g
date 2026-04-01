<?php
require_once 'config.php';

// Check if logout confirmation is received
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_logout'])) {
    // Destroy the session
    session_destroy();
    
    // Clear session cookie
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    // Redirect to login page with success message
    header('Location: login.php?logout=success');
    exit();
}

// If direct access, redirect to dashboard
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Logout - DND's Pharmacy POS</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Arial', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }
        
        .logout-container {
            background: white;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
            width: 100%;
            max-width: 400px;
            text-align: center;
        }
        
        .logout-icon {
            font-size: 60px;
            margin-bottom: 20px;
        }
        
        .logout-container h1 {
            color: #333;
            font-size: 24px;
            margin-bottom: 15px;
        }
        
        .logout-container p {
            color: #666;
            font-size: 14px;
            margin-bottom: 30px;
        }
        
        .logout-info {
            background: #f5f5f5;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            text-align: left;
        }
        
        .logout-info p {
            margin: 8px 0;
            font-size: 13px;
        }
        
        .logout-info strong {
            color: #333;
        }
        
        .button-group {
            display: flex;
            gap: 10px;
        }
        
        .btn {
            flex: 1;
            padding: 12px;
            border: none;
            border-radius: 5px;
            font-size: 14px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
        }
        
        .btn-logout {
            background: #dc3545;
            color: white;
        }
        
        .btn-logout:hover {
            background: #c82333;
        }
        
        .btn-cancel {
            background: #6c757d;
            color: white;
        }
        
        .btn-cancel:hover {
            background: #5a6268;
        }
    </style>
</head>
<body>
    <div class="logout-container">
        <h1>Confirm Logout</h1>
        <p>Are you sure you want to logout?</p>
        
        <div class="logout-info">
            <p><strong>User:</strong> <?php echo htmlspecialchars($_SESSION['full_name']); ?></p>
            <p><strong>Role:</strong> <?php echo ucfirst($_SESSION['role']); ?></p>
            <p><strong>Time:</strong> <?php echo date('H:i:s'); ?></p>
        </div>
        
        <form method="POST" action="">
            <div class="button-group">
                <a href="dashboard.php" class="btn btn-cancel">Go Back</a>
                <button type="submit" name="confirm_logout" class="btn btn-logout">Logout</button>
            </div>
        </form>
    </div>
</body>
</html>