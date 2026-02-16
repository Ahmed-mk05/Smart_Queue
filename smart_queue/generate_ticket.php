<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
include 'db.php';
$conn = connect_db();

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['idService'])) {
    $idService = $_POST['idService'];
    
    // حساب الرقم التالي
    $stmt = $conn->prepare("SELECT MAX(numero) as last FROM ticket WHERE idService = ? AND DATE(dateTicket) = CURDATE()");
    $stmt->execute([$idService]);
    $row = $stmt->fetch();
    $next_num = ($row['last'] ?? 0) + 1;

    // إدخال التذكرة
    $ins = $conn->prepare("INSERT INTO ticket (numero, dateTicket, statusTicket, idService) VALUES (?, NOW(), 'en attente', ?)");
    if ($ins->execute([$next_num, $idService])) {
        echo json_encode(["status" => "success", "numero" => $next_num]);
    }
}
?>