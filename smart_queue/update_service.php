<?php
include 'db.php';
$conn = connect_db();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id = $_POST['idService'];
    $nom = $_POST['nomService'];
    $prefix = strtoupper($_POST['prefix']); // ديما حروف كبيرة
    $desc = $_POST['description'];

    try {
        $stmt = $conn->prepare("UPDATE service SET nomService = ?, prefix = ?, description = ? WHERE idService = ?");
        $stmt->execute([$nom, $prefix, $desc, $id]);
        
        // الرجوع بنجاح
        header("Location: manage_services.php?status=updated");
    } catch (PDOException $e) {
        header("Location: manage_services.php?status=error");
    }
}
?>