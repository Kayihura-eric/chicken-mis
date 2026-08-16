<?php
/**
 * Debtors Management Page
 * Track and manage customer debts and payments
 */

$page_title = 'Debtors';
include '../includes/header.php';

$success = '';
$error = '';

// Handle payment submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'record_payment') {
    $sale_id = sanitize($_POST['sale_id'] ?? '');
    $customer_id = sanitize($_POST['customer_id'] ?? '');
    $payment_date = sanitize($_POST['payment_date'] ?? '');
    $amount_paid = sanitize($_POST['amount_paid'] ?? '');
    $payment_method = sanitize($_POST['payment_method'] ?? 'cash');
    $notes = sanitize($_POST['notes'] ?? '');
    
    // Validate inputs
    $errors = validateRequired([
        'sale_id' => $sale_id,
        'payment_date' => $payment_date,
        'amount_paid' => $amount_paid
    ]);
    
    if (empty($errors) && $amount_paid > 0) {
        // Get current sale details
        $saleQuery = "SELECT amount_remaining FROM sales WHERE id = ?";
        $stmt = mysqli_prepare($conn, $saleQuery);
        mysqli_stmt_bind_param($stmt, "i", $sale_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $sale = mysqli_fetch_assoc($result);
        
        if ($sale && $amount_paid <= $sale['amount_remaining']) {
            $user_id = getCurrentUserId();
            
            // Record payment
            $paymentQuery = "INSERT INTO payments (sale_id, customer_id, payment_date, amount_paid, payment_method, notes, user_id) 
                            VALUES (?, ?, ?, ?, ?, ?, ?)";
            $paymentStmt = mysqli_prepare($conn, $paymentQuery);
            mysqli_stmt_bind_param($paymentStmt, "iisdssi", $sale_id, $customer_id, $payment_date, $amount_paid, $payment_method, $notes, $user_id);
            
            if (mysqli_stmt_execute($paymentStmt)) {
                // Update sale record
                $new_amount_paid = $amount_paid;
                $new_remaining = $sale['amount_remaining'] - $amount_paid;
                
                // Determine new payment status
                if ($new_remaining <= 0) {
                    $new_status = 'paid';
                    $new_remaining = 0;
                } else {
                    $new_status = 'partial';
                }
                
                $updateQuery = "UPDATE sales 
                               SET amount_paid = amount_paid + ?, 
                                   amount_remaining = ?, 
                                   payment_status = ? 
                               WHERE id = ?";
                $updateStmt = mysqli_prepare($conn, $updateQuery);
                mysqli_stmt_bind_param($updateStmt, "ddsi", $new_amount_paid, $new_remaining, $new_status, $sale_id);
                mysqli_stmt_execute($updateStmt);
                
                setFlashMessage('success', 'Payment recorded successfully!');
                header('Location: debtors.php?customer_id=' . $customer_id);
                exit();
            } else {
                $error = 'Failed to record payment. Please try again.';
            }
        } else {
            $error = 'Invalid payment amount or sale not found.';
        }
    } else {
        $error = empty($errors) ? 'Payment amount must be greater than zero' : implode('<br>', $errors);
    }
}

// Get all debtors (customers with outstanding debts)
$debtorsQuery = "SELECT 
                    c.id as customer_id,
                    c.customer_name,
                    c.phone,
                    c.address,
                    SUM(s.amount_remaining) as total_debt,
                    COUNT(s.id) as unpaid_sales_count,
                    MAX(s.sale_date) as last_sale_date,
                    MIN(s.sale_date) as first_debt_date
                 FROM customers c
                 JOIN sales s ON c.id = s.customer_id
                 WHERE s.payment_status IN ('unpaid', 'partial')
                 GROUP BY c.id, c.customer_name, c.phone, c.address
                 ORDER BY total_debt DESC";
$debtors = mysqli_query($conn, $debtorsQuery);

// Get detailed sales for selected customer (if any)
$selected_customer_id = isset($_GET['customer_id']) ? (int)$_GET['customer_id'] : null;
$customer_sales = null;
$customer_info = null;

if ($selected_customer_id) {
    // Get customer info
    $customerQuery = "SELECT * FROM customers WHERE id = ?";
    $stmt = mysqli_prepare($conn, $customerQuery);
    mysqli_stmt_bind_param($stmt, "i", $selected_customer_id);
    mysqli_stmt_execute($stmt);
    $customer_info = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    
    // Get unpaid/partial sales for this customer
    $salesQuery = "SELECT * FROM sales 
                   WHERE customer_id = ? AND payment_status IN ('unpaid', 'partial')
                   ORDER BY sale_date DESC";
    $stmt = mysqli_prepare($conn, $salesQuery);
    mysqli_stmt_bind_param($stmt, "i", $selected_customer_id);
    mysqli_stmt_execute($stmt);
    $customer_sales = mysqli_stmt_get_result($stmt);
    
    // Get payment history for this customer
    $paymentHistoryQuery = "SELECT p.*, s.sale_date 
                           FROM payments p
                           JOIN sales s ON p.sale_id = s.id
                           WHERE p.customer_id = ?
                           ORDER BY p.payment_date DESC
                           LIMIT 10";
    $stmt = mysqli_prepare($conn, $paymentHistoryQuery);
    mysqli_stmt_bind_param($stmt, "i", $selected_customer_id);
    mysqli_stmt_execute($stmt);
    $payment_history = mysqli_stmt_get_result($stmt);
}

// Calculate summary statistics
$summaryQuery = "SELECT 
                    COUNT(DISTINCT customer_id) as total_debtors,
                    SUM(amount_remaining) as total_debt,
                    COUNT(*) as total_unpaid_sales
                 FROM sales 
                 WHERE payment_status IN ('unpaid', 'partial')";
$summary = mysqli_fetch_assoc(mysqli_query($conn, $summaryQuery));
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

.list-card {
    background: white;
    border-radius: 10px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    overflow: hidden;
    margin-bottom: 20px;
}

.list-card-header {
    padding: 20px 25px;
    border-bottom: 1px solid #e2e8f0;
    background: #f8fafc;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.list-card-header h3 {
    font-size: 18px;
    color: #1e293b;
    margin: 0;
}

.customer-info-card {
    background: #f0fdf4;
    padding: 20px;
    border-radius: 10px;
    margin-bottom: 20px;
    border: 2px solid #10b981;
}

.customer-info-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 15px;
}

.customer-info-item {
    color: #065f46;
}

.customer-info-item strong {
    display: block;
    margin-bottom: 5px;
    font-size: 12px;
    text-transform: uppercase;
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

.action-btn.view {
    background: #3b82f6;
    color: white;
}

.action-btn.view:hover {
    background: #2563eb;
    transform: scale(1.05);
}

.action-btn.pay {
    background: #10b981;
    color: white;
}

.action-btn.pay:hover {
    background: #059669;
    transform: scale(1.05);
}

/* Payment Modal */
#paymentModal {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0,0,0,0.5);
    z-index: 1000;
    padding: 20px;
    overflow-y: auto;
}

.modal-content {
    max-width: 600px;
    margin: 50px auto;
    background: white;
    border-radius: 10px;
    box-shadow: 0 10px 25px rgba(0,0,0,0.2);
}

.modal-header {
    padding: 20px 25px;
    border-bottom: 1px solid #e2e8f0;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.modal-header h2 {
    font-size: 20px;
    margin: 0;
}

.modal-close {
    background: none;
    border: none;
    font-size: 28px;
    cursor: pointer;
    color: #64748b;
    line-height: 1;
}

.modal-close:hover {
    color: #1e293b;
}

.modal-body {
    padding: 25px;
}
</style>

<!-- Page Header -->
<div class="page-header">
    <h1><i class="fas fa-file-invoice-dollar"></i> Debtors Management</h1>
</div>

<!-- Statistics -->
<div class="stats-row">
    <div class="stat-box">
        <div class="icon" style="color: #ef4444;"><i class="fas fa-users"></i></div>
        <div class="label">Total Debtors</div>
        <div class="value"><?php echo number_format($summary['total_debtors']); ?></div>
    </div>
    
    <div class="stat-box">
        <div class="icon" style="color: #f59e0b;"><i class="fas fa-file-invoice-dollar"></i></div>
        <div class="label">Outstanding Debt</div>
        <div class="value"><?php echo formatMoney($summary['total_debt']); ?></div>
    </div>
    
    <div class="stat-box">
        <div class="icon" style="color: #3b82f6;"><i class="fas fa-receipt"></i></div>
        <div class="label">Unpaid Sales</div>
        <div class="value"><?php echo number_format($summary['total_unpaid_sales']); ?></div>
    </div>
</div>

<?php if ($selected_customer_id && $customer_info): ?>
<!-- Customer Details View -->
<div class="customer-info-card">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
        <h3 style="margin: 0; color: #065f46; font-size: 20px;">
            <i class="fas fa-user"></i> <?php echo htmlspecialchars($customer_info['customer_name']); ?>
        </h3>
        <a href="debtors.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Back to All Debtors
        </a>
    </div>
    <div class="customer-info-grid">
        <div class="customer-info-item">
            <strong>Phone</strong>
            <?php echo htmlspecialchars($customer_info['phone'] ?: 'N/A'); ?>
        </div>
        <div class="customer-info-item">
            <strong>Address</strong>
            <?php echo htmlspecialchars($customer_info['address'] ?: 'N/A'); ?>
        </div>
    </div>
</div>

<!-- Outstanding Sales -->
<div class="list-card">
    <div class="list-card-header">
        <h3><i class="fas fa-exclamation-circle"></i> Outstanding Sales</h3>
    </div>
    
    <?php if (mysqli_num_rows($customer_sales) > 0): ?>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Sale Date</th>
                    <th>Quantity</th>
                    <th>Total</th>
                    <th>Paid</th>
                    <th>Remaining</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($sale = mysqli_fetch_assoc($customer_sales)): ?>
                <tr>
                    <td><?php echo formatDate($sale['sale_date']); ?></td>
                    <td><?php echo formatNumber($sale['quantity_kg']); ?> KG</td>
                    <td><?php echo formatMoney($sale['total_amount']); ?></td>
                    <td style="color: #10b981;"><?php echo formatMoney($sale['amount_paid']); ?></td>
                    <td style="color: #ef4444;"><strong><?php echo formatMoney($sale['amount_remaining']); ?></strong></td>
                    <td>
                        <?php if ($sale['payment_status'] === 'partial'): ?>
                            <span class="badge badge-warning">Partial</span>
                        <?php else: ?>
                            <span class="badge badge-danger">Unpaid</span>
                        <?php endif; ?>
                    </td>
                    <td style="white-space: nowrap;">
                        <button onclick="openPaymentModal(<?php echo $sale['id']; ?>, <?php echo $customer_info['id']; ?>, '<?php echo htmlspecialchars($customer_info['customer_name']); ?>', <?php echo $sale['amount_remaining']; ?>)" 
                                class="action-btn pay" title="Receive Payment">
                            <i class="fas fa-hand-holding-usd"></i> Receive Payment
                        </button>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
    <div class="empty-box">
        <i class="fas fa-check-circle"></i>
        <p>No outstanding sales</p>
    </div>
    <?php endif; ?>
</div>

<!-- Payment History -->
<?php if (isset($payment_history) && mysqli_num_rows($payment_history) > 0): ?>
<div class="list-card">
    <div class="list-card-header">
        <h3><i class="fas fa-history"></i> Recent Payment History</h3>
    </div>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Payment Date</th>
                    <th>Sale Date</th>
                    <th>Amount Paid</th>
                    <th>Payment Method</th>
                    <th>Notes</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($payment = mysqli_fetch_assoc($payment_history)): ?>
                <tr>
                    <td><?php echo formatDate($payment['payment_date']); ?></td>
                    <td><?php echo formatDate($payment['sale_date']); ?></td>
                    <td style="color: #10b981;"><strong><?php echo formatMoney($payment['amount_paid']); ?></strong></td>
                    <td>
                        <?php 
                        if ($payment['payment_method'] === 'mobile_money') {
                            echo '<i class="fas fa-mobile-alt"></i> Mobile Money';
                        } else {
                            echo '<i class="fas fa-money-bill-wave"></i> Cash';
                        }
                        ?>
                    </td>
                    <td><?php echo htmlspecialchars($payment['notes'] ?: '-'); ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php else: ?>
<!-- All Debtors List -->
<div class="list-card">
    <div class="list-card-header">
        <h3><i class="fas fa-list"></i> All Debtors</h3>
    </div>
    
    <?php if (mysqli_num_rows($debtors) > 0): ?>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Customer Name</th>
                    <th>Phone</th>
                    <th>Total Debt</th>
                    <th>Unpaid Sales</th>
                    <th>First Debt</th>
                    <th>Last Sale</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                mysqli_data_seek($debtors, 0);
                while ($debtor = mysqli_fetch_assoc($debtors)): 
                ?>
                <tr>
                    <td><strong><?php echo htmlspecialchars($debtor['customer_name']); ?></strong></td>
                    <td><?php echo htmlspecialchars($debtor['phone'] ?: '-'); ?></td>
                    <td style="color: #ef4444;"><strong><?php echo formatMoney($debtor['total_debt']); ?></strong></td>
                    <td><?php echo $debtor['unpaid_sales_count']; ?> sale(s)</td>
                    <td><?php echo formatDate($debtor['first_debt_date']); ?></td>
                    <td><?php echo formatDate($debtor['last_sale_date']); ?></td>
                    <td style="white-space: nowrap;">
                        <a href="?customer_id=<?php echo $debtor['customer_id']; ?>" class="action-btn view" title="View Details">
                            <i class="fas fa-eye"></i> View Details
                        </a>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
    <div class="empty-box">
        <i class="fas fa-check-circle"></i>
        <h3>No Outstanding Debts!</h3>
        <p>All customers have paid their bills.</p>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<!-- Payment Modal -->
<div id="paymentModal">
    <div class="modal-content">
        <div class="modal-header">
            <h2><i class="fas fa-hand-holding-usd"></i> Record Payment</h2>
            <button onclick="closePaymentModal()" class="modal-close">&times;</button>
        </div>
        
        <form method="POST" action="" class="modal-body">
            <input type="hidden" name="action" value="record_payment">
            <input type="hidden" name="sale_id" id="modal_sale_id">
            <input type="hidden" name="customer_id" id="modal_customer_id">
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <div class="form-group">
                <label>Customer</label>
                <input type="text" id="modal_customer_name" class="form-control" readonly style="background: #f1f5f9;">
            </div>
            
            <div class="form-group">
                <label>Outstanding Amount</label>
                <input type="text" id="modal_outstanding" class="form-control" readonly style="background: #f1f5f9; color: #ef4444; font-weight: 700;">
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="modal_payment_date">Payment Date *</label>
                    <input type="date" name="payment_date" id="modal_payment_date" class="form-control" 
                           value="<?php echo getCurrentDate(); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="modal_amount_paid">Amount Paid *</label>
                    <input type="number" name="amount_paid" id="modal_amount_paid" class="form-control" 
                           step="0.01" min="0" placeholder="Enter amount" required>
                </div>
            </div>
            
            <div class="form-group">
                <label for="modal_payment_method">Payment Method</label>
                <select name="payment_method" id="modal_payment_method" class="form-control">
                    <option value="cash">Cash</option>
                    <option value="mobile_money">Mobile Money</option>
                </select>
            </div>
            
            <div class="form-group">
                <label for="modal_notes">Notes (Optional)</label>
                <textarea name="notes" id="modal_notes" class="form-control" rows="2"
                          placeholder="Any additional notes..."></textarea>
            </div>
            
            <div style="display: flex; gap: 10px;">
                <button type="submit" class="btn btn-success">
                    <i class="fas fa-check"></i> Record Payment
                </button>
                <button type="button" onclick="closePaymentModal()" class="btn btn-secondary">
                    <i class="fas fa-times"></i> Cancel
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openPaymentModal(saleId, customerId, customerName, outstandingAmount) {
    document.getElementById('modal_sale_id').value = saleId;
    document.getElementById('modal_customer_id').value = customerId;
    document.getElementById('modal_customer_name').value = customerName;
    document.getElementById('modal_outstanding').value = outstandingAmount.toFixed(2) + ' RWF';
    document.getElementById('modal_amount_paid').value = '';
    document.getElementById('modal_amount_paid').max = outstandingAmount;
    document.getElementById('modal_notes').value = '';
    document.getElementById('paymentModal').style.display = 'block';
}

function closePaymentModal() {
    document.getElementById('paymentModal').style.display = 'none';
}

// Close modal when clicking outside
document.getElementById('paymentModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closePaymentModal();
    }
});
</script>

<?php include '../includes/footer.php'; ?>
