<?php
require_once 'config/database.php';
redirectIfNotLoggedIn();
include 'includes/header.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = $_POST['full_name'];
    $contact_number = $_POST['contact_number'];
    $address = $_POST['address'];
    
    $stmt = $pdo->prepare("INSERT INTO members (full_name, contact_number, address) VALUES (?, ?, ?)");
    if ($stmt->execute([$full_name, $contact_number, $address])) {
        $_SESSION['message'] = "Member added successfully!";
        header("Location: members.php");
        exit();
    } else {
        $error = "Failed to add member.";
    }
}
?>

<div class="card">
    <div class="card-header">
        <h5 class="mb-0">Add New Member</h5>
    </div>
    <div class="card-body">
        <?php if (isset($error)): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="mb-3">
                <label for="full_name" class="form-label">Full Name *</label>
                <input type="text" class="form-control" id="full_name" name="full_name" required>
            </div>
            <div class="mb-3">
                <label for="contact_number" class="form-label">Contact Number</label>
                <input type="text" class="form-control" id="contact_number" name="contact_number">
            </div>
            <div class="mb-3">
                <label for="address" class="form-label">Address</label>
                <textarea class="form-control" id="address" name="address" rows="3"></textarea>
            </div>
            <button type="submit" class="btn btn-primary">Save Member</button>
            <a href="members.php" class="btn btn-secondary">Cancel</a>
        </form>
    </div>
</div>

<?php include 'includes/footer.php'; ?>