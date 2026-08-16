<?php
/**
 * Reports Page
 * Generate daily and monthly editable reports
 */

$page_title = 'Reports';
include '../includes/header.php';

$success = '';
$error = '';

// Determine report type and date
$report_type = isset($_GET['type']) ? sanitize($_GET['type']) : 'daily';
$selected_date = isset($_GET['date']) ? sanitize($_GET['date']) : getCurrentDate();
$selected_month = isset($_GET['month']) ? sanitize($_GET['month']) : date('Y-m');

// Handle notes update for daily report
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_notes') {
    $report_date = sanitize($_POST['report_date'] ?? '');
    $notes = sanitize($_POST['notes'] ?? '');
    
    if (!empty($report_date)) {
        // Check if report exists
        $checkQuery = "SELECT id FROM daily_reports WHERE report_date = ?";
        $stmt = mysqli_prepare($conn, $checkQuery);
        mysqli_stmt_bind_param($stmt, "s", $report_date);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        if ($row = mysqli_fetch_assoc($result)) {
            // Update existing
            $updateQuery = "UPDATE daily_reports SET notes = ?, is_edited = TRUE WHERE id = ?";
            $stmt = mysqli_prepare($conn, $updateQuery);
            mysqli_stmt_bind_param($stmt, "si", $notes, $row['id']);
        } else {
            // Create new with notes
            $insertQuery = "INSERT INTO daily_reports (report_date, notes, is_edited) VALUES (?, ?, TRUE)";
            $stmt = mysqli_prepare($conn, $insertQuery);
            mysqli_stmt_bind_param($stmt, "ss", $report_date, $notes);
        }
        
        if (mysqli_stmt_execute($stmt)) {
            setFlashMessage('success', 'Report notes updated successfully!');
            header("Location: reports.php?type=$report_type&date=$report_date");
            exit();
        } else {
            $error = 'Failed to update notes.';
        }
    }
}

// Generate Daily Report
if ($report_type === 'daily') {
    // Get or create daily report
    $reportQuery = "SELECT * FROM daily_reports WHERE report_date = ?";
    $stmt = mysqli_prepare($conn, $reportQuery);
    mysqli_stmt_bind_param($stmt, "s", $selected_date);
    mysqli_stmt_execute($stmt);
    $dailyReport = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    
    // Calculate today's data
    $purchases = getTotalPurchases($conn, $selected_date);
    $sales = getTotalSales($conn, $selected_date);
    $expenses = getTotalExpenses($conn, $selected_date);
    
    // Get ONLY debt payments (exclude initial payment made at sale creation time)
    // We identify initial payments by checking if payment created_at matches sale created_at (within 1 minute)
    $debtPaymentsQuery = "SELECT COALESCE(SUM(p.amount_paid), 0) as total 
                          FROM payments p 
                          JOIN sales s ON p.sale_id = s.id 
                          WHERE p.payment_date = ? 
                          AND TIMESTAMPDIFF(SECOND, s.created_at, p.created_at) > 60";
    $stmt = mysqli_prepare($conn, $debtPaymentsQuery);
    mysqli_stmt_bind_param($stmt, "s", $selected_date);
    mysqli_stmt_execute($stmt);
    $payments = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'];
    
    $purchasedStock = getTotalPurchasedStock($conn, $selected_date);
    $soldStock = getTotalSoldStock($conn, $selected_date);
    
    // Get water loss for the day (both KG and money)
    $waterLossQuery = "SELECT COALESCE(water_loss, 0) as water_loss, 
                              COALESCE(amount_lost, 0) as amount_lost 
                       FROM inventory WHERE date = ?";
    $stmt = mysqli_prepare($conn, $waterLossQuery);
    mysqli_stmt_bind_param($stmt, "s", $selected_date);
    mysqli_stmt_execute($stmt);
    $waterLossResult = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    $waterLoss = $waterLossResult ? $waterLossResult['water_loss'] : 0;
    $waterLossAmount = $waterLossResult ? $waterLossResult['amount_lost'] : 0;
    
    // Calculate closing stock
    $closingStock = getCurrentStock($conn);
    
    // Calculate all sales for the day (total value including credit)
    $totalSalesQuery = "SELECT COALESCE(SUM(total_amount), 0) as total, 
                               COALESCE(SUM(amount_paid), 0) as paid,
                               COALESCE(SUM(amount_remaining), 0) as credit
                        FROM sales WHERE sale_date = ?";
    $stmt = mysqli_prepare($conn, $totalSalesQuery);
    mysqli_stmt_bind_param($stmt, "s", $selected_date);
    mysqli_stmt_execute($stmt);
    $salesBreakdown = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    
    $totalSalesValue = $salesBreakdown['total'];
    $salesPaidToday = $salesBreakdown['paid'];
    $salesOnCredit = $salesBreakdown['credit'];
    
    // Calculate cash flow
    $cashIn = $salesPaidToday + $payments;
    $cashOut = $purchases + $expenses;
    $netCashFlow = $cashIn - $cashOut;
    
    // Calculate profit/loss
    $profitLoss = $sales - ($purchases + $expenses + $waterLossAmount);
    
    // Get detailed transactions
    $purchasesList = mysqli_query($conn, "SELECT p.*, s.supplier_name FROM purchases p JOIN suppliers s ON p.supplier_id = s.id WHERE p.purchase_date = '$selected_date' ORDER BY p.created_at DESC");
    $salesList = mysqli_query($conn, "SELECT s.*, c.customer_name FROM sales s JOIN customers c ON s.customer_id = c.id WHERE s.sale_date = '$selected_date' ORDER BY s.created_at DESC");
    $expensesList = mysqli_query($conn, "SELECT * FROM expenses WHERE expense_date = '$selected_date' ORDER BY created_at DESC");
    // Get debt payments (exclude initial payment made at sale time - identified by created_at timestamp)
    $paymentsList = mysqli_query($conn, "SELECT p.*, c.customer_name, s.sale_date FROM payments p JOIN customers c ON p.customer_id = c.id JOIN sales s ON p.sale_id = s.id WHERE p.payment_date = '$selected_date' AND TIMESTAMPDIFF(SECOND, s.created_at, p.created_at) > 60 ORDER BY p.created_at DESC");
}

// Generate Monthly Report
if ($report_type === 'monthly') {
    $year = date('Y', strtotime($selected_month));
    $month = date('m', strtotime($selected_month));
    $monthStart = "$year-$month-01";
    $monthEnd = date('Y-m-t', strtotime($monthStart));
    
    // Get monthly totals
    $monthlyPurchasesQuery = "SELECT COALESCE(SUM(total_amount), 0) as total, COALESCE(SUM(quantity_kg), 0) as quantity FROM purchases WHERE purchase_date BETWEEN ? AND ?";
    $stmt = mysqli_prepare($conn, $monthlyPurchasesQuery);
    mysqli_stmt_bind_param($stmt, "ss", $monthStart, $monthEnd);
    mysqli_stmt_execute($stmt);
    $monthlyPurchases = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    
    $monthlySalesQuery = "SELECT COALESCE(SUM(total_amount), 0) as total, COALESCE(SUM(quantity_kg), 0) as quantity, COALESCE(SUM(amount_paid), 0) as paid, COALESCE(SUM(amount_remaining), 0) as remaining FROM sales WHERE sale_date BETWEEN ? AND ?";
    $stmt = mysqli_prepare($conn, $monthlySalesQuery);
    mysqli_stmt_bind_param($stmt, "ss", $monthStart, $monthEnd);
    mysqli_stmt_execute($stmt);
    $monthlySales = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    
    $monthlyExpensesQuery = "SELECT COALESCE(SUM(amount), 0) as total FROM expenses WHERE expense_date BETWEEN ? AND ?";
    $stmt = mysqli_prepare($conn, $monthlyExpensesQuery);
    mysqli_stmt_bind_param($stmt, "ss", $monthStart, $monthEnd);
    mysqli_stmt_execute($stmt);
    $monthlyExpenses = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'];
    
    // Get debt payments for the month (exclude initial payments made at sale time)
    $monthlyPaymentsQuery = "SELECT COALESCE(SUM(p.amount_paid), 0) as total 
                             FROM payments p 
                             JOIN sales s ON p.sale_id = s.id 
                             WHERE p.payment_date BETWEEN ? AND ? 
                             AND TIMESTAMPDIFF(SECOND, s.created_at, p.created_at) > 60";
    $stmt = mysqli_prepare($conn, $monthlyPaymentsQuery);
    mysqli_stmt_bind_param($stmt, "ss", $monthStart, $monthEnd);
    mysqli_stmt_execute($stmt);
    $monthlyPayments = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'];
    
    // Get water loss for the month
    $monthlyWaterLossQuery = "SELECT COALESCE(SUM(amount_lost), 0) as total 
                              FROM inventory 
                              WHERE date BETWEEN ? AND ?";
    $stmt = mysqli_prepare($conn, $monthlyWaterLossQuery);
    mysqli_stmt_bind_param($stmt, "ss", $monthStart, $monthEnd);
    mysqli_stmt_execute($stmt);
    $monthlyWaterLoss = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'];
    
    // Calculate monthly profit correctly:
    // Sales Paid already includes all payments (initial + debt payments received)
    // So we DON'T add monthlyPayments separately to avoid double counting
    $monthlyProfit = $monthlySales['paid'] - ($monthlyPurchases['total'] + $monthlyExpenses + $monthlyWaterLoss);
    
    // Get daily breakdown
    $dailyBreakdownQuery = "SELECT 
                                DATE(p.purchase_date) as date,
                                COALESCE(SUM(p.total_amount), 0) as purchases,
                                COALESCE((SELECT SUM(s.amount_paid) FROM sales s WHERE DATE(s.sale_date) = DATE(p.purchase_date) AND s.sale_date BETWEEN ? AND ?), 0) as sales_paid,
                                COALESCE((SELECT SUM(e.amount) FROM expenses e WHERE DATE(e.expense_date) = DATE(p.purchase_date) AND e.expense_date BETWEEN ? AND ?), 0) as expenses,
                                COALESCE((SELECT SUM(i.amount_lost) FROM inventory i WHERE i.date = DATE(p.purchase_date) AND i.date BETWEEN ? AND ?), 0) as water_loss
                            FROM purchases p
                            WHERE p.purchase_date BETWEEN ? AND ?
                            GROUP BY DATE(p.purchase_date)
                            ORDER BY date DESC";
    $stmt = mysqli_prepare($conn, $dailyBreakdownQuery);
    mysqli_stmt_bind_param($stmt, "ssssssss", $monthStart, $monthEnd, $monthStart, $monthEnd, $monthStart, $monthEnd, $monthStart, $monthEnd);
    mysqli_stmt_execute($stmt);
    $dailyBreakdown = mysqli_stmt_get_result($stmt);
}
?>

<!-- Report Type Selector -->
<div class="card">
    <div class="card-header">
        <h2 class="card-title">Generate Report</h2>
    </div>
    
    <div style="padding: 20px; display: flex; gap: 20px; flex-wrap: wrap; align-items: flex-end;">
        <div>
            <label><strong>Report Type:</strong></label><br>
            <div style="display: flex; gap: 10px; margin-top: 8px;">
                <a href="?type=daily&date=<?php echo $selected_date; ?>" 
                   class="btn <?php echo $report_type === 'daily' ? 'btn-primary' : 'btn-secondary'; ?>">
                    Daily Report
                </a>
                <a href="?type=monthly&month=<?php echo $selected_month; ?>" 
                   class="btn <?php echo $report_type === 'monthly' ? 'btn-primary' : 'btn-secondary'; ?>">
                    Monthly Report
                </a>
            </div>
        </div>
        
        <?php if ($report_type === 'daily'): ?>
        <form method="GET" action="" style="display: flex; gap: 10px; align-items: flex-end;">
            <input type="hidden" name="type" value="daily">
            <div>
                <label for="date"><strong>Select Date:</strong></label>
                <input type="date" name="date" id="date" class="form-control" value="<?php echo $selected_date; ?>">
            </div>
            <button type="submit" class="btn btn-primary">Load Report</button>
        </form>
        <?php else: ?>
        <form method="GET" action="" style="display: flex; gap: 10px; align-items: flex-end;">
            <input type="hidden" name="type" value="monthly">
            <div>
                <label for="month"><strong>Select Month:</strong></label>
                <input type="month" name="month" id="month" class="form-control" value="<?php echo $selected_month; ?>">
            </div>
            <button type="submit" class="btn btn-primary">Load Report</button>
        </form>
        <?php endif; ?>
        
        <button onclick="window.print()" class="btn btn-success"><i class="fas fa-print"></i> Print Report</button>
    </div>
</div>

<?php if ($report_type === 'daily'): ?>
<!-- Daily Report -->
<div class="card">
    <div class="card-header">
        <h2 class="card-title"><i class="fas fa-file-alt"></i> Daily Business Report - <?php echo formatDate($selected_date); ?></h2>
    </div>
    
    <!-- Summary Cards -->
    <div style="padding: 20px;">
        <div class="stats-grid">
            <div class="stat-card info">
                <div class="stat-header">
                    <span class="stat-title">Purchases</span>
                    <span class="stat-icon"><i class="fas fa-shopping-cart"></i></span>
                </div>
                <div class="stat-value"><?php echo formatMoney($purchases); ?></div>
                <div class="stat-subtitle"><?php echo formatNumber($purchasedStock); ?> KG bought</div>
            </div>
            
            <div class="stat-card success">
                <div class="stat-header">
                    <span class="stat-title">Sales</span>
                    <span class="stat-icon"><i class="fas fa-cash-register"></i></span>
                </div>
                <div class="stat-value"><?php echo formatMoney($sales); ?></div>
                <div class="stat-subtitle"><?php echo formatNumber($soldStock); ?> KG sold</div>
            </div>
            
            <div class="stat-card warning">
                <div class="stat-header">
                    <span class="stat-title">Expenses</span>
                    <span class="stat-icon"><i class="fas fa-credit-card"></i></span>
                </div>
                <div class="stat-value"><?php echo formatMoney($expenses); ?></div>
                <div class="stat-subtitle">Operating costs</div>
            </div>
            
            <div class="stat-card <?php echo $profitLoss >= 0 ? 'success' : 'danger'; ?>">
                <div class="stat-header">
                    <span class="stat-title">Profit/Loss</span>
                    <span class="stat-icon"><i class="fas fa-chart-line"></i></span>
                </div>
                <div class="stat-value" style="color: <?php echo $profitLoss >= 0 ? '#10b981' : '#ef4444'; ?>;">
                    <?php echo formatMoney($profitLoss); ?>
                </div>
                <div class="stat-subtitle"><?php echo $profitLoss >= 0 ? 'Profit today' : 'Loss today'; ?></div>
            </div>
        </div>
    </div>
    
    <!-- Financial Summary Table -->
    <div style="padding: 0 20px 20px;">
        <h3 style="margin-bottom: 15px;">Financial Summary</h3>
        <div class="table-responsive">
            <table>
                <tbody>
                    <tr>
                        <td><strong>Total Purchases</strong></td>
                        <td style="text-align: right; color: #ef4444;"><?php echo formatMoney($purchases); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Total Sales (Paid)</strong></td>
                        <td style="text-align: right; color: #10b981;"><?php echo formatMoney($sales); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Debt Payments Received</strong></td>
                        <td style="text-align: right; color: #10b981;"><?php echo formatMoney($payments); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Operating Expenses</strong></td>
                        <td style="text-align: right; color: #ef4444;"><?php echo formatMoney($expenses); ?></td>
                    </tr>
                    <?php if ($waterLossAmount > 0): ?>
                    <tr>
                        <td><strong>Water Loss (<?php echo formatNumber($waterLoss); ?> KG)</strong></td>
                        <td style="text-align: right; color: #f59e0b;"><?php echo formatMoney($waterLossAmount); ?></td>
                    </tr>
                    <?php endif; ?>
                    <tr style="background: #dbeafe; font-size: 18px;">
                        <td><strong>Net Profit/Loss</strong></td>
                        <td style="text-align: right; font-weight: bold; color: <?php echo $profitLoss >= 0 ? '#10b981' : '#ef4444'; ?>;">
                            <?php echo formatMoney($profitLoss); ?>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Detailed Transactions -->
    <div style="padding: 0 20px 20px;">
        <h3 style="margin-bottom: 15px;">Detailed Transactions</h3>
        
        <!-- Purchases Details -->
        <h4 style="color: #3b82f6; margin: 15px 0 10px 0;">
            <i class="fas fa-shopping-cart"></i> Purchases Today (<?php echo mysqli_num_rows($purchasesList); ?> transactions)
        </h4>
        <?php if (mysqli_num_rows($purchasesList) > 0): ?>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Supplier</th>
                        <th>Quantity</th>
                        <th>Price/KG</th>
                        <th>Total Amount</th>
                        <th>Notes</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    mysqli_data_seek($purchasesList, 0);
                    while ($purchase = mysqli_fetch_assoc($purchasesList)): 
                    ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($purchase['supplier_name']); ?></strong></td>
                        <td><?php echo formatNumber($purchase['quantity_kg']); ?> KG</td>
                        <td><?php echo formatMoney($purchase['price_per_kg']); ?></td>
                        <td><strong><?php echo formatMoney($purchase['total_amount']); ?></strong></td>
                        <td><?php echo htmlspecialchars($purchase['notes'] ?: '-'); ?></td>
                    </tr>
                    <?php endwhile; ?>
                    <tr style="background: #eff6ff; font-weight: bold;">
                        <td>TOTAL</td>
                        <td><?php echo formatNumber($purchasedStock); ?> KG</td>
                        <td>-</td>
                        <td style="color: #3b82f6;"><?php echo formatMoney($purchases); ?></td>
                        <td>-</td>
                    </tr>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div style="padding: 20px; text-align: center; background: #f8fafc; border-radius: 8px; color: #94a3b8;">
            <i class="fas fa-inbox" style="font-size: 24px; margin-bottom: 10px;"></i>
            <p>No purchases made on this date</p>
        </div>
        <?php endif; ?>
        
        <!-- Sales Details -->
        <h4 style="color: #10b981; margin: 30px 0 10px 0;">
            <i class="fas fa-cash-register"></i> Sales Today (<?php echo mysqli_num_rows($salesList); ?> transactions)
        </h4>
        <?php if (mysqli_num_rows($salesList) > 0): ?>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Customer</th>
                        <th>Quantity</th>
                        <th>Price/KG</th>
                        <th>Total</th>
                        <th>Paid</th>
                        <th>Credit</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    mysqli_data_seek($salesList, 0);
                    while ($sale = mysqli_fetch_assoc($salesList)): 
                    ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($sale['customer_name']); ?></strong></td>
                        <td><?php echo formatNumber($sale['quantity_kg']); ?> KG</td>
                        <td><?php echo formatMoney($sale['price_per_kg']); ?></td>
                        <td><strong><?php echo formatMoney($sale['total_amount']); ?></strong></td>
                        <td style="color: #10b981;"><?php echo formatMoney($sale['amount_paid']); ?></td>
                        <td style="color: #ef4444;"><?php echo formatMoney($sale['amount_remaining']); ?></td>
                        <td>
                            <?php if ($sale['payment_status'] === 'paid'): ?>
                                <span class="badge badge-success">Paid</span>
                            <?php elseif ($sale['payment_status'] === 'partial'): ?>
                                <span class="badge badge-warning">Partial</span>
                            <?php else: ?>
                                    <span class="badge badge-danger">Credit</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                    <tr style="background: #f0fdf4; font-weight: bold;">
                        <td>TOTAL</td>
                        <td><?php echo formatNumber($soldStock); ?> KG</td>
                        <td>-</td>
                        <td style="color: #1e3a8a;">-</td>
                        <td style="color: #10b981;"><?php echo formatMoney($sales); ?></td>
                        <td style="color: #f59e0b;">-</td>
                        <td>-</td>
                    </tr>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div style="padding: 20px; text-align: center; background: #f8fafc; border-radius: 8px; color: #94a3b8;">
            <i class="fas fa-inbox" style="font-size: 24px; margin-bottom: 10px;"></i>
            <p>No sales made on this date</p>
        </div>
        <?php endif; ?>
        
        <!-- Debt Payments Details -->
        <h4 style="color: #f59e0b; margin: 20px 0 10px 0;"><i class="fas fa-hand-holding-usd"></i> Debt Payments Received (<?php echo mysqli_num_rows($paymentsList); ?>)</h4>
        <?php if (mysqli_num_rows($paymentsList) > 0): ?>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Customer</th>
                        <th>Original Sale Date</th>
                        <th>Amount Paid</th>
                        <th>Payment Method</th>
                        <th>Notes</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    mysqli_data_seek($paymentsList, 0);
                    while ($payment = mysqli_fetch_assoc($paymentsList)): 
                    ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($payment['customer_name']); ?></strong></td>
                        <td><?php echo formatDate($payment['sale_date']); ?></td>
                        <td><strong><?php echo formatMoney($payment['amount_paid']); ?></strong></td>
                        <td><?php echo ucfirst(str_replace('_', ' ', $payment['payment_method'])); ?></td>
                        <td><?php echo htmlspecialchars($payment['notes'] ?: '-'); ?></td>
                    </tr>
                    <?php endwhile; ?>
                    <tr style="background: #fef3c7; font-weight: bold;">
                        <td>TOTAL</td>
                        <td style="color: #f59e0b;"><?php echo formatMoney($payments); ?></td>
                        <td>-</td>
                        <td>-</td>
                    </tr>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div style="padding: 20px; text-align: center; background: #f8fafc; border-radius: 8px; color: #94a3b8;">
            <i class="fas fa-inbox" style="font-size: 24px; margin-bottom: 10px;"></i>
            <p>No debt payments received on this date</p>
        </div>
        <?php endif; ?>
        
        <!-- Expenses Details -->
        <h4 style="color: #ef4444; margin: 20px 0 10px 0;"><i class="fas fa-credit-card"></i> Expenses (<?php echo mysqli_num_rows($expensesList); ?>)</h4>
        <?php if (mysqli_num_rows($expensesList) > 0): ?>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Expense Type</th>
                        <th>Description</th>
                        <th>Amount</th>
                        <th>Payment Method</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    mysqli_data_seek($expensesList, 0);
                    while ($expense = mysqli_fetch_assoc($expensesList)): 
                    ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($expense['expense_type']); ?></strong></td>
                        <td><?php echo htmlspecialchars($expense['description'] ?: '-'); ?></td>
                        <td><strong><?php echo formatMoney($expense['amount']); ?></strong></td>
                        <td><?php echo ucfirst(str_replace('_', ' ', $expense['payment_method'])); ?></td>
                    </tr>
                    <?php endwhile; ?>
                    <tr style="background: #fef2f2; font-weight: bold;">
                        <td>TOTAL</td>
                        <td>-</td>
                        <td style="color: #ef4444;"><?php echo formatMoney($expenses); ?></td>
                        <td>-</td>
                    </tr>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div style="padding: 20px; text-align: center; background: #f8fafc; border-radius: 8px; color: #94a3b8;">
            <i class="fas fa-inbox" style="font-size: 24px; margin-bottom: 10px;"></i>
            <p>No expenses recorded on this date</p>
        </div>
        <?php endif; ?>
    </div>
    
    <!-- Stock Information -->
    <div style="padding: 0 20px 20px;">
        <h3 style="margin-bottom: 15px;">Stock Information</h3>
        <div class="table-responsive">
            <table>
                <tbody>
                    <tr>
                        <td>Purchased Today</td>
                        <td style="text-align: right; color: #10b981;"><?php echo formatNumber($purchasedStock); ?> KG</td>
                    </tr>
                    <tr>
                        <td>Sold Today</td>
                        <td style="text-align: right; color: #ef4444;"><?php echo formatNumber($soldStock); ?> KG</td>
                    </tr>
                    <tr>
                        <td>Water Loss</td>
                        <td style="text-align: right; color: #f59e0b;"><?php echo formatNumber($waterLoss); ?> KG</td>
                    </tr>
                    <tr style="background: #dbeafe;">
                        <td><strong>Current Stock</strong></td>
                        <td style="text-align: right;"><strong><?php echo formatNumber($closingStock); ?> KG</strong></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Editable Notes -->
    <div style="padding: 0 20px 20px;">
        <h3 style="margin-bottom: 15px;">Report Notes (Editable)</h3>
        <form method="POST" action="">
            <input type="hidden" name="action" value="update_notes">
            <input type="hidden" name="report_date" value="<?php echo $selected_date; ?>">
            <div class="form-group">
                <textarea name="notes" class="form-control" rows="4" 
                          placeholder="Add any notes, observations, or important information about today's business..."><?php echo $dailyReport ? htmlspecialchars($dailyReport['notes']) : ''; ?></textarea>
            </div>
            <button type="submit" class="btn btn-primary">Save Notes</button>
        </form>
    </div>
</div>

<?php else: ?>
<!-- Monthly Report -->
<div class="card">
    <div class="card-header">
        <h2 class="card-title">Monthly Report - <?php echo date('F Y', strtotime($selected_month)); ?></h2>
    </div>
    
    <!-- Summary Statistics -->
    <div style="padding: 20px;">
        <div class="stats-grid">
            <div class="stat-card info">
                <div class="stat-header">
                    <span class="stat-title">Total Purchases</span>
                    <span class="stat-icon"><i class="fas fa-shopping-cart"></i></span>
                </div>
                <div class="stat-value"><?php echo formatMoney($monthlyPurchases['total']); ?></div>
                <div class="stat-subtitle"><?php echo formatNumber($monthlyPurchases['quantity']); ?> KG</div>
            </div>
            
            <div class="stat-card success">
                <div class="stat-header">
                    <span class="stat-title">Total Sales</span>
                    <span class="stat-icon"><i class="fas fa-cash-register"></i></span>
                </div>
                <div class="stat-value"><?php echo formatMoney($monthlySales['total']); ?></div>
                <div class="stat-subtitle"><?php echo formatNumber($monthlySales['quantity']); ?> KG</div>
            </div>
            
            <div class="stat-card warning">
                <div class="stat-header">
                    <span class="stat-title">Total Expenses</span>
                    <span class="stat-icon">💳</span>
                </div>
                <div class="stat-value"><?php echo formatMoney($monthlyExpenses); ?></div>
                <div class="stat-subtitle">Monthly expenses</div>
            </div>
            
            <div class="stat-card <?php echo $monthlyProfit >= 0 ? 'success' : 'danger'; ?>">
                <div class="stat-header">
                    <span class="stat-title">Net Profit/Loss</span>
                    <span class="stat-icon"><?php echo $monthlyProfit >= 0 ? '📈' : '📉'; ?></span>
                </div>
                <div class="stat-value"><?php echo formatMoney(abs($monthlyProfit)); ?></div>
                <div class="stat-subtitle"><?php echo $monthlyProfit >= 0 ? 'Profit' : 'Loss'; ?></div>
            </div>
        </div>
    </div>
    
    <!-- Monthly Summary -->
    <div style="padding: 0 20px 20px;">
        <h3 style="margin-bottom: 15px;">Monthly Financial Summary</h3>
        <div class="table-responsive">
            <table>
                <tbody>
                    <tr style="background: #f0fdf4;">
                        <td><strong>Total Revenue (Money Actually Received)</strong></td>
                        <td style="text-align: right;"><strong style="color: #10b981;"><?php echo formatMoney($monthlySales['paid']); ?></strong></td>
                    </tr>
                    <tr>
                        <td style="padding-left: 30px;">Total Sales Amount</td>
                        <td style="text-align: right;"><?php echo formatMoney($monthlySales['total']); ?></td>
                    </tr>
                    <tr>
                        <td style="padding-left: 30px;">Amount Actually Paid</td>
                        <td style="text-align: right; color: #10b981;"><?php echo formatMoney($monthlySales['paid']); ?></td>
                    </tr>
                    <tr style="background: #fef2f2;">
                        <td><strong>Total Expenses</strong></td>
                        <td style="text-align: right;"><strong style="color: #ef4444;"><?php echo formatMoney($monthlyPurchases['total'] + $monthlyExpenses); ?></strong></td>
                    </tr>
                    <tr>
                        <td style="padding-left: 30px;">Purchases</td>
                        <td style="text-align: right;"><?php echo formatMoney($monthlyPurchases['total']); ?></td>
                    </tr>
                    <tr>
                        <td style="padding-left: 30px;">Operating Expenses</td>
                        <td style="text-align: right;"><?php echo formatMoney($monthlyExpenses); ?></td>
                    </tr>
                    <tr style="background: #fef3c7;">
                        <td><strong>Outstanding Debt</strong></td>
                        <td style="text-align: right;"><strong style="color: #f59e0b;"><?php echo formatMoney($monthlySales['remaining']); ?></strong></td>
                    </tr>
                    <tr style="background: <?php echo $monthlyProfit >= 0 ? '#f0fdf4' : '#fef2f2'; ?>;">
                        <td><strong>Net Profit/Loss</strong></td>
                        <td style="text-align: right;">
                            <strong style="font-size: 20px; color: <?php echo $monthlyProfit >= 0 ? '#10b981' : '#ef4444'; ?>;">
                                <?php echo formatMoney(abs($monthlyProfit)); ?>
                            </strong>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Daily Breakdown -->
    <?php if (mysqli_num_rows($dailyBreakdown) > 0): ?>
    <div style="padding: 0 20px 20px;">
        <h3 style="margin-bottom: 15px;">Daily Breakdown</h3>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Purchases</th>
                        <th>Sales Paid</th>
                        <th>Expenses</th>
                        <th>Water Loss</th>
                        <th>Daily Profit/Loss</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($day = mysqli_fetch_assoc($dailyBreakdown)): 
                        $dailyProfit = $day['sales_paid'] - ($day['purchases'] + $day['expenses'] + $day['water_loss']);
                    ?>
                    <tr>
                        <td><?php echo formatDate($day['date']); ?></td>
                        <td><?php echo formatMoney($day['purchases']); ?></td>
                        <td><?php echo formatMoney($day['sales_paid']); ?></td>
                        <td><?php echo formatMoney($day['expenses']); ?></td>
                        <td><?php echo formatMoney($day['water_loss']); ?></td>
                        <td style="color: <?php echo $dailyProfit >= 0 ? '#10b981' : '#ef4444'; ?>;">
                            <strong><?php echo formatMoney($dailyProfit); ?></strong>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<style media="print">
    .sidebar, .top-header, .btn, form, button, a { display: none !important; }
    .main-content { margin-left: 0 !important; }
    .card { box-shadow: none !important; border: 1px solid #000; }
</style>

<?php include '../includes/footer.php'; ?>
