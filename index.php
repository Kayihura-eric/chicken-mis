<?php
/**
 * Index.php - Entry Point
 * Shows login page or redirects to dashboard
 */

session_start();

// If already logged in, redirect to dashboard
if (isset($_SESSION['user_id']) && !empty($_SESSION['user_id'])) {
    header('Location: pages/dashboard.php');
    exit();
}

// If not logged in, show login page
require_once 'config/database.php';
require_once 'includes/functions.php';

$error = '';
$success = '';

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    // Validate inputs
    if (empty($username) || empty($password)) {
        $error = 'Please enter both username and password';
    } else {
        // Prepare statement to prevent SQL injection
        $query = "SELECT id, username, password, full_name FROM users WHERE username = ?";
        $stmt = mysqli_prepare($conn, $query);
        
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "s", $username);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            
            if ($user = mysqli_fetch_assoc($result)) {
                // Verify password
                if (password_verify($password, $user['password'])) {
                    // Set session variables
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['full_name'] = $user['full_name'];
                    
                    // Redirect to dashboard
                    header('Location: pages/dashboard.php');
                    exit();
                } else {
                    $error = 'Invalid username or password';
                }
            } else {
                $error = 'Invalid username or password';
            }
            
            mysqli_stmt_close($stmt);
        } else {
            $error = 'Database error. Please try again.';
        }
    }
}

closeConnection();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Chicken Wholesale MIS</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .modern-login-page {
            min-height: 100vh;
            display: flex;
            background: #1e3a8a;
        }
        
        .login-split-container {
            display: flex;
            width: 100%;
            max-width: 1200px;
            margin: auto;
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            min-height: 600px;
        }
        
        .login-left {
            flex: 1;
            background: #1e3a8a;
            padding: 60px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            color: white;
            position: relative;
            overflow: hidden;
        }
        
        .login-left::before {
            content: '';
            position: absolute;
            width: 300px;
            height: 300px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            top: -100px;
            right: -100px;
        }
        
        .login-left::after {
            content: '';
            position: absolute;
            width: 200px;
            height: 200px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            bottom: -50px;
            left: -50px;
        }
        
        .brand-content {
            text-align: center;
            z-index: 1;
        }
        
        .brand-icon {
            width: 280px;
            height: 280px;
            margin: 0 auto 30px;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            background: white;
        }
        
        .brand-icon img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: center;
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-20px); }
        }
        
        .brand-content h1 {
            font-size: 36px;
            margin-bottom: 15px;
            font-weight: 700;
        }
        
        .brand-content p {
            font-size: 18px;
            opacity: 0.9;
            line-height: 1.6;
        }
        
        .feature-list {
            margin-top: 40px;
            text-align: left;
        }
        
        .feature-item {
            display: flex;
            align-items: center;
            margin-bottom: 20px;
            font-size: 16px;
        }
        
        .feature-item i {
            font-size: 24px;
            margin-right: 15px;
            background: rgba(255, 255, 255, 0.2);
            padding: 10px;
            border-radius: 10px;
        }
        
        .login-right {
            flex: 1;
            padding: 60px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        
        .login-form-header {
            margin-bottom: 40px;
        }
        
        .login-form-header h2 {
            font-size: 32px;
            color: #1e293b;
            margin-bottom: 10px;
        }
        
        .login-form-header p {
            color: #64748b;
            font-size: 16px;
        }
        
        .modern-form-group {
            margin-bottom: 25px;
        }
        
        .modern-form-group label {
            display: block;
            margin-bottom: 8px;
            color: #1e293b;
            font-weight: 600;
            font-size: 14px;
        }
        
        .modern-input {
            width: 100%;
            padding: 14px 16px;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            font-size: 15px;
            transition: all 0.3s ease;
        }
        
        .modern-input:focus {
            outline: none;
            border-color: #1e3a8a;
            box-shadow: 0 0 0 3px rgba(30, 58, 138, 0.1);
        }
        
        .modern-btn {
            width: 100%;
            padding: 14px;
            background: #1e3a8a;
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 10px;
        }
        
        .modern-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(30, 58, 138, 0.4);
            background: #1e40af;
        }
        
        .modern-alert {
            padding: 12px 16px;
            border-radius: 10px;
            margin-bottom: 25px;
            font-size: 14px;
            display: flex;
            align-items: center;
        }
        
        .modern-alert i {
            margin-right: 10px;
            font-size: 18px;
        }
        
        .modern-alert-error {
            background: #fee2e2;
            color: #991b1b;
            border-left: 4px solid #ef4444;
        }
        
        .modern-alert-success {
            background: #d1fae5;
            color: #065f46;
            border-left: 4px solid #10b981;
        }
        
        .login-footer-modern {
            margin-top: 30px;
            text-align: center;
            color: #64748b;
            font-size: 14px;
        }
        
        @media (max-width: 968px) {
            .login-split-container {
                flex-direction: column;
                max-width: 500px;
            }
            
            .login-left {
                padding: 40px 30px;
            }
            
            .brand-icon {
                width: 200px;
                height: 200px;
            }
            
            .brand-content h1 {
                font-size: 24px;
            }
            
            .brand-content p {
                font-size: 14px;
            }
            
            .feature-list {
                display: none;
            }
            
            .login-right {
                padding: 40px 30px;
            }
        }
        
        @media (max-width: 480px) {
            .modern-login-page {
                padding: 10px;
            }
            
            .login-split-container {
                border-radius: 15px;
                min-height: auto;
            }
            
            .login-left {
                padding: 30px 20px;
            }
            
            .brand-icon {
                width: 150px;
                height: 150px;
            }
            
            .brand-content h1 {
                font-size: 20px;
            }
            
            .brand-content p {
                font-size: 13px;
            }
            
            .login-right {
                padding: 30px 20px;
            }
            
            .login-form-header h2 {
                font-size: 24px;
            }
        }
    </style>
</head>
<body class="modern-login-page">
    <div class="login-split-container">
        <!-- Left Side - Branding -->
        <div class="login-left">
            <div class="brand-content">
                <div class="brand-icon">
                    <img src="https://images.unsplash.com/photo-1604503468506-a8da13d82791?w=400&h=400&fit=crop" alt="Fresh Chicken Meat">
                </div>
                <h1>Chicken Wholesale MIS</h1>
                <p>Professional Management Information System for your Wholesale Business</p>
                
                <div class="feature-list">
                    <div class="feature-item">
                        <i class="fas fa-chart-line"></i>
                        <span>Track Sales & Purchases</span>
                    </div>
                    <div class="feature-item">
                        <i class="fas fa-users"></i>
                        <span>Manage Customers & Suppliers</span>
                    </div>
                    <div class="feature-item">
                        <i class="fas fa-file-invoice-dollar"></i>
                        <span>Automatic Debt Tracking</span>
                    </div>
                    <div class="feature-item">
                        <i class="fas fa-boxes"></i>
                        <span>Real-time Inventory</span>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Right Side - Login Form -->
        <div class="login-right">
            <div class="login-form-header">
                <h2>Welcome Back!</h2>
                <p>Sign in to manage your business</p>
            </div>
            
            <?php if ($error): ?>
                <div class="modern-alert modern-alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <span><?php echo htmlspecialchars($error); ?></span>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="modern-alert modern-alert-success">
                    <i class="fas fa-check-circle"></i>
                    <span><?php echo htmlspecialchars($success); ?></span>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="modern-form-group">
                    <label for="username">
                        <i class="fas fa-user"></i> Username
                    </label>
                    <input 
                        type="text" 
                        id="username" 
                        name="username" 
                        class="modern-input" 
                        placeholder="Enter your username"
                        value="<?php echo htmlspecialchars($username ?? ''); ?>"
                        required 
                        autofocus
                    >
                </div>
                
                <div class="modern-form-group">
                    <label for="password">
                        <i class="fas fa-lock"></i> Password
                    </label>
                    <input 
                        type="password" 
                        id="password" 
                        name="password" 
                        class="modern-input" 
                        placeholder="Enter your password"
                        required
                    >
                </div>
                
                <button type="submit" class="modern-btn">
                    <i class="fas fa-sign-in-alt"></i> Sign In
                </button>
            </form>
            
            <div class="login-footer-modern">
                <p>&copy; <?php echo date('Y'); ?> Chicken Wholesale MIS. All rights reserved.</p>
            </div>
        </div>
    </div>
</body>
</html>
