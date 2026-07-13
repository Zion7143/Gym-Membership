<?php
require_once 'config/database.php';
redirectIfNotLoggedIn();

$id = $_GET['id'] ?? 0;
$stmt = $pdo->prepare("DELETE FROM members WHERE member_id = ?");
$stmt->execute([$id]);

$_SESSION['message'] = "Member deleted successfully!";
header("Location: members.php");
exit();
?>