<?php
/**
 * Inventory Management Page
 * Track stock levels and water loss
 */

$page_title = 'Inventory & Stock Management';
include '../includes/header.php';

$success = '';
$error = '';

// Handle water loss recording
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'record_water_loss') {
    $date = sanitize($_POST['date'] ?? '');
    $water_loss = sanitize($_POST['water_loss'] ?? '');
    $notes = sanitize($_POST['notes'] ?? '');
    
    if (!empty($date) && $water_loss > 0) {
        // First, check if there were purchases on this date
        $purchaseCheckQuery = "SELECT COUNT(*) as count, 
                               SUM(total_amount) as total_amount, 
                               SUM(quantity_kg) as total_kg 
                               FROM purchases 
                               WHERE purchase_date = ?";
        $stmt = mysqli_prepare($conn, $purchaseCheckQuery);
        mysqli_stmt_bind_param($stmt, "s", $date);
        mysqli_stmt_execute($stmt);
        $purchaseResult = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        
        if ($purchaseResult['count'] == 0) {
            $error = 'Cannot record water loss: No purchases were made on this date. Water loss can only be recorded on dates with purchases.';
        } else {
            // Calculate average price per KG from purchases on this date
            $avgPricePerKg = $purchaseResult['total_amount'] / $purchaseResult['total_kg'];
            
            // Calculate monetary loss
            $amount_lost = $water_loss * $avgPricePerKg;
            
            // Check if inventory record exists for this date
            $checkQuery = "SELECT id FROM inventory WHERE date = ?";
            $stmt = mysqli_prepare($conn, $checkQuery);
            mysqli_stmt_bind_param($stmt, "s", $date);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            
            if ($row = mysqli_fetch_assoc($result)) {
                // Update existing record
                $updateQuery = "UPDATE inventory SET water_loss = ?, amount_lost = ?, notes = ? WHERE id = ?";
                $stmt = mysqli_prepare($conn, $updateQuery);
                mysqli_stmt_bind_param($stmt, "ddsi", $water_loss, $amount_lost, $notes, $row['id']);
            } else {
                // Create new record
                $insertQuery = "INSERT INTO inventory (date, water_loss, amount_lost, notes) VALUES (?, ?, ?, ?)";
                $stmt = mysqli_prepare($conn, $insertQuery);
                mysqli_stmt_bind_param($stmt, "sdds", $date, $water_loss, $amount_lost, $notes);
            }
            
            if (mysqli_stmt_execute($stmt)) {
                setFlashMessage('success', 'Water loss recorded successfully! Loss: ' . formatNumber($water_loss) . ' KG = ' . formatMoney($amount_lost));
                header('Location: inventory.php');
                exit();
            } else {
                // Check if error is due to missing column
                if (strpos(mysqli_error($conn), 'amount_lost') !== false) {
                    $error = 'Database update required! Please run the SQL script from database/add_water_loss_amount.sql in phpMyAdmin to add the amount_lost column.';
                } else {
                    $error = 'Failed to record water loss. Please try again. Error: ' . mysqli_error($conn);
                }
            }
        }
    } else {
        $error = 'Please provide valid date and water loss amount (must be greater than 0).';
    }
}

// Get current stock calculation
$currentStock = getCurrentStock($conn);

// Get date filter for display (default to today)
$selected_date = isset($_GET['date']) ? $_GET['date'] : getCurrentDate();
$view_all = isset($_GET['view_all']) && $_GET['view_all'] === '1';

// Get total purchases and sales
$totalPurchasedQuery = "SELECT COALESCE(SUM(quantity_kg), 0) as total FROM purchases";
$totalPurchased = mysqli_fetch_assoc(mysqli_query($conn, $totalPurchasedQuery))['total'];

$totalSoldQuery = "SELECT COALESCE(SUM(quantity_kg), 0) as total FROM sales";
$totalSold = mysqli_fetch_assoc(mysqli_query($conn, $totalSoldQuery))['total'];

// Get total water loss (both KG and money)
$totalWaterLossQuery = "SELECT COALESCE(SUM(water_loss), 0) as total_kg,
                               COALESCE(SUM(amount_lost), 0) as total_amount 
                        FROM inventory";
$waterLossResult = mysqli_fetch_assoc(mysqli_query($conn, $totalWaterLossQuery));
$totalWaterLoss = $waterLossResult['total_kg'];
$totalWaterLossAmount = $waterLossResult['total_amount'];

// Calculate actual stock (purchased - sold - water loss)
$actualStock = $totalPurchased - $totalSold - $totalWaterLoss;

// Get TODAY's data for display
$todayPurchasedQuery = "SELECT COALESCE(SUM(quantity_kg), 0) as total FROM purchases WHERE purchase_date = '$selected_date'";
$todayPurchased = mysqli_fetch_assoc(mysqli_query($conn, $todayPurchasedQuery))['total'];

$todaySoldQuery = "SELECT COALESCE(SUM(quantity_kg), 0) as total FROM sales WHERE sale_date = '$selected_date'";
$todaySold = mysqli_fetch_assoc(mysqli_query($conn, $todaySoldQuery))['total'];

$todayWaterLossQuery = "SELECT COALESCE(SUM(water_loss), 0) as total_kg,
                               COALESCE(SUM(amount_lost), 0) as total_amount 
                        FROM inventory WHERE date = '$selected_date'";
$todayWaterLossResult = mysqli_fetch_assoc(mysqli_query($conn, $todayWaterLossQuery));
$todayWaterLoss = $todayWaterLossResult['total_kg'];
$todayWaterLossAmount = $todayWaterLossResult['total_amount'];

// Get inventory records based on filter
if ($view_all) {
    $inventoryQuery = "SELECT * FROM inventory WHERE water_loss > 0 ORDER BY date DESC LIMIT 30";
} else {
    $inventoryQuery = "SELECT * FROM inventory WHERE water_loss > 0 AND date = '$selected_date' ORDER BY date DESC";
}
$inventoryRecords = mysqli_query($conn, $inventoryQuery);

// Get daily stock movement (last 7 days)
$stockMovementQuery = "SELECT 
                           DATE(p.purchase_date) as date,
                           COALESCE(SUM(p.quantity_kg), 0) as purchased,
                           COALESCE((SELECT SUM(s.quantity_kg) FROM sales s WHERE DATE(s.sale_date) = DATE(p.purchase_date)), 0) as sold
                       FROM purchases p
                       WHERE p.purchase_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
                       GROUP BY DATE(p.purchase_date)
                       ORDER BY date DESC";
$stockMovement = mysqli_query($conn, $stockMovementQuery);

// Alternative: Get all dates with either purchases or sales in last 7 days
$allDatesQuery = "SELECT DISTINCT date FROM (
                      SELECT purchase_date as date FROM purchases WHERE purchase_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
                      UNION
                      SELECT sale_date as date FROM sales WHERE sale_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
                  ) as all_dates ORDER BY date DESC";
$allDatesResult = mysqli_query($conn, $allDatesQuery);

$stockMovementData = [];
while ($dateRow = mysqli_fetch_assoc($allDatesResult)) {
    $date = $dateRow['date'];
    
    // Get purchases for this date
    $purchaseQuery = "SELECT COALESCE(SUM(quantity_kg), 0) as total FROM purchases WHERE purchase_date = ?";
    $stmt = mysqli_prepare($conn, $purchaseQuery);
    mysqli_stmt_bind_param($stmt, "s", $date);
    mysqli_stmt_execute($stmt);
    $purchased = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'];
    
    // Get sales for this date
    $salesQuery = "SELECT COALESCE(SUM(quantity_kg), 0) as total FROM sales WHERE sale_date = ?";
    $stmt = mysqli_prepare($conn, $salesQuery);
    mysqli_stmt_bind_param($stmt, "s", $date);
    mysqli_stmt_execute($stmt);
    $sold = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'];
    
    $stockMovementData[] = [
        'date' => $date,
        'purchased' => $purchased,
        'sold' => $sold,
        'net' => $purchased - $sold
    ];
}

// Calculate water loss percentage
$waterLossPercentage = $totalPurchased > 0 ? ($totalWaterLoss / $totalPurchased) * 100 : 0;
?>

<!-- Statistics Cards -->
<div class="stats-grid">
    <div class="stat-card info">
        <div class="stat-header">
            <span class="stat-title"><?php echo $view_all ? 'Total' : ($selected_date === getCurrentDate() ? 'Today\'s' : 'Day\'s'); ?> Purchased</span>
            <span class="stat-icon"><i class="fas fa-shopping-cart"></i></span>
        </div>
        <div class="stat-value"><?php echo formatNumber($view_all ? $totalPurchased : $todayPurchased); ?> KG</div>
        <div class="stat-subtitle">
            <?php 
            if ($view_all) {
                echo 'All time purchases';
            } elseif ($selected_date === getCurrentDate()) {
                echo 'Purchased today';
            } else {
                echo 'On ' . formatDate($selected_date);
            }
            ?>
        </div>
    </div>
    
    <div class="stat-card warning">
        <div class="stat-header">
            <span class="stat-title"><?php echo $view_all ? 'Total' : ($selected_date === getCurrentDate() ? 'Today\'s' : 'Day\'s'); ?> Sold</span>
            <span class="stat-icon"><i class="fas fa-cash-register"></i></span>
        </div>
        <div class="stat-value"><?php echo formatNumber($view_all ? $totalSold : $todaySold); ?> KG</div>
        <div class="stat-subtitle">
            <?php 
            if ($view_all) {
                echo 'All time sales';
            } elseif ($selected_date === getCurrentDate()) {
                echo 'Sold today';
            } else {
                echo 'On ' . formatDate($selected_date);
            }
            ?>
        </div>
    </div>
    
    <div class="stat-card danger">
        <div class="stat-header">
            <span class="stat-title"><?php echo $view_all ? 'Total' : ($selected_date === getCurrentDate() ? 'Today\'s' : 'Day\'s'); ?> Water Loss</span>
            <span class="stat-icon"><i class="fas fa-tint"></i></span>
        </div>
        <div class="stat-value"><?php echo formatNumber($view_all ? $totalWaterLoss : $todayWaterLoss); ?> KG</div>
        <div class="stat-subtitle">
            <?php if ($view_all): ?>
                <?php echo number_format($waterLossPercentage, 2); ?>% of purchases<br>
            <?php endif; ?>
            <strong style="color: #dc2626;">= <?php echo formatMoney($view_all ? $totalWaterLossAmount : $todayWaterLossAmount); ?></strong>
        </div>
    </div>
    
    <div class="stat-card success">
        <div class="stat-header">
            <span class="stat-title">Current Stock</span>
            <span class="stat-icon"><i class="fas fa-boxes"></i></span>
        </div>
        <div class="stat-value"><?php echo formatNumber($actualStock); ?> KG</div>
        <div class="stat-subtitle">Available inventory</div>
    </div>
</div>

<!-- Stock Calculation Breakdown -->
<div class="card">
    <div class="card-header">
        <h2 class="card-title">
            <?php 
            if ($view_all) {
                echo 'Stock Calculation (All Time)';
            } elseif ($selected_date === getCurrentDate()) {
                echo 'Today\'s Stock Movement';
            } else {
                echo 'Stock Movement on ' . formatDate($selected_date);
            }
            ?>
        </h2>
    </div>
    
    <div class="table-responsive">
        <table>
            <tbody>
                <tr>
                    <td><strong>Purchased</strong></td>
                    <td style="text-align: right; color: #10b981; font-size: 18px;">
                        <strong>+<?php echo formatNumber($view_all ? $totalPurchased : $todayPurchased); ?> KG</strong>
                    </td>
                </tr>
                <tr>
                    <td style="padding-left: 30px;">Sold</td>
                    <td style="text-align: right; color: #ef4444;">
                        -<?php echo formatNumber($view_all ? $totalSold : $todaySold); ?> KG
                    </td>
                </tr>
                <tr>
                    <td style="padding-left: 30px;">Water Loss</td>
                    <td style="text-align: right; color: #f59e0b;">
                        -<?php echo formatNumber($view_all ? $totalWaterLoss : $todayWaterLoss); ?> KG 
                        <span style="color: #dc2626;">(<?php echo formatMoney($view_all ? $totalWaterLossAmount : $todayWaterLossAmount); ?>)</span>
                    </td>
                </tr>
                <tr style="background: #dbeafe; font-size: 18px;">
                    <td><strong>Net Movement</strong></td>
                    <td style="text-align: right;">
                        <strong style="color: <?php 
                            $netMovement = ($view_all ? $totalPurchased : $todayPurchased) - ($view_all ? $totalSold : $todaySold) - ($view_all ? $totalWaterLoss : $todayWaterLoss);
                            echo $netMovement >= 0 ? '#10b981' : '#ef4444'; 
                        ?>;">
                            <?php echo formatNumber($netMovement); ?> KG
                        </strong>
                    </td>
                </tr>
                <?php if (!$view_all): ?>
                <tr style="background: #f0fdf4; font-size: 20px; border-top: 2px solid #10b981;">
                    <td><strong>Current Total Stock</strong></td>
                    <td style="text-align: right;">
                        <strong style="color: #10b981;"><?php echo formatNumber($currentStock); ?> KG</strong>
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Record Water Loss Form -->
<div class="card">
    <div class="card-header">
        <h2 class="card-title">Record Water Loss</h2>
    </div>
    
    <?php if ($error): ?>
        <div class="alert alert-error"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <div class="alert alert-info">
        <strong><i class="fas fa-info-circle"></i> About Water Loss:</strong><br>
        Water loss occurs when chicken loses weight due to moisture evaporation during storage. 
        Record the actual weight lost to maintain accurate stock levels.<br>
        <strong>Note:</strong> You can only record water loss on dates when purchases were made. 
        The system will automatically calculate the monetary value based on the average purchase price for that day.
    </div>
    
    <form method="POST" action="">
        <input type="hidden" name="action" value="record_water_loss">
        
        <div class="form-row">
            <div class="form-group">
                <label for="date">Date *</label>
                <input type="date" name="date" id="date" class="form-control" 
                       value="<?php echo getCurrentDate(); ?>" required>
            </div>
            
            <div class="form-group">
                <label for="water_loss">Water Loss (KG) *</label>
                <input type="number" name="water_loss" id="water_loss" class="form-control" 
                       step="0.01" min="0" placeholder="e.g., 5.50" required>
            </div>
            
            <div class="form-group">
                <label for="notes">Notes</label>
                <input type="text" name="notes" id="notes" class="form-control" 
                       placeholder="Optional notes">
            </div>
        </div>
        
        <div class="btn-group">
            <button type="submit" class="btn btn-primary">Record Water Loss</button>
            <button type="reset" class="btn btn-secondary">Clear Form</button>
        </div>
    </form>
</div>

<!-- Stock Movement (Last 7 Days) -->
<?php if (count($stockMovementData) > 0): ?>
<div class="card">
    <div class="card-header">
        <h2 class="card-title">Stock Movement (Last 7 Days)</h2>
    </div>
    
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Purchased</th>
                    <th>Sold</th>
                    <th>Net Change</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($stockMovementData as $movement): ?>
                <tr>
                    <td><strong><?php echo formatDate($movement['date']); ?></strong></td>
                    <td style="color: #10b981;">+<?php echo formatNumber($movement['purchased']); ?> KG</td>
                    <td style="color: #ef4444;">-<?php echo formatNumber($movement['sold']); ?> KG</td>
                    <td>
                        <strong style="color: <?php echo $movement['net'] >= 0 ? '#10b981' : '#ef4444'; ?>;">
                            <?php echo $movement['net'] >= 0 ? '+' : ''; ?><?php echo formatNumber($movement['net']); ?> KG
                        </strong>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<!-- Water Loss History -->
<div class="card">
    <div class="card-header" style="display: flex; justify-content: space-between; align-items: center;">
        <h2 class="card-title">
            <?php 
            if ($view_all) {
                echo 'All Water Loss Records';
            } elseif ($selected_date === getCurrentDate()) {
                echo 'Today\'s Water Loss';
            } else {
                echo 'Water Loss on ' . formatDate($selected_date);
            }
            ?>
        </h2>
        <div style="display: flex; gap: 10px; align-items: center;">
            <?php if (!$view_all): ?>
                <input type="date" value="<?php echo $selected_date; ?>" 
                       onchange="window.location.href='inventory.php?date=' + this.value" 
                       class="form-control" style="width: 160px; padding: 8px;">
                <a href="inventory.php?view_all=1" class="btn btn-secondary" style="white-space: nowrap;">
                    <i class="fas fa-list"></i> View All
                </a>
            <?php else: ?>
                <a href="inventory.php" class="btn btn-primary" style="white-space: nowrap;">
                    <i class="fas fa-calendar-day"></i> Today's View
                </a>
            <?php endif; ?>
        </div>
    </div>
    
    <?php if (mysqli_num_rows($inventoryRecords) > 0): ?>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Water Loss (KG)</th>
                    <th>Amount Lost</th>
                    <th>Notes</th>
                    <th>Recorded At</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($record = mysqli_fetch_assoc($inventoryRecords)): ?>
                <tr>
                    <td><?php echo formatDate($record['date']); ?></td>
                    <td><strong style="color: #f59e0b;"><?php echo formatNumber($record['water_loss']); ?> KG</strong></td>
                    <td><strong style="color: #dc2626;"><?php echo formatMoney($record['amount_lost']); ?></strong></td>
                    <td><?php echo htmlspecialchars($record['notes'] ?: '-'); ?></td>
                    <td><?php echo formatDateTime($record['created_at']); ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
    <div class="empty-state">
        <div class="icon"><i class="fas fa-boxes"></i></div>
        <h3>No Water Loss Recorded</h3>
        <p>Start recording water loss to track inventory accurately.</p>
    </div>
    <?php endif; ?>
</div>

<!-- Stock Alert -->
<?php if ($actualStock < 10): ?>
<div class="alert alert-warning">
    <strong><i class="fas fa-exclamation-triangle"></i> Low Stock Alert!</strong><br>
    Current stock is very low (<?php echo formatNumber($actualStock); ?> KG). Consider purchasing more inventory.
</div>
<?php elseif ($actualStock < 50): ?>
<div class="alert alert-info">
    <strong>ℹ️ Stock Notice:</strong><br>
    Current stock is moderate (<?php echo formatNumber($actualStock); ?> KG). Monitor stock levels closely.
</div>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>
