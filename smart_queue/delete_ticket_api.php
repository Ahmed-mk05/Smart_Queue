<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");

include 'db.php';
$conn = connect_db();

if (isset($_GET['id'])) {
    $idTicket = $_GET['id'];
    
    // استعملنا نفس الـ function اللي عندك فـ db.php
    if (deleteTicket($conn, $idTicket)) {
        echo json_encode(["status" => "success", "message" => "Ticket supprimé"]);
    } else {
        echo json_encode(["status" => "error", "message" => "Erreur lors de la suppression"]);
    }
} else {
    echo json_encode(["status" => "error", "message" => "ID manquant"]);
}
?>