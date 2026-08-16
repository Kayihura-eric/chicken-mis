<?php
/**
 * Purchases Management Page
 * Record chicken purchases from suppliers
 */

$page_title = 'Purchases';
include '../includes/header.php';

$success = '';
$error = '';

// Handle delete purchase
if (isset($_GET['delete_id'])) {
    $delete_id = (int)$_GET['delete_id'];
    $deleteQuery = "DELETE FROM purchases WHERE id = ?";
    $stmt = mysqli_prepare($conn, $deleteQuery);
    mysqli_stmt_bind_param($stmt, "i", $delete_id);
    
    if (mysqli_stmt_execute($stmt)) {
        setFlashMessage('success', 'Purchase deleted successfully!');
        header('Location: purchases.php');
        exit();
    } else {
        $error = 'Failed to delete purchase.';
    }
}

// Handle form submission for editing purchase
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit_purchase') {
    $purchase_id = sanitize($_POST['purchase_id'] ?? '');
    $supplier_id = sanitize($_POST['supplier_id'] ?? '');
    $purchase_date = sanitize($_POST['purchase_date'] ?? '');
    $quantity_kg = sanitize($_POST['quantity_kg'] ?? '');
    $price_per_kg = sanitize($_POST['price_per_kg'] ?? '');
    $notes = sanitize($_POST['notes'] ?? '');
    
    // Validate inputs
    $errors = validateRequired([
        'supplier' => $supplier_id,
        'purchase_date' => $purchase_date,
        'quantity_kg' => $quantity_kg,
        'price_per_kg' => $price_per_kg
    ]);
    
    if (empty($errors)) {
        // Calculate total amount
        $total_amount = $quantity_kg * $price_per_kg;
        
        // Update purchase record
        $query = "UPDATE purchases SET supplier_id = ?, purchase_date = ?, quantity_kg = ?, price_per_kg = ?, total_amount = ?, notes = ? WHERE id = ?";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "isdddsi", $supplier_id, $purchase_date, $quantity_kg, $price_per_kg, $total_amount, $notes, $purchase_id);
        
        if (mysqli_stmt_execute($stmt)) {
            setFlashMessage('success', 'Purchase updated successfully!');
            header('Location: purchases.php');
            exit();
        } else {
            $error = 'Failed to update purchase. Please try again.';
        }
    } else {
        $error = implode('<br>', $errors);
    }
}

// Handle form submission for adding new purchase
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_purchase') {
    $supplier_id = sanitize($_POST['supplier_id'] ?? '');
    $purchase_date = sanitize($_POST['purchase_date'] ?? '');
    $quantity_kg = sanitize($_POST['quantity_kg'] ?? '');
    $price_per_kg = sanitize($_POST['price_per_kg'] ?? '');
    $notes = sanitize($_POST['notes'] ?? '');
    
    // Validate inputs
    $errors = validateRequired([
        'supplier' => $supplier_id,
        'purchase_date' => $purchase_date,
        'quantity_kg' => $quantity_kg,
        'price_per_kg' => $price_per_kg
    ]);
    
    if (empty($errors)) {
        // Calculate total amount
        $total_amount = $quantity_kg * $price_per_kg;
        $user_id = getCurrentUserId();
        
        // Insert purchase record
        $query = "INSERT INTO purchases (supplier_id, purchase_date, quantity_kg, price_per_kg, total_amount, notes, user_id) 
                  VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "isdddsi", $supplier_id, $purchase_date, $quantity_kg, $price_per_kg, $total_amount, $notes, $user_id);
        
        if (mysqli_stmt_execute($stmt)) {
            setFlashMessage('success', 'Purchase recorded successfully!');
            header('Location: purchases.php');
            exit();
        } else {
            $error = 'Failed to record purchase. Please try again.';
        }
    } else {
        $error = implode('<br>', $errors);
    }
}

// Handle form submission for adding new supplier
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_supplier') {
    $supplier_name = sanitize($_POST['supplier_name'] ?? '');
    $contact_phone = sanitize($_POST['contact_phone'] ?? '');
    $contact_email = sanitize($_POST['contact_email'] ?? '');
    $address = sanitize($_POST['address'] ?? '');
    $supplier_notes = sanitize($_POST['supplier_notes'] ?? '');
    
    if (empty($supplier_name)) {
        $error = 'Supplier name is required';
    } else {
        $query = "INSERT INTO suppliers (supplier_name, contact_phone, address, notes) 
                  VALUES (?, ?, ?, ?)";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "sssss", $supplier_name, $contact_phone, $contact_email, $address, $supplier_notes);
        
        if (mysqli_stmt_execute($stmt)) {
            setFlashMessage('success', 'Supplier added successfully!');
            header('Location: purchases.php');
            exit();
        } else {
            $error = 'Failed to add supplier. Please try again.';
        }
    }
}

// Get all suppliers for dropdown
$suppliersQuery = "SELECT * FROM suppliers ORDER BY supplier_name ASC";
$suppliers = mysqli_query($conn, $suppliersQuery);

// Check if editing
$editPurchase = null;
if (isset($_GET['edit_id'])) {
    $edit_id = (int)$_GET['edit_id'];
    $editQuery = "SELECT * FROM purchases WHERE id = ?";
    $stmt = mysqli_prepare($conn, $editQuery);
    mysqli_stmt_bind_param($stmt, "i", $edit_id);
    mysqli_stmt_execute($stmt);
    $editResult = mysqli_stmt_get_result($stmt);
    $editPurchase = mysqli_fetch_assoc($editResult);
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
    $countQuery = "SELECT COUNT(*) as total FROM purchases";
    $purchasesQuery = "SELECT p.*, s.supplier_name 
                       FROM purchases p 
                       JOIN suppliers s ON p.supplier_id = s.id 
                       ORDER BY p.purchase_date DESC, p.created_at DESC 
                       LIMIT $per_page OFFSET $offset";
    $totalsQuery = "SELECT 
                        SUM(quantity_kg) as total_kg,
                        SUM(total_amount) as total_amount,
                        COUNT(*) as total_purchases
                    FROM purchases";
} else {
    $countQuery = "SELECT COUNT(*) as total FROM purchases WHERE purchase_date = '$selected_date'";
    $purchasesQuery = "SELECT p.*, s.supplier_name 
                       FROM purchases p 
                       JOIN suppliers s ON p.supplier_id = s.id 
                       WHERE p.purchase_date = '$selected_date'
                       ORDER BY p.created_at DESC 
                       LIMIT $per_page OFFSET $offset";
    $totalsQuery = "SELECT 
                        SUM(quantity_kg) as total_kg,
                        SUM(total_amount) as total_amount,
                        COUNT(*) as total_purchases
                    FROM purchases 
                    WHERE purchase_date = '$selected_date'";
}

// Get total count
$countResult = mysqli_query($conn, $countQuery);
$totalRecords = mysqli_fetch_assoc($countResult)['total'];

// Get purchases with supplier info
$purchases = mysqli_query($conn, $purchasesQuery);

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

.add-supplier-btn {
    background: #10b981;
    color: white;
    border: none;
    padding: 12px 20px;
    border-radius: 6px;
    font-size: 15px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s;
}

.add-supplier-btn:hover {
    background: #059669;
    transform: translateY(-1px);
}

.supplier-form-card {
    background: #f0fdf4;
    border: 2px solid #10b981;
    padding: 25px;
    border-radius: 10px;
    margin-bottom: 20px;
}

.supplier-form-card h3 {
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
    padding: 6px 12px;
    border-radius: 5px;
    text-decoration: none;
    font-size: 13px;
    font-weight: 600;
    display: inline-block;
    margin: 0 3px;
    transition: all 0.2s;
}

.action-btn.edit {
    background: #3b82f6;
    color: white;
}

.action-btn.edit:hover {
    background: #2563eb;
}

.action-btn.delete {
    background: #ef4444;
    color: white;
}

.action-btn.delete:hover {
    background: #dc2626;
}
</style>

<!-- Page Header -->
<div class="page-header">
    <h1><i class="fas fa-shopping-cart"></i> Purchases Management</h1>
</div>

<!-- Statistics -->
<div class="stats-row">
    <div class="stat-box">
        <div class="icon" style="color: #3b82f6;"><i class="fas fa-list"></i></div>
        <div class="label">Total Purchases</div>
        <div class="value"><?php echo number_format($totals['total_purchases']); ?></div>
    </div>
    
    <div class="stat-box">
        <div class="icon" style="color: #10b981;"><i class="fas fa-weight"></i></div>
        <div class="label">Total Quantity</div>
        <div class="value"><?php echo formatNumber($totals['total_kg']); ?> KG</div>
    </div>
    
    <div class="stat-box">
        <div class="icon" style="color: #f59e0b;"><i class="fas fa-money-bill-wave"></i></div>
        <div class="label">Total Spent</div>
        <div class="value"><?php echo formatMoney($totals['total_amount']); ?></div>
    </div>
</div>

<!-- Add New Supplier Form (Hidden by default) -->
<div class="supplier-form-card" id="supplierFormCard" style="display: none;">
    <h3><i class="fas fa-user-plus"></i> Add New Supplier</h3>
    
    <?php if ($error && isset($_POST['action']) && $_POST['action'] === 'add_supplier'): ?>
        <div class="alert alert-error"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <form method="POST" action="">
        <input type="hidden" name="action" value="add_supplier">
        
        <div class="form-row">
            <div class="form-group">
                <label for="supplier_name">Supplier Name *</label>
                <input type="text" name="supplier_name" id="supplier_name" class="form-control" 
                       placeholder="Enter supplier name" required>
            </div>
            
            <div class="form-group">
                <label for="contact_phone">Phone</label>
                <input type="tel" name="contact_phone" id="contact_phone" class="form-control" 
                       placeholder="e.g., 0788123456">
            </div>
        </div>
        
        <!-- <div class="form-row">
            <div class="form-group">
                <label for="contact_email">Email</label>
                <input type="email" name="contact_email" id="contact_email" class="form-control" 
                       placeholder="supplier@example.com">
            </div> -->
            
            <div class="form-group">
                <label for="address">Address</label>
                <input type="text" name="address" id="address" class="form-control" 
                       placeholder="Supplier address">
            </div>
        </div>
        
        <div class="form-group">
            <label for="supplier_notes">Notes</label>
            <textarea name="supplier_notes" id="supplier_notes" class="form-control" rows="2"
                      placeholder="Any notes about this supplier..."></textarea>
        </div>
        
        <div style="display: flex; gap: 10px;">
            <button type="submit" class="btn btn-success">
                <i class="fas fa-check"></i> Add Supplier
            </button>
            <button type="button" onclick="toggleSupplierForm()" class="btn btn-secondary">
                <i class="fas fa-times"></i> Cancel
            </button>
        </div>
    </form>
</div>

<!-- Record Purchase Form -->
<div class="form-card">
    <h3><i class="fas fa-plus-circle"></i> <?php echo $editPurchase ? 'Edit Purchase' : 'Record New Purchase'; ?></h3>
    
    <?php if ($error && (isset($_POST['action']) && ($_POST['action'] === 'add_purchase' || $_POST['action'] === 'edit_purchase'))): ?>
        <div class="alert alert-error"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <?php if ($editPurchase): ?>
        <div class="alert alert-info">
            <i class="fas fa-info-circle"></i> You are editing a purchase. <a href="purchases.php" style="color: #1e3a8a; font-weight: 600; text-decoration: underline;">Cancel editing</a>
        </div>
    <?php endif; ?>
    
    <form method="POST" action="" id="purchaseForm">
        <input type="hidden" name="action" value="<?php echo $editPurchase ? 'edit_purchase' : 'add_purchase'; ?>">
        <?php if ($editPurchase): ?>
            <input type="hidden" name="purchase_id" value="<?php echo $editPurchase['id']; ?>">
        <?php endif; ?>
        
        <div class="form-row">
            <div class="form-group">
                <label for="supplier_id">Supplier *</label>
                <select name="supplier_id" id="supplier_id" class="form-control" required>
                    <option value="">Select Supplier</option>
                    <?php 
                    mysqli_data_seek($suppliers, 0);
                    while ($supplier = mysqli_fetch_assoc($suppliers)): 
                    ?>
                        <option value="<?php echo $supplier['id']; ?>" <?php echo ($editPurchase && $editPurchase['supplier_id'] == $supplier['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($supplier['supplier_name']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label for="purchase_date">Purchase Date *</label>
                <input type="date" name="purchase_date" id="purchase_date" class="form-control" 
                       value="<?php echo $editPurchase ? $editPurchase['purchase_date'] : getCurrentDate(); ?>" required>
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label for="quantity_kg">Quantity (KG) *</label>
                <input type="number" name="quantity_kg" id="quantity_kg" class="form-control" 
                       step="0.01" min="0" placeholder="e.g., 100.50" 
                       value="<?php echo $editPurchase ? $editPurchase['quantity_kg'] : ''; ?>" required>
            </div>
            
            <div class="form-group">
                <label for="price_per_kg">Price per KG *</label>
                <input type="number" name="price_per_kg" id="price_per_kg" class="form-control" 
                       step="0.01" min="0" placeholder="e.g., 2500" 
                       value="<?php echo $editPurchase ? $editPurchase['price_per_kg'] : ''; ?>" required>
            </div>
            
            <div class="form-group">
                <label for="total_display">Total Amount</label>
                <input type="text" id="total_display" class="form-control" readonly 
                       style="background: #f1f5f9; font-weight: 700;" placeholder="Auto-calculated">
            </div>
        </div>
        
        <div class="form-group">
            <label for="notes">Notes (Optional)</label>
            <textarea name="notes" id="notes" class="form-control" rows="2"
                      placeholder="Any additional notes..."><?php echo $editPurchase ? htmlspecialchars($editPurchase['notes']) : ''; ?></textarea>
        </div>
        
        <div style="display: flex; gap: 10px;">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save"></i> <?php echo $editPurchase ? 'Update Purchase' : 'Record Purchase'; ?>
            </button>
            <?php if ($editPurchase): ?>
                <a href="purchases.php" class="btn btn-secondary">
                    <i class="fas fa-times"></i> Cancel
                </a>
            <?php else: ?>
                <button type="reset" class="btn btn-secondary">
                    <i class="fas fa-redo"></i> Clear Form
                </button>
                <button type="button" onclick="toggleSupplierForm()" class="btn btn-success">
                    <i class="fas fa-user-plus"></i> Add New Supplier
                </button>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- Purchases List -->
<div class="list-card">
    <div class="list-card-header">
        <h3>
            <i class="fas fa-history"></i> 
            <?php 
            if ($view_all) {
                echo 'All Purchases';
            } elseif ($selected_date === getCurrentDate()) {
                echo 'Today\'s Purchases';
            } else {
                echo 'Purchases on ' . formatDate($selected_date);
            }
            ?>
        </h3>
        <div style="display: flex; gap: 10px; align-items: center;">
            <?php if (!$view_all): ?>
                <input type="date" value="<?php echo $selected_date; ?>" 
                       onchange="window.location.href='purchases.php?date=' + this.value" 
                       class="form-control" style="width: 160px; padding: 8px;">
                <a href="purchases.php?view_all=1" class="btn btn-secondary" style="white-space: nowrap;">
                    <i class="fas fa-list"></i> View All
                </a>
            <?php else: ?>
                <a href="purchases.php" class="btn btn-primary" style="white-space: nowrap;">
                    <i class="fas fa-calendar-day"></i> Today's View
                </a>
            <?php endif; ?>
        </div>
    </div>
    
    <?php if (mysqli_num_rows($purchases) > 0): ?>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Supplier</th>
                    <th>Quantity (KG)</th>
                    <th>Price/KG</th>
                    <th>Total Amount</th>
                    <th>Notes</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($purchase = mysqli_fetch_assoc($purchases)): ?>
                <tr>
                    <td><?php echo formatDate($purchase['purchase_date']); ?></td>
                    <td><strong><?php echo htmlspecialchars($purchase['supplier_name']); ?></strong></td>
                    <td><?php echo formatNumber($purchase['quantity_kg']); ?> KG</td>
                    <td><?php echo formatMoney($purchase['price_per_kg']); ?></td>
                    <td><strong><?php echo formatMoney($purchase['total_amount']); ?></strong></td>
                    <td><?php echo htmlspecialchars($purchase['notes'] ?: '-'); ?></td>
                    <td>
                        <a href="purchases.php?edit_id=<?php echo $purchase['id']; ?>" class="action-btn edit">
                            <i class="fas fa-edit"></i> Edit
                        </a>
                        <a href="purchases.php?delete_id=<?php echo $purchase['id']; ?>" 
                           class="action-btn delete" 
                           onclick="return confirm('Are you sure you want to delete this purchase?');">
                            <i class="fas fa-trash"></i> Delete
                        </a>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    
    <?php echo paginate($totalRecords, $per_page, $page, 'purchases.php'); ?>
    
    <?php else: ?>
    <div class="empty-box">
        <i class="fas fa-inbox"></i>
        <h3>No Purchases Yet</h3>
        <p>Start by recording your first chicken purchase above.</p>
    </div>
    <?php endif; ?>
</div>

<script>
// Toggle supplier form visibility
function toggleSupplierForm() {
    const form = document.getElementById('supplierFormCard');
    const isHidden = form.style.display === 'none';
    form.style.display = isHidden ? 'block' : 'none';
    
    // Scroll to form if showing
    if (isHidden) {
        form.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
}

// Auto-calculate total amount
document.getElementById('quantity_kg').addEventListener('input', calculateTotal);
document.getElementById('price_per_kg').addEventListener('input', calculateTotal);

function calculateTotal() {
    const quantity = parseFloat(document.getElementById('quantity_kg').value) || 0;
    const price = parseFloat(document.getElementById('price_per_kg').value) || 0;
    const total = quantity * price;
    
    document.getElementById('total_display').value = total > 0 ? total.toFixed(2) + ' RWF' : '';
}

// Calculate total on page load if editing
window.addEventListener('DOMContentLoaded', function() {
    calculateTotal();
});
</script>

<?php include '../includes/footer.php'; ?>
