<?php
require_once 'config/database.php';
redirectIfNotLoggedIn();
include 'includes/header.php';

// Get statistics
$stmt = $pdo->query("SELECT COUNT(*) as total FROM members");
$total_members = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM attendance WHERE DATE(check_in) = CURDATE()");
$today_attendance = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM memberships WHERE status = 'Active'");
$active_memberships = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT SUM(amount) as total FROM payments WHERE MONTH(payment_date) = MONTH(CURDATE())");
$monthly_revenue = $stmt->fetch()['total'] ?? 0;

// Recent members
$stmt = $pdo->query("SELECT * FROM members ORDER BY date_registered DESC LIMIT 5");
$recent_members = $stmt->fetchAll();

// Recent attendance
$stmt = $pdo->query("
    SELECT a.*, m.full_name 
    FROM attendance a 
    JOIN members m ON a.member_id = m.member_id 
    ORDER BY a.check_in DESC 
    LIMIT 5
");
$recent_attendance = $stmt->fetchAll();

// Expiring memberships (next 7 days)
$stmt = $pdo->query("
    SELECT ms.*, m.full_name 
    FROM memberships ms 
    JOIN members m ON ms.member_id = m.member_id 
    WHERE ms.status = 'Active' 
    AND ms.end_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)
    ORDER BY ms.end_date ASC
");
$expiring_memberships = $stmt->fetchAll();
?>

<div class="row">
    <div class="col-md-3 mb-4">
        <div class="card">
            <div class="card-body dashboard-stat">
                <i class="fas fa-users"></i>
                <h3><?php echo $total_members; ?></h3>
                <p class="text-muted">Total Members</p>
            </div>
        </div>
    </div>
    <div class="col-md-3 mb-4">
        <div class="card">
            <div class="card-body dashboard-stat">
                <i class="fas fa-clock"></i>
                <h3><?php echo $today_attendance; ?></h3>
                <p class="text-muted">Today's Attendance</p>
            </div>
        </div>
    </div>
    <div class="col-md-3 mb-4">
        <div class="card">
            <div class="card-body dashboard-stat">
                <i class="fas fa-id-card"></i>
                <h3><?php echo $active_memberships; ?></h3>
                <p class="text-muted">Active Memberships</p>
            </div>
        </div>
    </div>
    <div class="col-md-3 mb-4">
        <div class="card">
            <div class="card-body dashboard-stat">
                <i class="fas fa-money-bill"></i>
                <h3>₱<?php echo number_format($monthly_revenue, 2); ?></h3>
                <p class="text-muted">Monthly Revenue</p>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-6 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Recent Members</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Contact</th>
                                <th>Registered</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_members as $member): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($member['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($member['contact_number']); ?></td>
                                <td><?php echo $member['date_registered']; ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-6 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Recent Check-ins</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Member</th>
                                <th>Check-in Time</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_attendance as $att): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($att['full_name']); ?></td>
                                <td><?php echo date('M d, Y h:i A', strtotime($att['check_in'])); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if (count($expiring_memberships) > 0): ?>
<div class="row">
    <div class="col-12 mb-4">
        <div class="card">
            <div class="card-header bg-warning">
                <h5 class="mb-0">⚠️ Expiring Memberships (Next 7 Days)</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Member</th>
                                <th>Plan Type</th>
                                <th>End Date</th>
                                <th>Days Left</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($expiring_memberships as $ms): 
                                $days_left = (strtotime($ms['end_date']) - strtotime(date('Y-m-d'))) / 86400;
                            ?>
                            <tr>
                                <td><?php echo htmlspecialchars($ms['full_name']); ?></td>
                                <td><?php echo $ms['plan_type']; ?></td>
                                <td><?php echo $ms['end_date']; ?></td>
                                <td><?php echo $days_left; ?> days</td>
                                <td>
                                    <a href="memberships.php?renew=<?php echo $ms['membership_id']; ?>" class="btn btn-sm btn-primary">Renew</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>