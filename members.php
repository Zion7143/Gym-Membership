<?php
require_once 'config/database.php';
redirectIfNotLoggedIn();
include 'includes/header.php';

// Search functionality
$search = isset($_GET['search']) ? $_GET['search'] : '';
$query = "SELECT * FROM members";
if ($search) {
    $query .= " WHERE full_name LIKE :search OR contact_number LIKE :search";
}
$query .= " ORDER BY date_registered DESC";
$stmt = $pdo->prepare($query);
if ($search) {
    $stmt->execute(['search' => "%$search%"]);
} else {
    $stmt->execute();
}
$members = $stmt->fetchAll();
?>

<div class="card">
    <div class="card-header">
        <div class="row">
            <div class="col-md-6">
                <h5 class="mb-0">Members List</h5>
            </div>
            <div class="col-md-6 text-end">
                <a href="add_member.php" class="btn btn-light btn-sm">
                    <i class="fas fa-plus"></i> Add New Member
                </a>
            </div>
        </div>
    </div>
    <div class="card-body">
        <form method="GET" class="mb-3">
            <div class="input-group">
                <input type="text" name="search" class="form-control" placeholder="Search by name or contact..." value="<?php echo htmlspecialchars($search); ?>">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-search"></i> Search
                </button>
                <?php if ($search): ?>
                    <a href="members.php" class="btn btn-secondary">Clear</a>
                <?php endif; ?>
            </div>
        </form>
        
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Full Name</th>
                        <th>Contact Number</th>
                        <th>Address</th>
                        <th>Date Registered</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($members as $member): ?>
                    <tr>
                        <td><?php echo $member['member_id']; ?></td>
                        <td><?php echo htmlspecialchars($member['full_name']); ?></td>
                        <td><?php echo htmlspecialchars($member['contact_number']); ?></td>
                        <td><?php echo htmlspecialchars($member['address']); ?></td>
                        <td><?php echo $member['date_registered']; ?></td>
                        <td>
                            <a href="edit_member.php?id=<?php echo $member['member_id']; ?>" class="btn btn-sm btn-warning">
                                <i class="fas fa-edit"></i>
                            </a>
                            <a href="delete_member.php?id=<?php echo $member['member_id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure?')">
                                <i class="fas fa-trash"></i>
                            </a>
                            <a href="attendance.php?checkin=<?php echo $member['member_id']; ?>" class="btn btn-sm btn-success">
                                <i class="fas fa-clock"></i> Check-in
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>