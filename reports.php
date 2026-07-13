<?php
require_once 'config/database.php';
redirectIfNotLoggedIn();
include 'includes/header.php';

// Get report parameters
$report_type = isset($_GET['report_type']) ? $_GET['report_type'] : 'members';
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-t');

$report_data = [];
$total = 0;
$error_message = '';
$report_title = ''; // Initialize the variable HERE

try {
    // Generate report based on type
    if ($report_type == 'members') {
        $stmt = $pdo->query("SELECT * FROM members ORDER BY date_registered DESC");
        $report_data = $stmt->fetchAll();
        $report_title = "Members Report";
    } elseif ($report_type == 'payments') {
        $stmt = $pdo->prepare("
            SELECT p.*, m.full_name 
            FROM payments p 
            JOIN members m ON p.member_id = m.member_id 
            WHERE p.payment_date BETWEEN ? AND ?
            ORDER BY p.payment_date DESC
        ");
        $stmt->execute([$start_date, $end_date]);
        $report_data = $stmt->fetchAll();
        $report_title = "Payments Report ($start_date to $end_date)";
        
        // Calculate total
        $total = array_sum(array_column($report_data, 'amount'));
    } elseif ($report_type == 'attendance') {
        $stmt = $pdo->prepare("
            SELECT a.*, m.full_name 
            FROM attendance a 
            JOIN members m ON a.member_id = m.member_id 
            WHERE DATE(a.check_in) BETWEEN ? AND ?
            ORDER BY a.check_in DESC
        ");
        $stmt->execute([$start_date, $end_date]);
        $report_data = $stmt->fetchAll();
        $report_title = "Attendance Report ($start_date to $end_date)";
    } elseif ($report_type == 'memberships') {
        $stmt = $pdo->prepare("
            SELECT ms.*, m.full_name 
            FROM memberships ms 
            JOIN members m ON ms.member_id = m.member_id 
            WHERE (ms.end_date BETWEEN ? AND ?) OR (ms.start_date BETWEEN ? AND ?)
            ORDER BY ms.end_date ASC
        ");
        $stmt->execute([$start_date, $end_date, $start_date, $end_date]);
        $report_data = $stmt->fetchAll();
        $report_title = "Membership Report ($start_date to $end_date)";
    } else {
        // Fallback for unexpected report_type
        $report_title = "Report";
    }
} catch (PDOException $e) {
    $error_message = "Database error: " . $e->getMessage();
    $report_title = "Error Loading Report"; // Set a default title on error
}
?>

<div class="card">
    <div class="card-header">
        <h5 class="mb-0">Reports</h5>
    </div>
    <div class="card-body">
        <?php if ($error_message): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error_message); ?></div>
        <?php endif; ?>
        
        <form method="GET" class="row mb-4">
            <div class="col-md-3">
                <label>Report Type</label>
                <select name="report_type" class="form-control">
                    <option value="members" <?php echo $report_type == 'members' ? 'selected' : ''; ?>>Members</option>
                    <option value="payments" <?php echo $report_type == 'payments' ? 'selected' : ''; ?>>Payments</option>
                    <option value="attendance" <?php echo $report_type == 'attendance' ? 'selected' : ''; ?>>Attendance</option>
                    <option value="memberships" <?php echo $report_type == 'memberships' ? 'selected' : ''; ?>>Memberships</option>
                </select>
            </div>
            <?php if ($report_type != 'members'): ?>
            <div class="col-md-3">
                <label>Start Date</label>
                <input type="date" name="start_date" class="form-control" value="<?php echo htmlspecialchars($start_date); ?>">
            </div>
            <div class="col-md-3">
                <label>End Date</label>
                <input type="date" name="end_date" class="form-control" value="<?php echo htmlspecialchars($end_date); ?>">
            </div>
            <?php endif; ?>
            <div class="col-md-3">
                <label>&nbsp;</label>
                <button type="submit" class="btn btn-primary form-control">Generate Report</button>
            </div>
        </form>
        
        <?php if (!empty($report_title)): ?>
            <h4><?php echo htmlspecialchars($report_title); ?></h4>
        <?php endif; ?>
        
        <?php if ($report_type == 'payments' && $total > 0): ?>
            <div class="alert alert-info">
                <strong>Total Revenue:</strong> ₱<?php echo number_format($total, 2); ?>
            </div>
        <?php endif; ?>
        
        <div class="table-responsive">
            <table class="table table-bordered">
                <thead>
                    <tr>
                        <?php if ($report_type == 'members'): ?>
                            <th>ID</th>
                            <th>Full Name</th>
                            <th>Contact</th>
                            <th>Address</th>
                            <th>Date Registered</th>
                        <?php elseif ($report_type == 'payments'): ?>
                            <th>Member</th>
                            <th>Amount</th>
                            <th>Payment Date</th>
                        <?php elseif ($report_type == 'attendance'): ?>
                            <th>Member</th>
                            <th>Check-in Time</th>
                        <?php elseif ($report_type == 'memberships'): ?>
                            <th>Member</th>
                            <th>Plan Type</th>
                            <th>Start Date</th>
                            <th>End Date</th>
                            <th>Status</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($report_data) > 0): ?>
                        <?php foreach ($report_data as $row): ?>
                        <tr>
                            <?php if ($report_type == 'members'): ?>
                                <td><?php echo htmlspecialchars($row['member_id']); ?></td>
                                <td><?php echo htmlspecialchars($row['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($row['contact_number']); ?></td>
                                <td><?php echo htmlspecialchars($row['address']); ?></td>
                                <td><?php echo htmlspecialchars($row['date_registered']); ?></td>
                            <?php elseif ($report_type == 'payments'): ?>
                                <td><?php echo htmlspecialchars($row['full_name']); ?></td>
                                <td>₱<?php echo number_format($row['amount'], 2); ?></td>
                                <td><?php echo htmlspecialchars($row['payment_date']); ?></td>
                            <?php elseif ($report_type == 'attendance'): ?>
                                <td><?php echo htmlspecialchars($row['full_name']); ?></td>
                                <td><?php echo date('Y-m-d h:i A', strtotime($row['check_in'])); ?></td>
                            <?php elseif ($report_type == 'memberships'): ?>
                                <td><?php echo htmlspecialchars($row['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($row['plan_type']); ?></td>
                                <td><?php echo htmlspecialchars($row['start_date']); ?></td>
                                <td><?php echo htmlspecialchars($row['end_date']); ?></td>
                                <td>
                                    <span class="badge bg-<?php echo $row['status'] == 'Active' ? 'success' : 'danger'; ?>">
                                        <?php echo htmlspecialchars($row['status']); ?>
                                    </span>
                                </td>
                            <?php endif; ?>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="text-center">No data available.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <button onclick="window.print()" class="btn btn-secondary">
            <i class="fas fa-print"></i> Print Report
        </button>
    </div>
</div>

<?php include 'includes/footer.php'; ?>