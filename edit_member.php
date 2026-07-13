<?php
require_once 'config/database.php';
redirectIfNotLoggedIn();
include 'includes/header.php';

$id = $_GET['id'] ?? 0;
$stmt = $pdo->prepare("SELECT * FROM members WHERE member_id = ?");
$stmt->execute([$id]);
$member = $stmt->fetch();

if (!$member) {
    header("Location: members.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = $_POST['full_name'];
    $contact_number = $_POST['contact_number'];
    $address = $_POST['address'];
    
    $stmt = $pdo->prepare("UPDATE members SET full_name = ?, contact_number = ?, address = ? WHERE member_id = ?");
    if ($stmt->execute([$full_name, $contact_number, $address, $id])) {
        $_SESSION['message'] = "Member updated successfully!";
        header("Location: members.php");
        exit();
    } else {
        $error = "Failed to update member.";
    }
}
?>

<div class="card">
    <div class="card-header">
        <h5 class="mb-0">Edit Member</h5>
    </div>
    <div class="card-body">
        <?php if (isset($error)): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="mb-3">
                <label for="full_name" class="form-label">Full Name *</label>
                <input type="text" class="form-control" id="full_name" name="full_name" value="<?php echo htmlspecialchars($member['full_name']); ?>" required>
            </div>
            <div class="mb-3">
                <label for="contact_number" class="form-label">Contact Number</label>
                <input type="text" class="form-control" id="contact_number" name="contact_number" value="<?php echo htmlspecialchars($member['contact_number']); ?>">
            </div>
            <div class="mb-3">
                <label for="address" class="form-label">Address</label>
                <textarea class="form-control" id="address" name="address" rows="3"><?php echo htmlspecialchars($member['address']); ?></textarea>
            </div>
            <button type="submit" class="btn btn-primary">Update Member</button>
            <a href="members.php" class="btn btn-secondary">Cancel</a>
        </form>
    </div>
</div>

<?php include 'includes/footer.php'; ?>