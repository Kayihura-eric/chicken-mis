<?php
/**
 * Reusable Functions
 * Contains security, validation, and utility functions
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Redirect if not logged in
 */
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ../index.php');
        exit();
    }
}

/**
 * Get current user ID
 */
function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}

/**
 * Get current username
 */
function getCurrentUsername() {
    return $_SESSION['username'] ?? 'Guest';
}

/**
 * Get current user's full name
 */
function getCurrentUserFullName() {
    return $_SESSION['full_name'] ?? 'User';
}

/**
 * Sanitize input data
 */
function sanitize($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

/**
 * Escape string for MySQLi
 */
function escape($conn, $data) {
    return mysqli_real_escape_string($conn, $data);
}

/**
 * Format money with currency
 */
function formatMoney($amount) {
    return number_format($amount, 2) . ' RWF';
}

/**
 * Format number with decimals
 */
function formatNumber($number, $decimals = 2) {
    return number_format($number, $decimals);
}

/**
 * Format date for display
 */
function formatDate($date) {
    return date('d M Y', strtotime($date));
}

/**
 * Format datetime for display
 */
function formatDateTime($datetime) {
    return date('d M Y H:i', strtotime($datetime));
}

/**
 * Get current date in Y-m-d format
 */
function getCurrentDate() {
    return date('Y-m-d');
}

/**
 * Show success message
 */
function showSuccess($message) {
    return '<div class="alert alert-success">' . htmlspecialchars($message) . '</div>';
}

/**
 * Show error message
 */
function showError($message) {
    return '<div class="alert alert-error">' . htmlspecialchars($message) . '</div>';
}

/**
 * Show info message
 */
function showInfo($message) {
    return '<div class="alert alert-info">' . htmlspecialchars($message) . '</div>';
}

/**
 * Set flash message in session
 */
function setFlashMessage($type, $message) {
    $_SESSION['flash_type'] = $type;
    $_SESSION['flash_message'] = $message;
}

/**
 * Display and clear flash message
 */
function displayFlashMessage() {
    if (isset($_SESSION['flash_message'])) {
        $type = $_SESSION['flash_type'] ?? 'info';
        $message = $_SESSION['flash_message'];
        
        echo '<div class="alert alert-' . $type . '">' . htmlspecialchars($message) . '</div>';
        
        unset($_SESSION['flash_message']);
        unset($_SESSION['flash_type']);
    }
}

/**
 * Calculate total stock from purchases
 */
function getTotalPurchasedStock($conn, $date = null) {
    if ($date === null) {
        $date = getCurrentDate();
    }
    
    $query = "SELECT COALESCE(SUM(quantity_kg), 0) as total FROM purchases WHERE purchase_date = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "s", $date);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);
    
    return $row['total'];
}

/**
 * Calculate total stock sold
 */
function getTotalSoldStock($conn, $date = null) {
    if ($date === null) {
        $date = getCurrentDate();
    }
    
    $query = "SELECT COALESCE(SUM(quantity_kg), 0) as total FROM sales WHERE sale_date = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "s", $date);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);
    
    return $row['total'];
}

/**
 * Get current stock (simplified calculation)
 * Stock = Purchased - Sold - Water Loss
 */
function getCurrentStock($conn) {
    $query = "SELECT 
                COALESCE(SUM(p.quantity_kg), 0) as total_purchased,
                COALESCE(SUM(s.quantity_kg), 0) as total_sold,
                COALESCE(SUM(i.water_loss), 0) as total_water_loss
              FROM 
                (SELECT SUM(quantity_kg) as quantity_kg FROM purchases) p,
                (SELECT SUM(quantity_kg) as quantity_kg FROM sales) s,
                (SELECT SUM(water_loss) as water_loss FROM inventory) i";
    
    $result = mysqli_query($conn, $query);
    $row = mysqli_fetch_assoc($result);
    
    $currentStock = $row['total_purchased'] - $row['total_sold'] - $row['total_water_loss'];
    
    return max(0, $currentStock);
}

/**
 * Get total water loss amount (monetary value)
 */
function getTotalWaterLossAmount($conn, $date = null) {
    if ($date) {
        $query = "SELECT COALESCE(SUM(amount_lost), 0) as total 
                  FROM inventory 
                  WHERE date = ?";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "s", $date);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $row = mysqli_fetch_assoc($result);
        return $row['total'];
    } else {
        $query = "SELECT COALESCE(SUM(amount_lost), 0) as total FROM inventory";
        $result = mysqli_query($conn, $query);
        $row = mysqli_fetch_assoc($result);
        return $row['total'];
    }
}

/**
 * Get total debtors amount
 */
function getTotalDebt($conn) {
    $query = "SELECT COALESCE(SUM(amount_remaining), 0) as total_debt 
              FROM sales 
              WHERE payment_status IN ('unpaid', 'partial')";
    
    $result = mysqli_query($conn, $query);
    $row = mysqli_fetch_assoc($result);
    
    return $row['total_debt'];
}

/**
 * Get number of debtors
 */
function getDebtorsCount($conn) {
    $query = "SELECT COUNT(DISTINCT customer_id) as count 
              FROM sales 
              WHERE payment_status IN ('unpaid', 'partial')";
    
    $result = mysqli_query($conn, $query);
    $row = mysqli_fetch_assoc($result);
    
    return $row['count'];
}

/**
 * Get total sales for a date (only amount actually paid)
 */
function getTotalSales($conn, $date = null) {
    if ($date === null) {
        $date = getCurrentDate();
    }
    
    // Only count the amount actually paid, not the total sale amount
    $query = "SELECT COALESCE(SUM(amount_paid), 0) as total FROM sales WHERE sale_date = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "s", $date);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);
    
    return $row['total'];
}

/**
 * Get total purchases for a date
 */
function getTotalPurchases($conn, $date = null) {
    if ($date === null) {
        $date = getCurrentDate();
    }
    
    $query = "SELECT COALESCE(SUM(total_amount), 0) as total FROM purchases WHERE purchase_date = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "s", $date);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);
    
    return $row['total'];
}

/**
 * Get total expenses for a date
 */
function getTotalExpenses($conn, $date = null) {
    if ($date === null) {
        $date = getCurrentDate();
    }
    
    $query = "SELECT COALESCE(SUM(amount), 0) as total FROM expenses WHERE expense_date = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "s", $date);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);
    
    return $row['total'];
}

/**
 * Get total payments received for a date
 */
function getTotalPaymentsReceived($conn, $date = null) {
    if ($date === null) {
        $date = getCurrentDate();
    }
    
    $query = "SELECT COALESCE(SUM(amount_paid), 0) as total FROM payments WHERE payment_date = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "s", $date);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);
    
    return $row['total'];
}

/**
 * Calculate daily profit/loss
 */
function calculateDailyProfit($conn, $date = null) {
    if ($date === null) {
        $date = getCurrentDate();
    }
    
    $sales = getTotalSales($conn, $date);
    $purchases = getTotalPurchases($conn, $date);
    $expenses = getTotalExpenses($conn, $date);
    $payments = getTotalPaymentsReceived($conn, $date);
    
    // Profit = (Sales + Payments) - (Purchases + Expenses)
    return ($sales + $payments) - ($purchases + $expenses);
}

/**
 * Get pending farmer deliveries
 */
function getPendingFarmerDeliveries($conn) {
    $today = getCurrentDate();
    
    $query = "SELECT * FROM farmer_suppliers 
              WHERE status = 'pending' 
              AND expected_delivery_date <= DATE_ADD(?, INTERVAL 3 DAY)
              ORDER BY expected_delivery_date ASC";
    
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "s", $today);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    return mysqli_fetch_all($result, MYSQLI_ASSOC);
}

/**
 * Get initial capital
 */
function getInitialCapital($conn) {
    $query = "SELECT initial_capital FROM capital ORDER BY id DESC LIMIT 1";
    $result = mysqli_query($conn, $query);
    
    if ($row = mysqli_fetch_assoc($result)) {
        return $row['initial_capital'];
    }
    
    return 0;
}

/**
 * Get current capital balance
 */
function getCurrentCapitalBalance($conn) {
    $query = "SELECT current_balance FROM capital ORDER BY id DESC LIMIT 1";
    $result = mysqli_query($conn, $query);
    
    if ($row = mysqli_fetch_assoc($result)) {
        return $row['current_balance'];
    }
    
    return 0;
}

/**
 * Validate required fields
 */
function validateRequired($fields) {
    $errors = [];
    
    foreach ($fields as $field => $value) {
        if (empty($value)) {
            $errors[] = ucfirst(str_replace('_', ' ', $field)) . " is required";
        }
    }
    
    return $errors;
}

/**
 * Validate email
 */
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

/**
 * Validate phone number (basic)
 */
function validatePhone($phone) {
    return preg_match('/^[0-9+\-\s()]+$/', $phone);
}

/**
 * Generate pagination
 */
function paginate($total, $per_page, $current_page, $url) {
    $total_pages = ceil($total / $per_page);
    
    if ($total_pages <= 1) {
        return '';
    }
    
    $html = '<div class="pagination">';
    
    // Previous button
    if ($current_page > 1) {
        $html .= '<a href="' . $url . '?page=' . ($current_page - 1) . '">&laquo; Previous</a>';
    }
    
    // Page numbers
    for ($i = 1; $i <= $total_pages; $i++) {
        if ($i == $current_page) {
            $html .= '<span class="active">' . $i . '</span>';
        } else {
            $html .= '<a href="' . $url . '?page=' . $i . '">' . $i . '</a>';
        }
    }
    
    // Next button
    if ($current_page < $total_pages) {
        $html .= '<a href="' . $url . '?page=' . ($current_page + 1) . '">Next &raquo;</a>';
    }
    
    $html .= '</div>';
    
    return $html;
}
?>
