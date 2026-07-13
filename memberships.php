<?php
require_once 'config/database.php';
redirectIfNotLoggedIn();
include 'includes/header.php';

// Handle renewal
if (isset($_GET['renew'])) {
    $membership_id = $_GET['renew'];
    
    $stmt = $pdo->prepare("SELECT * FROM memberships WHERE membership_id = ?");
    $stmt->execute([$membership_id]);
    $membership = $stmt->fetch();
    
    if ($membership) {
        $new_end_date = date('Y-m-d', strtotime($membership['end_date'] . ' +1 month'));
        $stmt = $pdo->prepare("UPDATE memberships SET end_date = ?, status = 'Active' WHERE membership_id = ?");
        $stmt->execute([$new_end_date, $membership_id]);
        $_SESSION['message'] = "Membership renewed successfully!";
    }
    header("Location: memberships.php");
    exit();
}

// Get all memberships with member details
$stmt = $pdo->query("
    SELECT ms.*, m.full_name, m.contact_number 
    FROM memberships ms 
    JOIN members m ON ms.member_id = m.member_id 
    ORDER BY ms.end_date ASC
");
$memberships = $stmt->fetchAll();

// Get members without active membership
$stmt = $pdo->query("
    SELECT * FROM members 
    WHERE member_id NOT IN (
        SELECT member_id FROM memberships WHERE status = 'Active'
    )
    ORDER BY full_name
");
$inactive_members = $stmt->fetchAll();
?>

<div class="card">
    <div class="card-header">
        <div class="row">
            <div class="col-md-6">
                <h5 class="mb-0">Membership Management</h5>
            </div>
            <div class="col-md-6 text-end">
                <button type="button" class="btn btn-light btn-sm" data-bs-toggle="modal" data-bs-target="#addMembershipModal">
                    <i class="fas fa-plus"></i> Add Membership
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
                        <th>Plan Type</th>
                        <th>Start Date</th>
                        <th>End Date</th>
                        <th>Status</th>
                        <th>Days Remaining</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($memberships as $ms):
                        $days_remaining = (strtotime($ms['end_date']) - strtotime(date('Y-m-d'))) / 86400;
                        $status_class = $ms['status'] == 'Active' ? 'success' : 'danger';
                        $status_text = $ms['status'];
                        $badge_class = $days_remaining <= 7 && $ms['status'] == 'Active' ? 'warning' : $status_class;
                    ?>
                    <tr>
                        <td><?php echo htmlspecialchars($ms['full_name']); ?></td>
                        <td><?php echo $ms['plan_type']; ?></td>
                        <td><?php echo $ms['start_date']; ?></td>
                        <td><?php echo $ms['end_date']; ?></td>
                        <td>
                            <span class="badge bg-<?php echo $badge_class; ?>">
                                <?php echo $status_text; ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($ms['status'] == 'Active'): ?>
                                <?php echo max(0, floor($days_remaining)); ?> days
                            <?php else: ?>
                                Expired
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($ms['status'] == 'Active'): ?>
                                <a href="memberships.php?renew=<?php echo $ms['membership_id']; ?>" class="btn btn-sm btn-primary">Renew</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Membership Modal -->
<div class="modal fade" id="addMembershipModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add New Membership</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="process_membership.php" method="POST">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="member_id" class="form-label">Member</label>
                        <select name="member_id" class="form-control" required>
                            <option value="">Select Member</option>
                            <?php foreach ($inactive_members as $member): ?>
                            <option value="<?php echo $member['member_id']; ?>">
                                <?php echo htmlspecialchars($member['full_name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="plan_type" class="form-label">Plan Type</label>
                        <select name="plan_type" class="form-control" required>
                            <option value="Monthly">Monthly - ₱500</option>
                            <option value="Quarterly">Quarterly - ₱1,350 (Save 10%)</option>
                            <option value="Yearly">Yearly - ₱5,000 (Save 17%)</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="start_date" class="form-label">Start Date</label>
                        <input type="date" name="start_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Membership</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>