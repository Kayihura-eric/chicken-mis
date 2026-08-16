<?php
/**
 * Dashboard Page
 * Simple and clean business overview
 */

$page_title = 'Dashboard';
include '../includes/header.php';

// Get today's date
$today = getCurrentDate();

// Get statistics
$totalStock = getCurrentStock($conn);
$totalDebt = getTotalDebt($conn);
$debtorsCount = getDebtorsCount($conn);

// Today's statistics
// Sales should show TOTAL sale amount (including debt)
$todaySalesQuery = "SELECT COALESCE(SUM(total_amount), 0) as total FROM sales WHERE sale_date = ?";
$stmt = mysqli_prepare($conn, $todaySalesQuery);
mysqli_stmt_bind_param($stmt, "s", $today);
mysqli_stmt_execute($stmt);
$todaySalesResult = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
$todaySales = $todaySalesResult['total'];

$todayPurchases = getTotalPurchases($conn, $today);
$todayExpenses = getTotalExpenses($conn, $today);
$todayPayments = getTotalPaymentsReceived($conn, $today);
$todayWaterLoss = getTotalWaterLossAmount($conn, $today);

// Today's Net Profit = Sales - Purchases - Expenses - Water Loss
$todayProfit = $todaySales - $todayPurchases - $todayExpenses - $todayWaterLoss;

// Capital information
$initialCapital = getInitialCapital($conn);
$currentBalance = getCurrentCapitalBalance($conn);

// Get pending farmer deliveries (upcoming in next 3 days)
$pendingDeliveries = getPendingFarmerDeliveries($conn);

// Get recent sales (last 5)
$recentSalesQuery = "SELECT s.*, c.customer_name 
                     FROM sales s 
                     JOIN customers c ON s.customer_id = c.id 
                     ORDER BY s.created_at DESC 
                     LIMIT 5";
$recentSales = mysqli_query($conn, $recentSalesQuery);

// Get recent debtors
$recentDebtorsQuery = "SELECT s.id, c.customer_name, c.phone, 
                              SUM(s.amount_remaining) as total_debt,
                              MAX(s.sale_date) as last_sale_date
                       FROM sales s 
                       JOIN customers c ON s.customer_id = c.id 
                       WHERE s.payment_status IN ('unpaid', 'partial')
                       GROUP BY s.customer_id, c.customer_name, c.phone
                       ORDER BY total_debt DESC
                       LIMIT 5";
$recentDebtors = mysqli_query($conn, $recentDebtorsQuery);
?>

<style>
/* Simple Dashboard Styles */
.dashboard-header {
    background: white;
    padding: 25px;
    border-radius: 10px;
    margin-bottom: 25px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.dashboard-header h1 {
    font-size: 24px;
    color: #1e3a8a;
    margin: 0 0 5px 0;
}

.dashboard-header p {
    color: #64748b;
    margin: 0;
}

.simple-card {
    background: white;
    padding: 25px;
    border-radius: 10px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    text-align: center;
    transition: transform 0.2s;
}

.simple-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0,0,0,0.15);
}

.simple-card .icon {
    font-size: 36px;
    margin-bottom: 15px;
}

.simple-card .icon.blue { color: #3b82f6; }
.simple-card .icon.green { color: #10b981; }
.simple-card .icon.red { color: #ef4444; }
.simple-card .icon.yellow { color: #f59e0b; }

.simple-card .label {
    font-size: 13px;
    color: #64748b;
    text-transform: uppercase;
    margin-bottom: 8px;
    font-weight: 600;
}

.simple-card .value {
    font-size: 28px;
    font-weight: 700;
    color: #1e293b;
    margin-bottom: 5px;
}

.simple-card .description {
    font-size: 14px;
    color: #64748b;
}

.section-title {
    font-size: 18px;
    font-weight: 700;
    color: #1e293b;
    margin: 30px 0 15px 0;
    display: flex;
    align-items: center;
}

.section-title i {
    margin-right: 10px;
    color: #1e3a8a;
}

.info-box {
    background: white;
    padding: 20px;
    border-radius: 10px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    margin-bottom: 20px;
}

.info-row {
    display: flex;
    justify-content: space-between;
    padding: 12px 0;
    border-bottom: 1px solid #e2e8f0;
}

.info-row:last-child {
    border-bottom: none;
}

.info-row .label {
    color: #64748b;
    font-weight: 500;
}

.info-row .value {
    font-weight: 700;
    color: #1e293b;
}

.warning-box {
    background: #fef3c7;
    border-left: 4px solid #f59e0b;
    padding: 15px 20px;
    border-radius: 8px;
    margin-bottom: 20px;
}

.warning-box strong {
    color: #92400e;
}

.simple-table {
    background: white;
    border-radius: 10px;
    overflow: hidden;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.simple-table table {
    width: 100%;
}

.simple-table th {
    background: #f8fafc;
    padding: 15px;
    text-align: left;
    font-weight: 600;
    color: #475569;
    border-bottom: 2px solid #e2e8f0;
}

.simple-table td {
    padding: 15px;
    border-bottom: 1px solid #e2e8f0;
}

.simple-table tr:last-child td {
    border-bottom: none;
}

.empty-message {
    text-align: center;
    padding: 40px;
    color: #94a3b8;
}

.empty-message i {
    font-size: 48px;
    margin-bottom: 10px;
    opacity: 0.5;
}
</style>

<!-- Welcome Header -->
<div class="dashboard-header">
    <h1><i class="fas fa-home"></i> Welcome, <?php echo getCurrentUserFullName(); ?>!</h1>
    <p><?php echo date('l, F d, Y'); ?></p>
</div>

<!-- Main Statistics -->
<div class="stats-grid">
    <div class="simple-card">
        <div class="icon blue"><i class="fas fa-wallet"></i></div>
        <div class="label">Capital</div>
        <div class="value"><?php echo formatMoney($initialCapital); ?></div>
        <div class="description">Business capital</div>
    </div>
    
    <div class="simple-card">
        <div class="icon green"><i class="fas fa-boxes"></i></div>
        <div class="label">Stock</div>
        <div class="value"><?php echo formatNumber($totalStock); ?> KG</div>
        <div class="description">Available now</div>
    </div>
    
    <div class="simple-card">
        <div class="icon red"><i class="fas fa-money-bill-wave"></i></div>
        <div class="label">Total Debt</div>
        <div class="value"><?php echo formatMoney($totalDebt); ?></div>
        <div class="description"><?php echo $debtorsCount; ?> customers</div>
    </div>
    
    <div class="simple-card">
        <div class="icon <?php echo $todayProfit >= 0 ? 'green' : 'red'; ?>">
            <i class="fas fa-chart-line"></i>
        </div>
        <div class="label">Today's Net Profit/loss</div>
        <div class="value" style="color: <?php echo $todayProfit >= 0 ? '#10b981' : '#ef4444'; ?>;">
            <?php echo formatMoney($todayProfit); ?>
        </div>
        <div class="description">
            <?php if ($todayProfit >= 0): ?>
                <span style="color: #10b981;">✓ Profit Today</span>
            <?php else: ?>
                <span style="color: #ef4444;">✗ Loss Today</span>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Today's Summary -->
<h2 class="section-title"><i class="fas fa-calendar-day"></i> Today's Summary</h2>
<div class="info-box">
    <div class="info-row">
        <span class="label"><i class="fas fa-cash-register"></i> Sales (Total)</span>
        <span class="value" style="color: #10b981;"><?php echo formatMoney($todaySales); ?></span>
    </div>
    <div class="info-row">
        <span class="label"><i class="fas fa-shopping-cart"></i> Purchases</span>
        <span class="value" style="color: #3b82f6;"><?php echo formatMoney($todayPurchases); ?></span>
    </div>
    <div class="info-row">
        <span class="label"><i class="fas fa-credit-card"></i> Expenses</span>
        <span class="value" style="color: #ef4444;"><?php echo formatMoney($todayExpenses); ?></span>
    </div>
    <?php if ($todayWaterLoss > 0): ?>
    <div class="info-row">
        <span class="label"><i class="fas fa-tint"></i> Water Loss</span>
        <span class="value" style="color: #f59e0b;"><?php echo formatMoney($todayWaterLoss); ?></span>
    </div>
    <?php endif; ?>
    <div class="info-row">
        <span class="label"><i class="fas fa-hand-holding-usd"></i> Payments Received (Cash In)</span>
        <span class="value" style="color: #f59e0b;"><?php echo formatMoney($todayPayments); ?></span>
    </div>
</div>

<!-- Pending Deliveries Warning -->
<?php if (count($pendingDeliveries) > 0): ?>
<div class="warning-box">
    <i class="fas fa-exclamation-triangle"></i>
    <strong>Upcoming Deliveries:</strong> You have <?php echo count($pendingDeliveries); ?> pending farmer deliveries in the next 3 days. 
    <a href="suppliers.php" style="color: #92400e; text-decoration: underline; font-weight: 600;">View Details</a>
</div>
<?php endif; ?>

<!-- Recent Activity -->
<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-top: 20px;">
    
    <!-- Recent Sales -->
    <div>
        <h2 class="section-title"><i class="fas fa-receipt"></i> Recent Sales</h2>
        <div class="simple-table">
            <?php if (mysqli_num_rows($recentSales) > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>Customer</th>
                        <th>Amount</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($sale = mysqli_fetch_assoc($recentSales)): ?>
                    <tr>
                        <td>
                            <strong><?php echo htmlspecialchars($sale['customer_name']); ?></strong><br>
                            <small style="color: #64748b;"><?php echo formatDate($sale['sale_date']); ?></small>
                        </td>
                        <td><strong><?php echo formatMoney($sale['total_amount']); ?></strong></td>
                        <td>
                            <?php if ($sale['payment_status'] === 'paid'): ?>
                                <span class="badge badge-success">Paid</span>
                            <?php elseif ($sale['payment_status'] === 'partial'): ?>
                                <span class="badge badge-warning">Partial</span>
                            <?php else: ?>
                                <span class="badge badge-danger">Unpaid</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="empty-message">
                <i class="fas fa-inbox"></i>
                <p>No recent sales</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Top Debtors -->
    <div>
        <h2 class="section-title"><i class="fas fa-exclamation-circle"></i> Top Debtors</h2>
        <div class="simple-table">
            <?php if (mysqli_num_rows($recentDebtors) > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>Customer</th>
                        <th>Phone</th>
                        <th>Debt</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($debtor = mysqli_fetch_assoc($recentDebtors)): ?>
                    <tr>
                        <td>
                            <strong><?php echo htmlspecialchars($debtor['customer_name']); ?></strong><br>
                            <small style="color: #64748b;">Last: <?php echo formatDate($debtor['last_sale_date']); ?></small>
                        </td>
                        <td><?php echo htmlspecialchars($debtor['phone']); ?></td>
                        <td><strong style="color: #ef4444;"><?php echo formatMoney($debtor['total_debt']); ?></strong></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="empty-message">
                <i class="fas fa-check-circle" style="color: #10b981;"></i>
                <p>No outstanding debts!</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
</div>

<?php include '../includes/footer.php'; ?>
