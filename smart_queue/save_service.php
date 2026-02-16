
<?php
include 'db.php';
$conn = connect_db();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nom = $_POST['nomService'];
    $prefix = strtoupper($_POST['prefix']); // كنردوه ديما حروف كبيرة (Majuscule)
    $desc = $_POST['description'];

    try {
        // كنستعملو Prepare باش نحميو السيرفر من الاختراق
        $stmt = $conn->prepare("INSERT INTO service (nomService, prefix, description) VALUES (?, ?, ?)");
        $stmt->execute([$nom, $prefix, $desc]);

        // إيلا داز كلشي مزيان، يرجعنا لصفحة الخدمات
        header("Location: manage_services.php?status=success");
    } catch (PDOException $e) {
        // إيلا كاين شي مشكل (مثلا البريفيكس ديجا كاين)
        header("Location: manage_services.php?status=error");
    }
}
?>