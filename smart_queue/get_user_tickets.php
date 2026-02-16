<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");
include 'db.php';
$conn = connect_db();

$idCitoyen = $_POST['citoyen_id'] ?? null;

if ($idCitoyen) {
    // كنجيبو التيكيتات ديال هاد المواطن مع سمية الخدمة والـ prefix
    $stmt = $conn->prepare("
        SELECT 
            t.idTicket as id, 
            t.numero, 
            s.nomService as service_name, 
            s.prefix,
            t.statusTicket
        FROM ticket t 
        JOIN service s ON t.idService = s.idService 
        WHERE t.idCitoyen = ? AND t.statusTicket = 'en attente'
        ORDER BY t.idTicket DESC
    ");
    $stmt->execute([$idCitoyen]);
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
}
?>