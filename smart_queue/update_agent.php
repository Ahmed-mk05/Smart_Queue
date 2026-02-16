<?php
include 'db.php';
$conn = connect_db();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id = $_POST['idUser'];
    $user = $_POST['username'];
    $gui = $_POST['guichet'];
    $idS = $_POST['idService'];
    $pass = $_POST['password'];

    if (!empty($pass)) {
        $stmt = $conn->prepare("UPDATE user SET username=?, guichet=?, idService=?, password=? WHERE idUser=?");
        $stmt->execute([$user, $gui, $idS, $pass, $id]);
    } else {
        $stmt = $conn->prepare("UPDATE user SET username=?, guichet=?, idService=? WHERE idUser=?");
        $stmt->execute([$user, $gui, $idS, $id]);
    }
    
    header("Location: manage_agents.php");
    exit();
}
?>