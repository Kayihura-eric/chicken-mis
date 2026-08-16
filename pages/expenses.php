<?php
/**
 * Expenses Management Page
 * Track daily expenses (transport, labor, etc.)
 */

$page_title = 'Expenses Management';
include '../includes/header.php';

$success = '';
$error = '';

// Handle form submission for adding new expense
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_expense') {
    $expense_date = sanitize($_POST['expense_date'] ?? '');
    $expense_type = sanitize($_POST['expense_type'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $amount = sanitize($_POST['amount'] ?? '');
    $payment_method = sanitize($_POST['payment_method'] ?? 'cash');
    
    // Validate inputs
    $errors = validateRequired([
        'expense_date' => $expense_date,
        'expense_type' => $expense_type,
        'amount' => $amount
    ]);
    
    if (empty($errors)) {
        $user_id = getCurrentUserId();
        
        // Insert expense record
        $query = "INSERT INTO expenses (expense_date, expense_type, description, amount, payment_method, user_id) 
                  VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "sssdsi", $expense_date, $expense_type, $description, $amount, $payment_method, $user_id);
        
        if (mysqli_stmt_execute($stmt)) {
            setFlashMessage('success', 'Expense recorded successfully!');
            header('Location: expenses.php');
            exit();
        } else {
            $error = 'Failed to record expense. Please try again.';
        }
    } else {
        $error = implode('<br>', $errors);
    }
}

// Handle delete request
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $delete_id = (int)$_GET['delete'];
    $deleteQuery = "DELETE FROM expenses WHERE id = ?";
    $stmt = mysqli_prepare($conn, $deleteQuery);
    mysqli_stmt_bind_param($stmt, "i", $delete_id);
    
    if (mysqli_stmt_execute($stmt)) {
        setFlashMessage('success', 'Expense deleted successfully!');
    } else {
        setFlashMessage('error', 'Failed to delete expense.');
    }
    header('Location: expenses.php');
    exit();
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
    $countQuery = "SELECT COUNT(*) as total FROM expenses";
    $expensesQuery = "SELECT * FROM expenses 
                      ORDER BY expense_date DESC, created_at DESC 
                      LIMIT $per_page OFFSET $offset";
    $totalsQuery = "SELECT 
                        SUM(amount) as total_amount,
                        COUNT(*) as total_expenses
                    FROM expenses";
    $expensesByTypeQuery = "SELECT 
                                expense_type,
                                SUM(amount) as total,
                                COUNT(*) as count
                            FROM expenses
                            GROUP BY expense_type
                            ORDER BY total DESC";
} else {
    $countQuery = "SELECT COUNT(*) as total FROM expenses WHERE expense_date = '$selected_date'";
    $expensesQuery = "SELECT * FROM expenses 
                      WHERE expense_date = '$selected_date'
                      ORDER BY created_at DESC 
                      LIMIT $per_page OFFSET $offset";
    $totalsQuery = "SELECT 
                        SUM(amount) as total_amount,
                        COUNT(*) as total_expenses
                    FROM expenses
                    WHERE expense_date = '$selected_date'";
    $expensesByTypeQuery = "SELECT 
                                expense_type,
                                SUM(amount) as total,
                                COUNT(*) as count
                            FROM expenses
                            WHERE expense_date = '$selected_date'
                            GROUP BY expense_type
                            ORDER BY total DESC";
}

// Get total count
$countResult = mysqli_query($conn, $countQuery);
$totalRecords = mysqli_fetch_assoc($countResult)['total'];

// Get expenses
$expenses = mysqli_query($conn, $expensesQuery);

// Calculate totals
$totals = mysqli_fetch_assoc(mysqli_query($conn, $totalsQuery));

// Get expenses by type
$expensesByType = mysqli_query($conn, $expensesByTypeQuery);

// Get today's expenses
$today = getCurrentDate();
$todayExpenses = getTotalExpenses($conn, $today);
?>

<!-- Statistics Cards -->
<div class="stats-grid">
    <div class="stat-card info">
        <div class="stat-header">
            <span class="stat-title">Total Expenses (Period)</span>
            <span class="stat-icon"><i class="fas fa-credit-card"></i></span>
        </div>
        <div class="stat-value"><?php echo number_format($totals['total_expenses']); ?></div>
        <div class="stat-subtitle">
            <?php 
            if ($view_all) {
                echo 'All time';
            } elseif ($selected_date === getCurrentDate()) {
                echo 'Today';
            } else {
                echo formatDate($selected_date);
            }
            ?>
        </div>
    </div>
    
    <div class="stat-card warning">
        <div class="stat-header">
            <span class="stat-title">Total Amount (Period)</span>
            <span class="stat-icon"><i class="fas fa-wallet"></i></span>
        </div>
        <div class="stat-value"><?php echo formatMoney($totals['total_amount']); ?></div>
        <div class="stat-subtitle">Total expenses amount</div>
    </div>
    
    <div class="stat-card danger">
        <div class="stat-header">
            <span class="stat-title">Today's Expenses</span>
            <span class="stat-icon">📊</span>
        </div>
        <div class="stat-value"><?php echo formatMoney($todayExpenses); ?></div>
        <div class="stat-subtitle"><?php echo formatDate($today); ?></div>
    </div>
</div>

<!-- Expenses by Type -->
<?php if (mysqli_num_rows($expensesByType) > 0): ?>
<div class="card">
    <div class="card-header">
        <h2 class="card-title">
            Expenses by Type 
            <?php 
            if ($view_all) {
                echo '(All Time)';
            } elseif ($selected_date === getCurrentDate()) {
                echo '(Today)';
            } else {
                echo '(' . formatDate($selected_date) . ')';
            }
            ?>
        </h2>
    </div>
    
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Expense Type</th>
                    <th>Number of Expenses</th>
                    <th>Total Amount</th>
                    <th>Percentage</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                mysqli_data_seek($expensesByType, 0);
                while ($type = mysqli_fetch_assoc($expensesByType)): 
                    $percentage = $totals['total_amount'] > 0 ? ($type['total'] / $totals['total_amount']) * 100 : 0;
                ?>
                <tr>
                    <td><strong><?php echo htmlspecialchars($type['expense_type']); ?></strong></td>
                    <td><?php echo $type['count']; ?> expense(s)</td>
                    <td><strong><?php echo formatMoney($type['total']); ?></strong></td>
                    <td>
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <div style="flex: 1; background: #e2e8f0; height: 8px; border-radius: 4px; overflow: hidden;">
                                <div style="background: #f59e0b; height: 100%; width: <?php echo $percentage; ?>%;"></div>
                            </div>
                            <span><?php echo number_format($percentage, 1); ?>%</span>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<!-- Add Expense Form -->
<div class="card">
    <div class="card-header">
        <h2 class="card-title">Record New Expense</h2>
    </div>
    
    <?php if ($error): ?>
        <div class="alert alert-error"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <form method="POST" action="">
        <input type="hidden" name="action" value="add_expense">
        
        <div class="form-row">
            <div class="form-group">
                <label for="expense_date">Expense Date *</label>
                <input type="date" name="expense_date" id="expense_date" class="form-control" 
                       value="<?php echo getCurrentDate(); ?>" required>
            </div>
            
            <div class="form-group">
                <label for="expense_type">Expense Type *</label>
                <input type="text" name="expense_type" id="expense_type" class="form-control" 
                       placeholder="e.g., Transport, Labor, Utilities" list="expense-types" required>
                <datalist id="expense-types">
                    <option value="Transport/Delivery">
                    <option value="Labor/Manpower">
                    <option value="Utilities">
                    <option value="Maintenance">
                    <option value="Packaging">
                    <option value="Marketing">
                    <option value="Other">
                </datalist>
            </div>
            
            <div class="form-group">
                <label for="amount">Amount *</label>
                <input type="number" name="amount" id="amount" class="form-control" 
                       step="0.01" min="0" placeholder="e.g., 5000" required>
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label for="payment_method">Payment Method</label>
                <select name="payment_method" id="payment_method" class="form-control">
                    <option value="cash">Cash</option>
                    <option value="mobile_money">Mobile Money</option>
                </select>
            </div>
            
            <div class="form-group" style="grid-column: span 2;">
                <label for="description">Description</label>
                <input type="text" name="description" id="description" class="form-control" 
                       placeholder="Brief description of the expense">
            </div>
        </div>
        
        <div class="btn-group">
            <button type="submit" class="btn btn-primary">Record Expense</button>
            <button type="reset" class="btn btn-secondary">Clear Form</button>
        </div>
    </form>
</div>

<!-- Expenses List -->
<div class="card">
    <div class="card-header" style="display: flex; justify-content: space-between; align-items: center;">
        <h2 class="card-title">
            <?php 
            if ($view_all) {
                echo 'All Expenses';
            } elseif ($selected_date === getCurrentDate()) {
                echo 'Today\'s Expenses';
            } else {
                echo 'Expenses on ' . formatDate($selected_date);
            }
            ?>
        </h2>
        <div style="display: flex; gap: 10px; align-items: center;">
            <?php if (!$view_all): ?>
                <input type="date" value="<?php echo $selected_date; ?>" 
                       onchange="window.location.href='expenses.php?date=' + this.value" 
                       class="form-control" style="width: 160px; padding: 8px;">
                <a href="expenses.php?view_all=1" class="btn btn-secondary" style="white-space: nowrap;">
                    <i class="fas fa-list"></i> View All
                </a>
            <?php else: ?>
                <a href="expenses.php" class="btn btn-primary" style="white-space: nowrap;">
                    <i class="fas fa-calendar-day"></i> Today's View
                </a>
            <?php endif; ?>
        </div>
    </div>
    
    <?php if (mysqli_num_rows($expenses) > 0): ?>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Expense Type</th>
                    <th>Description</th>
                    <th>Amount</th>
                    <th>Payment Method</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($expense = mysqli_fetch_assoc($expenses)): ?>
                <tr>
                    <td><?php echo formatDate($expense['expense_date']); ?></td>
                    <td><strong><?php echo htmlspecialchars($expense['expense_type']); ?></strong></td>
                    <td><?php echo htmlspecialchars($expense['description'] ?: '-'); ?></td>
                    <td><strong><?php echo formatMoney($expense['amount']); ?></strong></td>
                    <td>
                        <?php 
                        if ($expense['payment_method'] === 'mobile_money') {
                            echo '<i class="fas fa-mobile-alt"></i> Mobile Money';
                        } elseif ($expense['payment_method'] === 'loan') {
                            echo '<i class="fas fa-hand-holding-usd"></i> Loan';
                        } else {
                            echo '<i class="fas fa-money-bill-wave"></i> Cash';
                        }
                        ?>
                    </td>
                    <td>
                        <a href="?delete=<?php echo $expense['id']; ?>" 
                           onclick="return confirm('Are you sure you want to delete this expense?')"
                           class="btn btn-danger btn-sm">
                            Delete
                        </a>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    
    <?php 
    // Build pagination URL with filters
    $filter_params = $view_all ? "view_all=1" : "date=$selected_date";
    echo paginate($totalRecords, $per_page, $page, "expenses.php?$filter_params");
    ?>
    
    <?php else: ?>
    <div class="empty-state">
        <div class="icon"><i class="fas fa-credit-card"></i></div>
        <h3>No Expenses Found</h3>
        <p>No expenses recorded for the selected period.</p>
    </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
