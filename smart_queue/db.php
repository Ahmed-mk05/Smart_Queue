<?php

// conencter db
function connect_db()
{
    $servername = "localhost";
    $username = "root";
    $password = "";
    $dbname = "smart_queue";

    try {
        $conn = new PDO("mysql:host=$servername;dbname=$dbname;charset=utf8mb4", $username, $password);
        // Set the PDO error mode to exception for robust error handling
        $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        // Disable emulation mode for better security and performance with prepared statements
        $conn->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
        return $conn;
    } catch (PDOException $e) {
        // Catch and display any connection errors
        die("Connection failed: " . $e->getMessage());
    }
}

function addCitoyen($conn, $nom, $prenom, $cni) {
    $sql = "INSERT INTO citoyen (nom, prenom, cni) VALUES (?, ?, ?)";
    $stmt = $conn->prepare($sql);
    return $stmt->execute([$nom, $prenom, $cni]);
}

function getCitoyenByCNI($conn, $cni) {
    $sql = "SELECT * FROM citoyen WHERE cni = ?";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$cni]);
    return $stmt->fetch(); // كيرجع البيانات إلا كاين، أو false إلا مكاينش
}

function createTicket($conn, $numero, $idService, $idCitoyen) {
    $sql = "INSERT INTO ticket (numero, idService, idCitoyen, statusTicket) VALUES (?, ?, ?, 'waiting')";
    $stmt = $conn->prepare($sql);
    return $stmt->execute([$numero, $idService, $idCitoyen]);
}
function deleteTicket($conn, $idTicket) {
    // هاد الكود كيمسح السطر بصفة نهائية
    $sql = "DELETE FROM ticket WHERE idTicket = ?";
    $stmt = $conn->prepare($sql);
    return $stmt->execute([$idTicket]);
}
function updateTicketStatus($conn, $idTicket, $status, $idUser) {
    $sql = "UPDATE ticket SET statusTicket = ?, idUser = ? WHERE idTicket = ?";
    $stmt = $conn->prepare($sql);
    return $stmt->execute([$status, $idUser, $idTicket]);
}

function getWaitingTickets($conn) {
    $sql = "SELECT * FROM ticket WHERE statusTicket = 'waiting' ORDER BY dateTicket ASC";
    return $conn->query($sql)->fetchAll();
}