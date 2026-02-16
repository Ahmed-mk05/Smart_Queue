<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");

include 'db.php';
$conn = connect_db();

$idService = isset($_GET['idService']) ? $_GET['idService'] : null;

if ($idService) {
    // Cherche le ticket 'en cours' pour ce service spécifique
    $stmt = $conn->prepare("
        SELECT t.numero, s.prefix, u.guichet 
        FROM ticket t 
        JOIN service s ON t.idService = s.idService 
        JOIN user u ON t.idUser = u.idUser 
        WHERE t.statusTicket = 'en cours' AND t.idService = ?
        ORDER BY t.idTicket DESC LIMIT 1
    ");
    $stmt->execute([$idService]);
} else {
    $stmt = $conn->query("SELECT t.numero, s.prefix, u.guichet FROM ticket t JOIN service s ON t.idService = s.idService JOIN user u ON t.idUser = u.idUser WHERE t.statusTicket = 'en cours' ORDER BY t.idTicket DESC LIMIT 1");
}

$data = $stmt->fetch(PDO::FETCH_ASSOC);
echo json_encode($data ? $data : ["numero" => "---", "prefix" => "", "guichet" => "-"]);