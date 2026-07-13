<?php
require_once 'config/database.php';
redirectIfNotLoggedIn();
include 'includes/header.php';

// Handle check-in
if (isset($_GET['checkin'])) {
    $member_id = $_GET['checkin'];
    
    // Check if already checked in today
    $stmt = $pdo->prepare("SELECT * FROM attendance WHERE member_id = ? AND DATE(check_in) = CURDATE()");
    $stmt->execute([$member_id]);
    
    if ($stmt->rowCount() == 0) {
        $stmt = $pdo->prepare("INSERT INTO attendance (member_id) VALUES (?)");
        $stmt->execute([$member_id]);
        $_SESSION['message'] = "Check-in successful!";
    } else {
        $_SESSION['error'] = "Member already checked in today!";
    }
    header("Location: attendance.php");
    exit();
}

// Get date filter
$date_filter = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');
$stmt = $pdo->prepare("
    SELECT a.*, m.full_name, m.contact_number 
    FROM attendance a 
    JOIN members m ON a.member_id = m.member_id 
    WHERE DATE(a.check_in) = ?
    ORDER BY a.check_in DESC
");
$stmt->execute([$date_filter]);
$attendances = $stmt->fetchAll();

// Get all members for manual check-in
$members = $pdo->query("SELECT * FROM members ORDER BY full_name")->fetchAll();
?>

<div class="card">
    <div class="card-header">
        <h5 class="mb-0">Attendance Management</h5>
    </div>
    <div class="card-body">
        <?php if (isset($_SESSION['message'])): ?>
            <div class="alert alert-success"><?php echo $_SESSION['message']; unset($_SESSION['message']); ?></div>
        <?php endif; ?>
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
        <?php endif; ?>
        
        <form method="GET" class="row mb-3">
            <div class="col-md-4">
                <input type="date" name="date" class="form-control" value="<?php echo $date_filter; ?>">
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary">Filter</button>
            </div>
            <div class="col-md-6 text-end">
                <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#checkinModal">
                    <i class="fas fa-clock"></i> Manual Check-in
                </button>
            </div>
        </form>
        
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Member Name</th>
                        <th>Contact Number</th>
                        <th>Check-in Time</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($attendances as $att): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($att['full_name']); ?></td>
                        <td><?php echo htmlspecialchars($att['contact_number']); ?></td>
                        <td><?php echo date('h:i A', strtotime($att['check_in'])); ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (count($attendances) == 0): ?>
                    <tr>
                        <td colspan="3" class="text-center">No attendance records for this date.</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Check-in Modal -->
<div class="modal fade" id="checkinModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Manual Check-in</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form action="attendance.php" method="GET">
                    <div class="mb-3">
                        <label for="member_id" class="form-label">Select Member</label>
                        <select name="checkin" class="form-control" required>
                            <option value="">Select Member</option>
                            <?php foreach ($members as $member): ?>
                            <option value="<?php echo $member['member_id']; ?>">
                                <?php echo htmlspecialchars($member['full_name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary">Check-in</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>