<?php
/**
 * Common Header File
 * Includes navigation and page header
 */

// Require authentication
require_once '../config/database.php';
require_once '../includes/functions.php';
requireLogin();

$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title ?? 'Chicken Wholesale MIS'; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <!-- Mobile Menu Toggle -->
    <button class="mobile-menu-toggle" id="mobileMenuToggle">
        <i class="fas fa-bars"></i>
    </button>
    
    <!-- Mobile Overlay -->
    <div class="mobile-overlay" id="mobileOverlay"></div>
    
    <div class="wrapper">
        <!-- Sidebar Navigation -->
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <h2><i class="fas fa-drumstick-bite"></i> Chicken MIS</h2>
                <p>Wholesale Management</p>
            </div>
            
            <nav class="sidebar-nav">
                <a href="dashboard.php" class="<?php echo ($current_page == 'dashboard.php') ? 'active' : ''; ?>">
                    <span class="icon"><i class="fas fa-chart-line"></i></span> Dashboard
                </a>
                
                <a href="capital.php" class="<?php echo ($current_page == 'capital.php') ? 'active' : ''; ?>">
                    <span class="icon"><i class="fas fa-wallet"></i></span> Capital
                </a>
                
                <a href="purchases.php" class="<?php echo ($current_page == 'purchases.php') ? 'active' : ''; ?>">
                    <span class="icon"><i class="fas fa-shopping-cart"></i></span> Purchases
                </a>
                
                <a href="sales.php" class="<?php echo ($current_page == 'sales.php') ? 'active' : ''; ?>">
                    <span class="icon"><i class="fas fa-cash-register"></i></span> Sales
                </a>
                
                <a href="debtors.php" class="<?php echo ($current_page == 'debtors.php') ? 'active' : ''; ?>">
                    <span class="icon"><i class="fas fa-file-invoice-dollar"></i></span> Debtors
                </a>
                
                <a href="expenses.php" class="<?php echo ($current_page == 'expenses.php') ? 'active' : ''; ?>">
                    <span class="icon"><i class="fas fa-credit-card"></i></span> Expenses
                </a>
                
                <a href="inventory.php" class="<?php echo ($current_page == 'inventory.php') ? 'active' : ''; ?>">
                    <span class="icon"><i class="fas fa-boxes"></i></span> Inventory
                </a>
                
                <a href="suppliers.php" class="<?php echo ($current_page == 'suppliers.php') ? 'active' : ''; ?>">
                    <span class="icon"><i class="fas fa-truck"></i></span> Suppliers
                </a>
                
                <a href="reports.php" class="<?php echo ($current_page == 'reports.php') ? 'active' : ''; ?>">
                    <span class="icon"><i class="fas fa-file-alt"></i></span> Reports
                </a>
            </nav>
            
            <div class="sidebar-footer">
                <div class="user-info">
                    <strong><?php echo getCurrentUserFullName(); ?></strong>
                    <small><?php echo getCurrentUsername(); ?></small>
                </div>
                <a href="profile.php" style="display: flex; align-items: center; justify-content: center; padding: 10px; background: rgba(59, 130, 246, 0.2); color: #93c5fd; text-decoration: none; border-radius: 6px; margin-bottom: 10px; font-size: 14px;">
                    <span class="icon" style="margin-right: 8px;"><i class="fas fa-user-circle"></i></span> My Profile
                </a>
                <a href="../logout.php" class="btn-logout">
                    <span class="icon"><i class="fas fa-sign-out-alt"></i></span> Logout
                </a>
            </div>
        </aside>
        
        <!-- Main Content Area -->
        <main class="main-content">
            <header class="top-header">
                <h1><?php echo $page_title ?? 'Dashboard'; ?></h1>
                <div class="header-right">
                    <span class="date"><?php echo date('l, d M Y'); ?></span>
                </div>
            </header>
            
            <div class="content">
                <?php displayFlashMessage(); ?>
