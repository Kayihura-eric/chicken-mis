<?php
/**
 * Capital Management Page
 * Protect your business capital - Make sure you always have it!
 */

$page_title = 'Capital Protection';
include '../includes/header.php';

$success = '';
$error = '';

// Handle form submission for setting/updating capital
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'set_capital') {
    $initial_capital = sanitize($_POST['initial_capital'] ?? '');
    $set_date = sanitize($_POST['set_date'] ?? '');
    $notes = sanitize($_POST['notes'] ?? '');
    
    // Validate inputs
    $errors = validateRequired([
        'initial_capital' => $initial_capital,
        'set_date' => $set_date
    ]);
    
    if (empty($errors) && $initial_capital > 0) {
        $user_id = getCurrentUserId();
        $current_balance = $initial_capital;
        
        // Check if capital already exists
        $checkQuery = "SELECT id FROM capital ORDER BY id DESC LIMIT 1";
        $checkResult = mysqli_query($conn, $checkQuery);
        
        if (mysqli_num_rows($checkResult) > 0) {
            // Update existing capital
            $capitalRow = mysqli_fetch_assoc($checkResult);
            $updateQuery = "UPDATE capital 
                           SET initial_capital = ?, current_balance = ?, set_date = ?, notes = ?, user_id = ?
                           WHERE id = ?";
            $stmt = mysqli_prepare($conn, $updateQuery);
            mysqli_stmt_bind_param($stmt, "ddssii", $initial_capital, $current_balance, $set_date, $notes, $user_id, $capitalRow['id']);
        } else {
            // Insert new capital record
            $insertQuery = "INSERT INTO capital (initial_capital, current_balance, set_date, notes, user_id) 
                           VALUES (?, ?, ?, ?, ?)";
            $stmt = mysqli_prepare($conn, $insertQuery);
            mysqli_stmt_bind_param($stmt, "ddssi", $initial_capital, $current_balance, $set_date, $notes, $user_id);
        }
        
        if (mysqli_stmt_execute($stmt)) {
            setFlashMessage('success', 'Capital updated successfully!');
            header('Location: capital.php');
            exit();
        } else {
            $error = 'Failed to update capital. Please try again.';
        }
    } else {
        $error = empty($errors) ? 'Capital amount must be greater than zero' : implode('<br>', $errors);
    }
}

// Get current capital information
$capitalQuery = "SELECT * FROM capital ORDER BY id DESC LIMIT 1";
$capitalResult = mysqli_query($conn, $capitalQuery);
$capitalInfo = mysqli_fetch_assoc($capitalResult);

// Calculate business metrics
$totalPurchasesQuery = "SELECT COALESCE(SUM(total_amount), 0) as total FROM purchases";
$totalPurchases = mysqli_fetch_assoc(mysqli_query($conn, $totalPurchasesQuery))['total'];

// Only count amount actually paid from sales, not total sale amount
$totalSalesQuery = "SELECT COALESCE(SUM(amount_paid), 0) as total FROM sales";
$totalSales = mysqli_fetch_assoc(mysqli_query($conn, $totalSalesQuery))['total'];

$totalExpensesQuery = "SELECT COALESCE(SUM(amount), 0) as total FROM expenses";
$totalExpenses = mysqli_fetch_assoc(mysqli_query($conn, $totalExpensesQuery))['total'];

// Get total water loss amount (monetary value)
$totalWaterLossQuery = "SELECT COALESCE(SUM(amount_lost), 0) as total FROM inventory";
$totalWaterLoss = mysqli_fetch_assoc(mysqli_query($conn, $totalWaterLossQuery))['total'];

// Payments from debtors (additional cash inflow)
$totalPaymentsQuery = "SELECT COALESCE(SUM(amount_paid), 0) as total FROM payments";
$totalPayments = mysqli_fetch_assoc(mysqli_query($conn, $totalPaymentsQuery))['total'];

$totalDebt = getTotalDebt($conn);

// Calculate working capital and profit
$initialCapital = $capitalInfo ? $capitalInfo['initial_capital'] : 0;
// Cash Inflow = Amount actually paid on sales (already includes debt payments)
$cashInflow = $totalSales;
// Cash Outflow = Purchases + Expenses + Water Loss (monetary value)
$cashOutflow = $totalPurchases + $totalExpenses + $totalWaterLoss;
$totalProfit = $cashInflow - $cashOutflow;
$workingCapital = $initialCapital + $totalProfit;

// Check capital status
$capitalSafe = $workingCapital >= $initialCapital;
$capitalDeficit = $capitalSafe ? 0 : ($initialCapital - $workingCapital);
?>

<style>
.capital-alert {
    padding: 25px;
    border-radius: 10px;
    margin-bottom: 25px;
    text-align: center;
}

.capital-alert.safe {
    background: #dcfce7;
    border: 3px solid #10b981;
}

.capital-alert.danger {
    background: #fee2e2;
    border: 3px solid #ef4444;
}

.capital-alert .icon {
    font-size: 48px;
    margin-bottom: 15px;
}

.capital-alert h2 {
    font-size: 24px;
    margin: 0 0 10px 0;
}

.capital-alert p {
    font-size: 16px;
    margin: 0;
}

.capital-status-card {
    background: white;
    padding: 30px;
    border-radius: 10px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    margin-bottom: 25px;
}

.status-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 30px;
    margin-top: 20px;
}

.status-item {
    text-align: center;
    padding: 20px;
    border-radius: 8px;
    background: #f8fafc;
}

.status-item .label {
    font-size: 14px;
    color: #64748b;
    margin-bottom: 10px;
    font-weight: 600;
}

.status-item .value {
    font-size: 32px;
    font-weight: 700;
    color: #1e293b;
}

.status-item.highlight {
    background: #1e3a8a;
    color: white;
}

.status-item.highlight .label {
    color: rgba(255,255,255,0.9);
}

.status-item.highlight .value {
    color: white;
}

.explanation-box {
    background: #f1f5f9;
    padding: 20px;
    border-radius: 8px;
    border-left: 4px solid #1e3a8a;
    margin: 20px 0;
}

.explanation-box h4 {
    margin: 0 0 10px 0;
    color: #1e3a8a;
}

.explanation-box p {
    margin: 5px 0;
    color: #475569;
    line-height: 1.6;
}

.calculation-box {
    background: white;
    padding: 25px;
    border-radius: 10px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    margin-bottom: 20px;
}

.calculation-box h3 {
    font-size: 18px;
    color: #1e293b;
    margin: 0 0 20px 0;
}

.calc-row {
    display: flex;
    justify-content: space-between;
    padding: 12px 0;
    border-bottom: 1px solid #e2e8f0;
}

.calc-row.total {
    border-top: 3px solid #1e3a8a;
    border-bottom: 3px solid #1e3a8a;
    padding: 15px 0;
    margin-top: 10px;
    background: #f8fafc;
    padding: 15px;
    border-radius: 6px;
}

.calc-row .label {
    font-weight: 500;
    color: #64748b;
}

.calc-row .value {
    font-weight: 700;
    color: #1e293b;
}

.form-card {
    background: white;
    padding: 25px;
    border-radius: 10px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}
</style>

<?php if (!$capitalInfo): ?>
<!-- No Capital Set Warning -->
<div class="alert alert-warning">
    <strong><i class="fas fa-exclamation-triangle"></i> No Capital Set!</strong> Please set your protected capital amount below.
</div>

<?php else: ?>

<!-- Capital Status Alert -->
<?php if ($capitalSafe): ?>
<div class="capital-alert safe">
    <div class="icon" style="color: #10b981;"><i class="fas fa-check-circle"></i></div>
    <h2 style="color: #10b981;">✓ Your Capital is SAFE!</h2>
    <p style="color: #166534;">You still have your full capital amount. Keep it protected!</p>
</div>
<?php else: ?>
<div class="capital-alert danger">
    <div class="icon" style="color: #ef4444;"><i class="fas fa-exclamation-triangle"></i></div>
    <h2 style="color: #ef4444;">⚠ WARNING: Capital Consumed!</h2>
    <p style="color: #991b1b;">You need to put back <strong><?php echo formatMoney($capitalDeficit); ?></strong> to restore your capital!</p>
</div>
<?php endif; ?>

<!-- Capital Status -->
<div class="capital-status-card">
    <h2 style="margin: 0 0 5px 0; font-size: 18px; color: #64748b;">Capital Status Check</h2>
    <p style="margin: 0 0 20px 0; color: #64748b;">Make sure you have this money physically available</p>
    
    <div class="status-grid">
        <div class="status-item highlight">
            <div class="label">PROTECTED CAPITAL</div>
            <div class="value"><?php echo formatMoney($initialCapital); ?></div>
        </div>
        
        <div class="status-item <?php echo $capitalSafe ? '' : 'highlight'; ?>" style="<?php echo !$capitalSafe ? 'background: #ef4444;' : ''; ?>">
            <div class="label">CURRENT WORKING CAPITAL</div>
            <div class="value"><?php echo formatMoney($workingCapital); ?></div>
        </div>
    </div>
    
    <?php if (!$capitalSafe): ?>
    <div style="background: #fef2f2; padding: 20px; border-radius: 8px; margin-top: 20px; border-left: 4px solid #ef4444;">
        <strong style="color: #991b1b;">Action Required:</strong>
        <p style="color: #991b1b; margin: 5px 0 0 0;">
            You consumed <strong><?php echo formatMoney($capitalDeficit); ?></strong> from your capital. 
            You need to add this amount back from your own pocket to restore capital safety.
        </p>
    </div>
    <?php endif; ?>
</div>

<!-- Explanation -->
<div class="explanation-box">
    <h4><i class="fas fa-info-circle"></i> What is Protected Capital?</h4>
    <p><strong>Protected Capital</strong> is the base money you started your business with. This amount should ALWAYS remain available in your hand/bank.</p>
    <p><strong>Why?</strong> Sometimes you think you're using profit, but you actually consumed capital. This page helps you check if your capital is safe.</p>
    <p><strong>Rule:</strong> Your working capital must always be ≥ Protected capital. If it's below, you need to add money back!</p>
</div>

<!-- Calculation Details -->
<div class="calculation-box">
    <h3><i class="fas fa-calculator"></i> How We Calculate Your Capital Status</h3>
    
    <div class="calc-row">
        <span class="label">Protected Capital (Starting Amount)</span>
        <span class="value"><?php echo formatMoney($initialCapital); ?></span>
    </div>
    
    <div class="calc-row">
        <span class="label">Total Sales (Money In)</span>
        <span class="value" style="color: #10b981;">+<?php echo formatMoney($cashInflow); ?></span>
    </div>
    
    <div class="calc-row">
        <span class="label">Total Purchases + Expenses + Water Loss (Money Out)</span>
        <span class="value" style="color: #ef4444;">-<?php echo formatMoney($cashOutflow); ?></span>
    </div>
    
    <?php if ($totalWaterLoss > 0): ?>
    <div class="calc-row" style="padding-left: 20px; font-size: 14px;">
        <span class="label" style="color: #94a3b8;">└ Water Loss Component</span>
        <span class="value" style="color: #f59e0b; font-size: 14px;"><?php echo formatMoney($totalWaterLoss); ?></span>
    </div>
    <?php endif; ?>
    
    <div class="calc-row">
        <span class="label">Net Profit/Loss (Money In - Money Out)</span>
        <span class="value" style="color: <?php echo $totalProfit >= 0 ? '#10b981' : '#ef4444'; ?>;">
            <?php echo $totalProfit >= 0 ? '+' : ''; ?><?php echo formatMoney($totalProfit); ?>
        </span>
    </div>
    
    <div class="calc-row total">
        <span class="label" style="font-size: 16px;"><strong>Working Capital (Capital + Profit/Loss)</strong></span>
        <span class="value" style="font-size: 24px; color: <?php echo $capitalSafe ? '#10b981' : '#ef4444'; ?>;">
            <?php echo formatMoney($workingCapital); ?>
        </span>
    </div>
    
    <?php if ($capitalSafe): ?>
    <div style="background: #dcfce7; padding: 15px; border-radius: 6px; margin-top: 15px; text-align: center;">
        <strong style="color: #166534;">
            <i class="fas fa-check"></i> Working Capital (<?php echo formatMoney($workingCapital); ?>) ≥ Protected Capital (<?php echo formatMoney($initialCapital); ?>)
        </strong>
        <p style="color: #166534; margin: 5px 0 0 0;">Your capital is safe! You have not consumed it.</p>
    </div>
    <?php else: ?>
    <div style="background: #fee2e2; padding: 15px; border-radius: 6px; margin-top: 15px; text-align: center;">
        <strong style="color: #991b1b;">
            <i class="fas fa-times"></i> Working Capital (<?php echo formatMoney($workingCapital); ?>) < Protected Capital (<?php echo formatMoney($initialCapital); ?>)
        </strong>
        <p style="color: #991b1b; margin: 5px 0 0 0;">Capital consumed! Deficit: <?php echo formatMoney($capitalDeficit); ?></p>
    </div>
    <?php endif; ?>
</div>

<?php if ($capitalInfo['notes']): ?>
<div style="background: white; padding: 20px; border-radius: 10px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); margin-bottom: 20px;">
    <strong style="color: #1e3a8a;">Capital Notes:</strong>
    <p style="margin: 10px 0 0 0; color: #64748b;"><?php echo htmlspecialchars($capitalInfo['notes']); ?></p>
</div>
<?php endif; ?>

<?php endif; ?>

<!-- Set/Update Capital Form -->
<div class="form-card">
    <h3><i class="fas fa-edit"></i> <?php echo $capitalInfo ? 'Update' : 'Set'; ?> Protected Capital</h3>
    
    <?php if ($error): ?>
        <div class="alert alert-error"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <form method="POST" action="">
        <input type="hidden" name="action" value="set_capital">
        
        <div class="form-row">
            <div class="form-group">
                <label for="initial_capital">Protected Capital Amount *</label>
                <input type="number" name="initial_capital" id="initial_capital" class="form-control" 
                       step="0.01" min="0" placeholder="e.g., 1000000" 
                       value="<?php echo $capitalInfo ? $capitalInfo['initial_capital'] : ''; ?>" required>
                <small class="text-muted">The amount you must always have available</small>
            </div>
            
            <div class="form-group">
                <label for="set_date">Date Set *</label>
                <input type="date" name="set_date" id="set_date" class="form-control" 
                       value="<?php echo $capitalInfo ? $capitalInfo['set_date'] : getCurrentDate(); ?>" required>
            </div>
        </div>
        
        <div class="form-group">
            <label for="notes">Notes (Optional)</label>
            <textarea name="notes" id="notes" class="form-control" rows="2"
                      placeholder="Any notes about your capital..."><?php echo $capitalInfo ? htmlspecialchars($capitalInfo['notes']) : ''; ?></textarea>
        </div>
        
        <button type="submit" class="btn btn-primary">
            <i class="fas fa-save"></i> <?php echo $capitalInfo ? 'Update' : 'Set'; ?> Protected Capital
        </button>
    </form>
</div>

<?php include '../includes/footer.php'; ?>
