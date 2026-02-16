<?php
include 'db.php';
$conn = connect_db();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user = $_POST['username'];
    $pass = $_POST['password'];
    $gui  = $_POST['guichet'];
    $idS  = $_POST['idService'];

    // إضافة الوكيل مع رقم الجيبي والخدمة
    $stmt = $conn->prepare("INSERT INTO user (username, password, role, guichet, idService) VALUES (?, ?, 'agent', ?, ?)");
    $stmt->execute([$user, $pass, $gui, $idS]);
    
    header("Location: manage_agents.php");
}
?>