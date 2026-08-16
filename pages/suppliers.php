<?php
/**
 * Suppliers Reminder Page
 * Manage farmer suppliers and track delivery dates
 */

$page_title = 'Farmer Suppliers & Reminders';
include '../includes/header.php';

$success = '';
$error = '';

// Handle form submission for adding new farmer supplier
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_farmer') {
    $farmer_name = sanitize($_POST['farmer_name'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $expected_delivery_date = sanitize($_POST['expected_delivery_date'] ?? '');
    $expected_quantity = sanitize($_POST['expected_quantity'] ?? '');
    $notes = sanitize($_POST['notes'] ?? '');
    
    // Validate inputs
    $errors = validateRequired([
        'farmer_name' => $farmer_name,
        'expected_delivery_date' => $expected_delivery_date
    ]);
    
    if (empty($errors)) {
        $query = "INSERT INTO farmer_suppliers (farmer_name, phone, expected_delivery_date, expected_quantity, notes) 
                  VALUES (?, ?, ?, ?, ?)";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "sssds", $farmer_name, $phone, $expected_delivery_date, $expected_quantity, $notes);
        
        if (mysqli_stmt_execute($stmt)) {
            setFlashMessage('success', 'Farmer supplier added successfully!');
            header('Location: suppliers.php');
            exit();
        } else {
            $error = 'Failed to add farmer supplier. Please try again.';
        }
    } else {
        $error = implode('<br>', $errors);
    }
}

// Handle status update
if (isset($_GET['update_status']) && isset($_GET['status'])) {
    $supplier_id = (int)$_GET['update_status'];
    $new_status = sanitize($_GET['status']);
    
    if (in_array($new_status, ['pending', 'delivered', 'cancelled'])) {
        $updateQuery = "UPDATE farmer_suppliers SET status = ?";
        $params = [$new_status];
        $types = "s";
        
        // If marking as delivered, set delivered_at timestamp
        if ($new_status === 'delivered') {
            $updateQuery .= ", delivered_at = NOW()";
        }
        
        $updateQuery .= " WHERE id = ?";
        $params[] = $supplier_id;
        $types .= "i";
        
        $stmt = mysqli_prepare($conn, $updateQuery);
        mysqli_stmt_bind_param($stmt, $types, ...$params);
        
        if (mysqli_stmt_execute($stmt)) {
            setFlashMessage('success', 'Status updated successfully!');
        } else {
            setFlashMessage('error', 'Failed to update status.');
        }
    }
    
    header('Location: suppliers.php');
    exit();
}

// Handle delete
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $delete_id = (int)$_GET['delete'];
    $deleteQuery = "DELETE FROM farmer_suppliers WHERE id = ?";
    $stmt = mysqli_prepare($conn, $deleteQuery);
    mysqli_stmt_bind_param($stmt, "i", $delete_id);
    
    if (mysqli_stmt_execute($stmt)) {
        setFlashMessage('success', 'Farmer supplier deleted successfully!');
    } else {
        setFlashMessage('error', 'Failed to delete supplier.');
    }
    header('Location: suppliers.php');
    exit();
}

// Get current date
$today = getCurrentDate();

// Get pending deliveries (upcoming and overdue)
$pendingQuery = "SELECT * FROM farmer_suppliers 
                 WHERE status = 'pending' 
                 ORDER BY expected_delivery_date ASC";
$pendingDeliveries = mysqli_query($conn, $pendingQuery);

// Get delivered suppliers
$deliveredQuery = "SELECT * FROM farmer_suppliers 
                   WHERE status = 'delivered' 
                   ORDER BY delivered_at DESC 
                   LIMIT 10";
$deliveredSuppliers = mysqli_query($conn, $deliveredQuery);

// Get cancelled suppliers
$cancelledQuery = "SELECT * FROM farmer_suppliers 
                   WHERE status = 'cancelled' 
                   ORDER BY created_at DESC 
                   LIMIT 10";
$cancelledSuppliers = mysqli_query($conn, $cancelledQuery);

// Calculate statistics
$statsQuery = "SELECT 
                   SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_count,
                   SUM(CASE WHEN status = 'delivered' THEN 1 ELSE 0 END) as delivered_count,
                   SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled_count,
                   SUM(CASE WHEN status = 'pending' THEN expected_quantity ELSE 0 END) as expected_quantity
               FROM farmer_suppliers";
$stats = mysqli_fetch_assoc(mysqli_query($conn, $statsQuery));

// Count overdue deliveries
$overdueQuery = "SELECT COUNT(*) as overdue_count 
                 FROM farmer_suppliers 
                 WHERE status = 'pending' AND expected_delivery_date < ?";
$stmt = mysqli_prepare($conn, $overdueQuery);
mysqli_stmt_bind_param($stmt, "s", $today);
mysqli_stmt_execute($stmt);
$overdueCount = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['overdue_count'];
?>

<!-- Statistics Cards -->
<div class="stats-grid">
    <div class="stat-card warning">
        <div class="stat-header">
            <span class="stat-title">Pending Deliveries</span>
            <span class="stat-icon">⏳</span>
        </div>
        <div class="stat-value"><?php echo number_format($stats['pending_count']); ?></div>
        <div class="stat-subtitle">Awaiting delivery</div>
    </div>
    
    <div class="stat-card danger">
        <div class="stat-header">
            <span class="stat-title">Overdue Deliveries</span>
            <span class="stat-icon"><i class="fas fa-exclamation-triangle"></i></span>
        </div>
        <div class="stat-value"><?php echo number_format($overdueCount); ?></div>
        <div class="stat-subtitle">Past expected date</div>
    </div>
    
    <div class="stat-card info">
        <div class="stat-header">
            <span class="stat-title">Expected Quantity</span>
            <span class="stat-icon"><i class="fas fa-boxes"></i></span>
        </div>
        <div class="stat-value"><?php echo formatNumber($stats['expected_quantity']); ?> KG</div>
        <div class="stat-subtitle">Total pending</div>
    </div>
    
    <div class="stat-card success">
        <div class="stat-header">
            <span class="stat-title">Delivered</span>
            <span class="stat-icon"><i class="fas fa-check-circle"></i></span>
        </div>
        <div class="stat-value"><?php echo number_format($stats['delivered_count']); ?></div>
        <div class="stat-subtitle">Completed deliveries</div>
    </div>
</div>

<!-- Add Farmer Supplier Form -->
<div class="card">
    <div class="card-header">
        <h2 class="card-title">Add New Farmer Supplier</h2>
    </div>
    
    <?php if ($error): ?>
        <div class="alert alert-error"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <form method="POST" action="">
        <input type="hidden" name="action" value="add_farmer">
        
        <div class="form-row">
            <div class="form-group">
                <label for="farmer_name">Farmer Name *</label>
                <input type="text" name="farmer_name" id="farmer_name" class="form-control" 
                       placeholder="Enter farmer name" required>
            </div>
            
            <div class="form-group">
                <label for="phone">Phone</label>
                <input type="tel" name="phone" id="phone" class="form-control" 
                       placeholder="e.g., 0788123456">
            </div>
            
            <div class="form-group">
                <label for="expected_delivery_date">Expected Delivery Date *</label>
                <input type="date" name="expected_delivery_date" id="expected_delivery_date" 
                       class="form-control" min="<?php echo $today; ?>" required>
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label for="expected_quantity">Expected Quantity (KG)</label>
                <input type="number" name="expected_quantity" id="expected_quantity" class="form-control" 
                       step="0.01" min="0" placeholder="e.g., 200">
            </div>
            
            <div class="form-group" style="grid-column: span 2;">
                <label for="notes">Notes</label>
                <input type="text" name="notes" id="notes" class="form-control" 
                       placeholder="Any additional information">
            </div>
        </div>
        
        <div class="btn-group">
            <button type="submit" class="btn btn-primary">Add Farmer Supplier</button>
            <button type="reset" class="btn btn-secondary">Clear Form</button>
        </div>
    </form>
</div>

<!-- Pending Deliveries -->
<div class="card">
    <div class="card-header">
        <h2 class="card-title">⏳ Pending Deliveries</h2>
    </div>
    
    <?php if (mysqli_num_rows($pendingDeliveries) > 0): ?>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Farmer Name</th>
                    <th>Phone</th>
                    <th>Expected Date</th>
                    <th>Days Until/Overdue</th>
                    <th>Expected Quantity</th>
                    <th>Notes</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                mysqli_data_seek($pendingDeliveries, 0);
                while ($delivery = mysqli_fetch_assoc($pendingDeliveries)): 
                    $expected_date = new DateTime($delivery['expected_delivery_date']);
                    $today_date = new DateTime($today);
                    $diff = $today_date->diff($expected_date);
                    $days_diff = (int)$diff->format('%r%a');
                    
                    $is_overdue = $days_diff < 0;
                    $is_today = $days_diff === 0;
                    $is_soon = $days_diff > 0 && $days_diff <= 3;
                ?>
                <tr style="<?php echo $is_overdue ? 'background: #fee2e2;' : ($is_today ? 'background: #fef3c7;' : ($is_soon ? 'background: #dbeafe;' : '')); ?>">
                    <td><strong><?php echo htmlspecialchars($delivery['farmer_name']); ?></strong></td>
                    <td><?php echo htmlspecialchars($delivery['phone'] ?: '-'); ?></td>
                    <td>
                        <strong><?php echo formatDate($delivery['expected_delivery_date']); ?></strong>
                    </td>
                    <td>
                        <?php if ($is_overdue): ?>
                            <span class="badge badge-danger"><?php echo abs($days_diff); ?> day(s) overdue</span>
                        <?php elseif ($is_today): ?>
                            <span class="badge badge-warning">TODAY</span>
                        <?php elseif ($is_soon): ?>
                            <span class="badge badge-info">In <?php echo $days_diff; ?> day(s)</span>
                        <?php else: ?>
                            <span class="text-muted">In <?php echo $days_diff; ?> day(s)</span>
                        <?php endif; ?>
                    </td>
                    <td><?php echo $delivery['expected_quantity'] ? formatNumber($delivery['expected_quantity']) . ' KG' : '-'; ?></td>
                    <td><?php echo htmlspecialchars($delivery['notes'] ?: '-'); ?></td>
                    <td>
                        <div style="display: flex; gap: 5px; flex-wrap: wrap;">
                            <a href="?update_status=<?php echo $delivery['id']; ?>&status=delivered" 
                               onclick="return confirm('Mark this delivery as received?')"
                               class="btn btn-success btn-sm">
                                ✓ Delivered
                            </a>
                            <a href="?update_status=<?php echo $delivery['id']; ?>&status=cancelled" 
                               onclick="return confirm('Cancel this delivery?')"
                               class="btn btn-warning btn-sm">
                                Cancel
                            </a>
                            <a href="?delete=<?php echo $delivery['id']; ?>" 
                               onclick="return confirm('Delete this supplier record?')"
                               class="btn btn-danger btn-sm">
                                Delete
                            </a>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
    <div class="empty-state">
        <div class="icon"><i class="fas fa-check-circle"></i></div>
        <h3>No Pending Deliveries</h3>
        <p>All deliveries are up to date!</p>
    </div>
    <?php endif; ?>
</div>

<!-- Two Column Layout for Delivered and Cancelled -->
<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
    
    <!-- Delivered Suppliers -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title"><i class="fas fa-check-circle"></i> Recently Delivered</h2>
        </div>
        
        <?php if (mysqli_num_rows($deliveredSuppliers) > 0): ?>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Farmer</th>
                        <th>Expected</th>
                        <th>Delivered</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($delivered = mysqli_fetch_assoc($deliveredSuppliers)): ?>
                    <tr>
                        <td>
                            <strong><?php echo htmlspecialchars($delivered['farmer_name']); ?></strong>
                            <?php if ($delivered['phone']): ?>
                                <br><small class="text-muted"><?php echo htmlspecialchars($delivered['phone']); ?></small>
                            <?php endif; ?>
                        </td>
                        <td><?php echo formatDate($delivered['expected_delivery_date']); ?></td>
                        <td>
                            <span class="badge badge-success">
                                <?php echo formatDate($delivered['delivered_at']); ?>
                            </span>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div class="empty-state">
            <p>No delivered suppliers yet</p>
        </div>
        <?php endif; ?>
    </div>
    
    <!-- Cancelled Suppliers -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">❌ Recently Cancelled</h2>
        </div>
        
        <?php if (mysqli_num_rows($cancelledSuppliers) > 0): ?>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Farmer</th>
                        <th>Expected Date</th>
                        <th>Notes</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($cancelled = mysqli_fetch_assoc($cancelledSuppliers)): ?>
                    <tr>
                        <td>
                            <strong><?php echo htmlspecialchars($cancelled['farmer_name']); ?></strong>
                            <?php if ($cancelled['phone']): ?>
                                <br><small class="text-muted"><?php echo htmlspecialchars($cancelled['phone']); ?></small>
                            <?php endif; ?>
                        </td>
                        <td><?php echo formatDate($cancelled['expected_delivery_date']); ?></td>
                        <td><?php echo htmlspecialchars($cancelled['notes'] ?: '-'); ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div class="empty-state">
            <p>No cancelled suppliers</p>
        </div>
        <?php endif; ?>
    </div>
    
</div>

<?php include '../includes/footer.php'; ?>
