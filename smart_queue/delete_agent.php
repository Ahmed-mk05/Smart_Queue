<?php
include 'db.php';
$conn = connect_db();

if (isset($_GET['id'])) {
    $stmt = $conn->prepare("DELETE FROM user WHERE idUser = ? AND role = 'agent'");
    $stmt->execute([$_GET['id']]);
}
header("Location: manage_agents.php");
?>