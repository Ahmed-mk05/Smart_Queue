<?php
include 'db.php';
$conn = connect_db();

if(isset($_GET['id'])) {
    $id = $_GET['id'];
    $stmt = $conn->prepare("DELETE FROM service WHERE idService = ?");
    $stmt->execute([$id]);
}
header("Location: manage_services.php");
?>