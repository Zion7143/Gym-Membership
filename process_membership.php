<?php
require_once 'config/database.php';
redirectIfNotLoggedIn();
include 'includes/header.php';

// Process payment
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['record_payment'])) {
    $member_id = $_POST['member_id'];
    $amount = $_POST['amount'];
    $payment_date = $_POST['payment_date'];
    
    $stmt = $pdo->prepare("INSERT INTO payments (member_id, amount, payment_date) VALUES (?, ?, ?)");
    $stmt->execute([$member_id, $amount, $payment_date]);
    $_SESSION['message'] = "Payment recorded successfully!";
    header("Location: payments.php");
    exit();
}

// Get payments with member details
$stmt = $pdo->query("
    SELECT p.*, m.full_name, m.contact_number 
    FROM payments p 
    JOIN members m ON p.member_id = m.member_id 
    ORDER BY p.payment_date DESC
");
$payments = $stmt->fetchAll();

// Get all members for dropdown
$members = $pdo->query("SELECT * FROM members ORDER BY full_name")->fetchAll();
?>

<div class="card">
    <div class="card-header">
        <div class="row">
            <div class="col-md-6">
                <h5 class="mb-0">Payment Records</h5>
            </div>
            <div class="col-md-6 text-end">
                <button type="button" class="btn btn-light btn-sm" data-bs-toggle="modal" data-bs-target="#paymentModal">
                    <i class="fas fa-plus"></i> Record Payment
                </button>
            </div>
        </div>
    </div>
    <div class="card-body">
        <?php if (isset($_SESSION['message'])): ?>
            <div class="alert alert-success"><?php echo $_SESSION['message']; unset($_SESSION['message']); ?></div>
        <?php endif; ?>
        
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Member Name</th>
                        <th>Contact Number</th>
                        <th>Amount</th>
                        <th>Payment Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($payments as $payment): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($payment['full_name']); ?></td>
                        <td><?php echo htmlspecialchars($payment['contact_number']); ?></td>
                        <td>₱<?php echo number_format($payment['amount'], 2); ?></td>
                        <td><?php echo $payment['payment_date']; ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (count($payments) == 0): ?>
                    <tr>
                        <td colspan="4" class="text-center">No payment records found.</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Record Payment Modal -->
<div class="modal fade" id="paymentModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Record Payment</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="member_id" class="form-label">Member</label>
                        <select name="member_id" class="form-control" required>
                            <option value="">Select Member</option>
                            <?php foreach ($members as $member): ?>
                            <option value="<?php echo $member['member_id']; ?>">
                                <?php echo htmlspecialchars($member['full_name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="amount" class="form-label">Amount (₱)</label>
                        <input type="number" step="0.01" name="amount" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label for="payment_date" class="form-label">Payment Date</label>
                        <input type="date" name="payment_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="record_payment" class="btn btn-primary">Record Payment</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>