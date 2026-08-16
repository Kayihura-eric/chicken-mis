<?php
/**
 * Sales Management Page
 * Record retail sales with payment tracking
 */

$page_title = 'Sales';
include '../includes/header.php';

$success = '';
$error = '';

// Handle delete sale
if (isset($_GET['delete_id'])) {
    $delete_id = (int)$_GET['delete_id'];
    
    // First delete related payments
    $deletePaymentsQuery = "DELETE FROM payments WHERE sale_id = ?";
    $stmt = mysqli_prepare($conn, $deletePaymentsQuery);
    mysqli_stmt_bind_param($stmt, "i", $delete_id);
    mysqli_stmt_execute($stmt);
    
    // Then delete the sale
    $deleteSaleQuery = "DELETE FROM sales WHERE id = ?";
    $stmt = mysqli_prepare($conn, $deleteSaleQuery);
    mysqli_stmt_bind_param($stmt, "i", $delete_id);
    
    if (mysqli_stmt_execute($stmt)) {
        setFlashMessage('success', 'Sale deleted successfully!');
        header('Location: sales.php');
        exit();
    } else {
        $error = 'Failed to delete sale.';
    }
}

// Handle form submission for editing sale
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit_sale') {
    $sale_id = sanitize($_POST['sale_id'] ?? '');
    $customer_id = sanitize($_POST['customer_id'] ?? '');
    $sale_date = sanitize($_POST['sale_date'] ?? '');
    $quantity_kg = sanitize($_POST['quantity_kg'] ?? '');
    $price_per_kg = sanitize($_POST['price_per_kg'] ?? '');
    $amount_paid = sanitize($_POST['amount_paid'] ?? '0');
    $payment_method = sanitize($_POST['payment_method'] ?? 'cash');
    $notes = sanitize($_POST['notes'] ?? '');
    
    // Validate inputs
    $errors = validateRequired([
        'customer' => $customer_id,
        'sale_date' => $sale_date,
        'quantity_kg' => $quantity_kg,
        'price_per_kg' => $price_per_kg
    ]);
    
    if (empty($errors)) {
        // Calculate amounts
        $total_amount = $quantity_kg * $price_per_kg;
        $amount_remaining = $total_amount - $amount_paid;
        
        // Determine payment status
        if ($amount_paid >= $total_amount) {
            $payment_status = 'paid';
            $amount_remaining = 0;
        } elseif ($amount_paid > 0) {
            $payment_status = 'partial';
        } else {
            $payment_status = 'unpaid';
        }
        
        // Update sale record
        $query = "UPDATE sales SET customer_id = ?, sale_date = ?, quantity_kg = ?, price_per_kg = ?, 
                  total_amount = ?, amount_paid = ?, amount_remaining = ?, payment_method = ?, 
                  payment_status = ?, notes = ? WHERE id = ?";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "isdddddsssi", $customer_id, $sale_date, $quantity_kg, $price_per_kg, 
                              $total_amount, $amount_paid, $amount_remaining, $payment_method, $payment_status, $notes, $sale_id);
        
        if (mysqli_stmt_execute($stmt)) {
            setFlashMessage('success', 'Sale updated successfully!');
            header('Location: sales.php');
            exit();
        } else {
            $error = 'Failed to update sale. Please try again.';
        }
    } else {
        $error = implode('<br>', $errors);
    }
}

// Handle form submission for adding new sale
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_sale') {
    $customer_id = sanitize($_POST['customer_id'] ?? '');
    $sale_date = sanitize($_POST['sale_date'] ?? '');
    $quantity_kg = sanitize($_POST['quantity_kg'] ?? '');
    $price_per_kg = sanitize($_POST['price_per_kg'] ?? '');
    $amount_paid = sanitize($_POST['amount_paid'] ?? '0');
    $payment_method = sanitize($_POST['payment_method'] ?? 'cash');
    $notes = sanitize($_POST['notes'] ?? '');
    
    // Validate inputs
    $errors = validateRequired([
        'customer' => $customer_id,
        'sale_date' => $sale_date,
        'quantity_kg' => $quantity_kg,
        'price_per_kg' => $price_per_kg
    ]);
    
    if (empty($errors)) {
        // Calculate amounts
        $total_amount = $quantity_kg * $price_per_kg;
        $amount_remaining = $total_amount - $amount_paid;
        
        // Determine payment status
        if ($amount_paid >= $total_amount) {
            $payment_status = 'paid';
            $amount_remaining = 0;
        } elseif ($amount_paid > 0) {
            $payment_status = 'partial';
        } else {
            $payment_status = 'unpaid';
        }
        
        $user_id = getCurrentUserId();
        
        // Insert sale record
        $query = "INSERT INTO sales (customer_id, sale_date, quantity_kg, price_per_kg, total_amount, 
                                    amount_paid, amount_remaining, payment_method, payment_status, notes, user_id) 
                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "isdddddsssi", $customer_id, $sale_date, $quantity_kg, $price_per_kg, 
                              $total_amount, $amount_paid, $amount_remaining, $payment_method, $payment_status, $notes, $user_id);
        
        if (mysqli_stmt_execute($stmt)) {
            // If payment was made, record it in payments table
            if ($amount_paid > 0) {
                $sale_id = mysqli_insert_id($conn);
                $paymentQuery = "INSERT INTO payments (sale_id, customer_id, payment_date, amount_paid, payment_method, user_id) 
                                VALUES (?, ?, ?, ?, ?, ?)";
                $paymentStmt = mysqli_prepare($conn, $paymentQuery);
                mysqli_stmt_bind_param($paymentStmt, "iisdsi", $sale_id, $customer_id, $sale_date, $amount_paid, $payment_method, $user_id);
                mysqli_stmt_execute($paymentStmt);
            }
            
            setFlashMessage('success', 'Sale recorded successfully!');
            header('Location: sales.php');
            exit();
        } else {
            $error = 'Failed to record sale. Please try again.';
        }
    } else {
        $error = implode('<br>', $errors);
    }
}

// Handle form submission for adding new customer
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_customer') {
    $customer_name = sanitize($_POST['customer_name'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $address = sanitize($_POST['address'] ?? '');
    $customer_notes = sanitize($_POST['customer_notes'] ?? '');
    
    if (empty($customer_name)) {
        $error = 'Customer name is required';
    } else {
        $query = "INSERT INTO customers (customer_name, phone, address, notes) VALUES (?, ?, ?, ?)";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "ssss", $customer_name, $phone, $address, $customer_notes);
        
        if (mysqli_stmt_execute($stmt)) {
            setFlashMessage('success', 'Customer added successfully!');
            header('Location: sales.php');
            exit();
        } else {
            $error = 'Failed to add customer. Please try again.';
        }
    }
}

// Get all customers for dropdown
$customersQuery = "SELECT * FROM customers ORDER BY customer_name ASC";
$customers = mysqli_query($conn, $customersQuery);

// Check if editing
$editSale = null;
if (isset($_GET['edit_id'])) {
    $edit_id = (int)$_GET['edit_id'];
    $editQuery = "SELECT * FROM sales WHERE id = ?";
    $stmt = mysqli_prepare($conn, $editQuery);
    mysqli_stmt_bind_param($stmt, "i", $edit_id);
    mysqli_stmt_execute($stmt);
    $editResult = mysqli_stmt_get_result($stmt);
    $editSale = mysqli_fetch_assoc($editResult);
}

// Get date filter (default to today)
$selected_date = isset($_GET['date']) ? $_GET['date'] : getCurrentDate();
$view_all = isset($_GET['view_all']) && $_GET['view_all'] === '1';

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 15;
$offset = ($page - 1) * $per_page;

// Build query based on filter
if ($view_all) {
    $countQuery = "SELECT COUNT(*) as total FROM sales";
    $salesQuery = "SELECT s.*, c.customer_name, c.phone 
                   FROM sales s 
                   JOIN customers c ON s.customer_id = c.id 
                   ORDER BY s.sale_date DESC, s.created_at DESC 
                   LIMIT $per_page OFFSET $offset";
    $totalsQuery = "SELECT 
                        SUM(quantity_kg) as total_kg,
                        SUM(total_amount) as total_amount,
                        SUM(amount_paid) as total_paid,
                        SUM(amount_remaining) as total_debt,
                        COUNT(*) as total_sales
                    FROM sales";
} else {
    $countQuery = "SELECT COUNT(*) as total FROM sales WHERE sale_date = '$selected_date'";
    $salesQuery = "SELECT s.*, c.customer_name, c.phone 
                   FROM sales s 
                   JOIN customers c ON s.customer_id = c.id 
                   WHERE s.sale_date = '$selected_date'
                   ORDER BY s.created_at DESC 
                   LIMIT $per_page OFFSET $offset";
    $totalsQuery = "SELECT 
                        SUM(quantity_kg) as total_kg,
                        SUM(total_amount) as total_amount,
                        SUM(amount_paid) as total_paid,
                        SUM(amount_remaining) as total_debt,
                        COUNT(*) as total_sales
                    FROM sales 
                    WHERE sale_date = '$selected_date'";
}

// Get total count
$countResult = mysqli_query($conn, $countQuery);
$totalRecords = mysqli_fetch_assoc($countResult)['total'];

// Get sales with customer info
$sales = mysqli_query($conn, $salesQuery);

// Calculate totals
$totals = mysqli_fetch_assoc(mysqli_query($conn, $totalsQuery));
?>

<style>
.page-header {
    background: white;
    padding: 20px 25px;
    border-radius: 10px;
    margin-bottom: 25px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.page-header h1 {
    font-size: 24px;
    color: #1e3a8a;
    margin: 0;
}

.stats-row {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin-bottom: 25px;
}

.stat-box {
    background: white;
    padding: 20px;
    border-radius: 10px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    text-align: center;
}

.stat-box .icon {
    font-size: 32px;
    margin-bottom: 10px;
}

.stat-box .label {
    font-size: 13px;
    color: #64748b;
    margin-bottom: 8px;
    font-weight: 600;
}

.stat-box .value {
    font-size: 24px;
    font-weight: 700;
    color: #1e293b;
}

.form-card {
    background: white;
    padding: 25px;
    border-radius: 10px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    margin-bottom: 20px;
}

.form-card h3 {
    font-size: 18px;
    color: #1e293b;
    margin: 0 0 20px 0;
}

.customer-form-card {
    background: #f0fdf4;
    border: 2px solid #10b981;
    padding: 25px;
    border-radius: 10px;
    margin-bottom: 20px;
}

.customer-form-card h3 {
    font-size: 18px;
    color: #10b981;
    margin: 0 0 20px 0;
}

.list-card {
    background: white;
    border-radius: 10px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    overflow: hidden;
}

.list-card-header {
    padding: 20px 25px;
    border-bottom: 1px solid #e2e8f0;
    background: #f8fafc;
}

.list-card-header h3 {
    font-size: 18px;
    color: #1e293b;
    margin: 0;
}

.empty-box {
    text-align: center;
    padding: 60px 20px;
    color: #94a3b8;
}

.empty-box i {
    font-size: 64px;
    margin-bottom: 15px;
    opacity: 0.3;
}

.action-btn {
    padding: 8px 12px;
    border-radius: 5px;
    text-decoration: none;
    font-size: 14px;
    display: inline-block;
    margin: 0 2px;
    transition: all 0.2s;
    border: none;
    cursor: pointer;
}

.action-btn.edit {
    background: #3b82f6;
    color: white;
}

.action-btn.edit:hover {
    background: #2563eb;
    transform: scale(1.05);
}

.action-btn.delete {
    background: #ef4444;
    color: white;
}

.action-btn.delete:hover {
    background: #dc2626;
    transform: scale(1.05);
}
</style>

<!-- Page Header -->
<div class="page-header">
    <h1><i class="fas fa-cash-register"></i> Sales Management</h1>
</div>

<!-- Statistics -->
<div class="stats-row">
    <div class="stat-box">
        <div class="icon" style="color: #3b82f6;"><i class="fas fa-list"></i></div>
        <div class="label">Total Sales</div>
        <div class="value"><?php echo number_format($totals['total_sales']); ?></div>
    </div>
    
    <div class="stat-box">
        <div class="icon" style="color: #10b981;"><i class="fas fa-weight"></i></div>
        <div class="label">Total Sold</div>
        <div class="value"><?php echo formatNumber($totals['total_kg']); ?> KG</div>
    </div>
    
    <div class="stat-box">
        <div class="icon" style="color: #f59e0b;"><i class="fas fa-money-bill-wave"></i></div>
        <div class="label">Total Revenue</div>
        <div class="value"><?php echo formatMoney($totals['total_amount']); ?></div>
    </div>
    
    <div class="stat-box">
        <div class="icon" style="color: #ef4444;"><i class="fas fa-exclamation-circle"></i></div>
        <div class="label">Outstanding Debt</div>
        <div class="value"><?php echo formatMoney($totals['total_debt']); ?></div>
    </div>
</div>

<!-- Add New Customer Form (Hidden by default) -->
<div class="customer-form-card" id="customerFormCard" style="display: none;">
    <h3><i class="fas fa-user-plus"></i> Add New Customer</h3>
    
    <?php if ($error && isset($_POST['action']) && $_POST['action'] === 'add_customer'): ?>
        <div class="alert alert-error"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <form method="POST" action="">
        <input type="hidden" name="action" value="add_customer">
        
        <div class="form-row">
            <div class="form-group">
                <label for="customer_name">Customer Name *</label>
                <input type="text" name="customer_name" id="customer_name" class="form-control" 
                       placeholder="Enter customer name" required>
            </div>
            
            <div class="form-group">
                <label for="phone">Phone</label>
                <input type="tel" name="phone" id="phone" class="form-control" 
                       placeholder="e.g., 0788123456">
            </div>
        </div>
        
        <div class="form-group">
            <label for="address">Address</label>
            <input type="text" name="address" id="address" class="form-control" 
                   placeholder="Customer address">
        </div>
        
        <div class="form-group">
            <label for="customer_notes">Notes</label>
            <textarea name="customer_notes" id="customer_notes" class="form-control" rows="2"
                      placeholder="Any notes about this customer..."></textarea>
        </div>
        
        <div style="display: flex; gap: 10px;">
            <button type="submit" class="btn btn-success">
                <i class="fas fa-check"></i> Add Customer
            </button>
            <button type="button" onclick="toggleCustomerForm()" class="btn btn-secondary">
                <i class="fas fa-times"></i> Cancel
            </button>
        </div>
    </form>
</div>

<!-- Record Sale Form -->
<div class="form-card">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
        <h3 style="margin: 0;"><i class="fas fa-plus-circle"></i> <?php echo $editSale ? 'Edit Sale' : 'Record New Sale'; ?></h3>
        <div style="background: linear-gradient(135deg, #10b981, #059669); color: white; padding: 10px 20px; border-radius: 8px; display: flex; align-items: center; gap: 10px;">
            <i class="fas fa-boxes" style="font-size: 20px;"></i>
            <div>
                <div style="font-size: 11px; opacity: 0.9;">Stock Available</div>
                <div style="font-size: 18px; font-weight: 700;"><?php echo formatNumber(getCurrentStock($conn)); ?> KG</div>
            </div>
        </div>
    </div>
    
    <?php if ($error && (isset($_POST['action']) && ($_POST['action'] === 'add_sale' || $_POST['action'] === 'edit_sale'))): ?>
        <div class="alert alert-error"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <?php if ($editSale): ?>
        <div class="alert alert-info">
            <i class="fas fa-info-circle"></i> You are editing a sale. <a href="sales.php" style="color: #1e3a8a; font-weight: 600; text-decoration: underline;">Cancel editing</a>
        </div>
    <?php endif; ?>
    
    <form method="POST" action="" id="saleForm">
        <input type="hidden" name="action" value="<?php echo $editSale ? 'edit_sale' : 'add_sale'; ?>">
        <?php if ($editSale): ?>
            <input type="hidden" name="sale_id" value="<?php echo $editSale['id']; ?>">
        <?php endif; ?>
        
        <div class="form-row">
            <div class="form-group">
                <label for="customer_id">Customer *</label>
                <select name="customer_id" id="customer_id" class="form-control" required>
                    <option value="">Select Customer</option>
                    <?php 
                    mysqli_data_seek($customers, 0);
                    while ($customer = mysqli_fetch_assoc($customers)): 
                    ?>
                        <option value="<?php echo $customer['id']; ?>" <?php echo ($editSale && $editSale['customer_id'] == $customer['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($customer['customer_name']); ?>
                            <?php if ($customer['phone']): ?>
                                - <?php echo htmlspecialchars($customer['phone']); ?>
                            <?php endif; ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label for="sale_date">Sale Date *</label>
                <input type="date" name="sale_date" id="sale_date" class="form-control" 
                       value="<?php echo $editSale ? $editSale['sale_date'] : getCurrentDate(); ?>" required>
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label for="quantity_kg">Quantity (KG) *</label>
                <input type="number" name="quantity_kg" id="quantity_kg" class="form-control" 
                       step="0.01" min="0" placeholder="e.g., 50.00" 
                       value="<?php echo $editSale ? $editSale['quantity_kg'] : ''; ?>" required>
            </div>
            
            <div class="form-group">
                <label for="price_per_kg">Price per KG *</label>
                <input type="number" name="price_per_kg" id="price_per_kg" class="form-control" 
                       step="0.01" min="0" placeholder="e.g., 3000" 
                       value="<?php echo $editSale ? $editSale['price_per_kg'] : ''; ?>" required>
            </div>
            
            <div class="form-group">
                <label for="total_display">Total Amount</label>
                <input type="text" id="total_display" class="form-control" readonly 
                       style="background: #f1f5f9; font-weight: 700;" placeholder="Auto-calculated">
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label for="amount_paid">Amount Paid</label>
                <input type="number" name="amount_paid" id="amount_paid" class="form-control" 
                       step="0.01" min="0" 
                       value="<?php echo $editSale ? $editSale['amount_paid'] : '0'; ?>" 
                       placeholder="Amount paid now">
                <small class="text-muted">Enter 0 if no payment made</small>
            </div>
            
            <div class="form-group">
                <label for="payment_method">Payment Method</label>
                <select name="payment_method" id="payment_method" class="form-control">
                    <option value="cash" <?php echo ($editSale && $editSale['payment_method'] === 'cash') ? 'selected' : ''; ?>>Cash</option>
                    <option value="mobile_money" <?php echo ($editSale && $editSale['payment_method'] === 'mobile_money') ? 'selected' : ''; ?>>Mobile Money</option>
                    <option value="loan" <?php echo ($editSale && $editSale['payment_method'] === 'loan') ? 'selected' : ''; ?>>Loan</option>
                </select>
            </div>
            
            <div class="form-group">
                <label for="remaining_display">Amount Remaining</label>
                <input type="text" id="remaining_display" class="form-control" readonly 
                       style="background: #f1f5f9; font-weight: 700;" placeholder="Auto-calculated">
            </div>
        </div>
        
        <div class="form-group">
            <label for="notes">Notes (Optional)</label>
            <textarea name="notes" id="notes" class="form-control" rows="2"
                      placeholder="Any additional notes..."><?php echo $editSale ? htmlspecialchars($editSale['notes']) : ''; ?></textarea>
        </div>
        
        <div style="display: flex; gap: 10px;">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save"></i> <?php echo $editSale ? 'Update Sale' : 'Record Sale'; ?>
            </button>
            <?php if ($editSale): ?>
                <a href="sales.php" class="btn btn-secondary">
                    <i class="fas fa-times"></i> Cancel
                </a>
            <?php else: ?>
                <button type="reset" class="btn btn-secondary" onclick="clearCalculations()">
                    <i class="fas fa-redo"></i> Clear Form
                </button>
                <button type="button" onclick="toggleCustomerForm()" class="btn btn-success">
                    <i class="fas fa-user-plus"></i> Add New Customer
                </button>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- Sales List -->
<div class="list-card">
    <div class="list-card-header">
        <h3>
            <i class="fas fa-history"></i> 
            <?php 
            if ($view_all) {
                echo 'All Sales';
            } elseif ($selected_date === getCurrentDate()) {
                echo 'Today\'s Sales';
            } else {
                echo 'Sales on ' . formatDate($selected_date);
            }
            ?>
        </h3>
        <div style="display: flex; gap: 10px; align-items: center;">
            <?php if (!$view_all): ?>
                <input type="date" value="<?php echo $selected_date; ?>" 
                       onchange="window.location.href='sales.php?date=' + this.value" 
                       class="form-control" style="width: 160px; padding: 8px;">
                <a href="sales.php?view_all=1" class="btn btn-secondary" style="white-space: nowrap;">
                    <i class="fas fa-list"></i> View All
                </a>
            <?php else: ?>
                <a href="sales.php" class="btn btn-primary" style="white-space: nowrap;">
                    <i class="fas fa-calendar-day"></i> Today's View
                </a>
            <?php endif; ?>
        </div>
    </div>
    
    <?php if (mysqli_num_rows($sales) > 0): ?>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Customer</th>
                    <th>Contact</th>
                    <th>Quantity</th>
                    <th>Price/KG</th>
                    <th>Total</th>
                    <th>Paid</th>
                    <th>Remaining</th>
                    <th>Payment Method</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($sale = mysqli_fetch_assoc($sales)): ?>
                <tr>
                    <td><?php echo formatDate($sale['sale_date']); ?></td>
                    <td><strong><?php echo htmlspecialchars($sale['customer_name']); ?></strong></td>
                    <td><?php echo $sale['phone'] ? htmlspecialchars($sale['phone']) : '-'; ?></td>
                    <td><?php echo formatNumber($sale['quantity_kg']); ?> KG</td>
                    <td><?php echo formatMoney($sale['price_per_kg']); ?></td>
                    <td><strong><?php echo formatMoney($sale['total_amount']); ?></strong></td>
                    <td style="color: #10b981;"><?php echo formatMoney($sale['amount_paid']); ?></td>
                    <td style="color: #ef4444;">
                        <?php echo $sale['amount_remaining'] > 0 ? formatMoney($sale['amount_remaining']) : '-'; ?>
                    </td>
                    <td>
                        <?php 
                        if ($sale['payment_method'] === 'mobile_money') {
                            echo '<i class="fas fa-mobile-alt" style="color: #3b82f6;"></i> Mobile Money';
                        } elseif ($sale['payment_method'] === 'loan') {
                            echo '<i class="fas fa-hand-holding-usd" style="color: #f59e0b;"></i> Loan';
                        } else {
                            echo '<i class="fas fa-money-bill-wave" style="color: #10b981;"></i> Cash';
                        }
                        ?>
                    </td>
                    <td>
                        <?php if ($sale['payment_status'] === 'paid'): ?>
                            <span class="badge badge-success">Paid</span>
                        <?php elseif ($sale['payment_status'] === 'partial'): ?>
                            <span class="badge badge-warning">Partial</span>
                        <?php else: ?>
                            <span class="badge badge-danger">Unpaid</span>
                        <?php endif; ?>
                    </td>
                    <td style="white-space: nowrap;">
                        <a href="sales.php?edit_id=<?php echo $sale['id']; ?>" class="action-btn edit" title="Edit">
                            <i class="fas fa-edit"></i>
                        </a>
                        <a href="sales.php?delete_id=<?php echo $sale['id']; ?>" 
                           class="action-btn delete" 
                           title="Delete"
                           onclick="return confirm('Are you sure you want to delete this sale?');">
                            <i class="fas fa-trash"></i>
                        </a>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    
    <?php echo paginate($totalRecords, $per_page, $page, 'sales.php'); ?>
    
    <?php else: ?>
    <div class="empty-box">
        <i class="fas fa-inbox"></i>
        <h3>No Sales Yet</h3>
        <p>Start by recording your first sale above.</p>
    </div>
    <?php endif; ?>
</div>

<script>
// Toggle customer form visibility
function toggleCustomerForm() {
    const form = document.getElementById('customerFormCard');
    const isHidden = form.style.display === 'none';
    form.style.display = isHidden ? 'block' : 'none';
    
    // Scroll to form if showing
    if (isHidden) {
        form.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
}

// Auto-calculate amounts
document.getElementById('quantity_kg').addEventListener('input', calculateAmounts);
document.getElementById('price_per_kg').addEventListener('input', calculateAmounts);
document.getElementById('amount_paid').addEventListener('input', calculateAmounts);

function calculateAmounts() {
    const quantity = parseFloat(document.getElementById('quantity_kg').value) || 0;
    const price = parseFloat(document.getElementById('price_per_kg').value) || 0;
    const paid = parseFloat(document.getElementById('amount_paid').value) || 0;
    
    const total = quantity * price;
    const remaining = Math.max(0, total - paid);
    
    document.getElementById('total_display').value = total > 0 ? total.toFixed(2) + ' RWF' : '';
    document.getElementById('remaining_display').value = total > 0 ? remaining.toFixed(2) + ' RWF' : '';
}

function clearCalculations() {
    setTimeout(() => {
        document.getElementById('total_display').value = '';
        document.getElementById('remaining_display').value = '';
    }, 10);
}

// Calculate amounts on page load if editing
window.addEventListener('DOMContentLoaded', function() {
    calculateAmounts();
});
</script>

<?php include '../includes/footer.php'; ?>
