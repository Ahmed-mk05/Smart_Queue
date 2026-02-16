<?php
// 1. Headers الضرورية باش الـ App يتكونيكطا
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json; charset=UTF-8");

// التعامل مع طلبات المتصفح (Chrome)
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

include 'db.php';
$conn = connect_db();

// 2. قراءة البيانات (سواء من Form أو JSON)
$data = json_decode(file_get_contents("php://input"), true);
$nom = $_POST['nom'] ?? ($data['nom'] ?? '');
$prenom = $_POST['prenom'] ?? ($data['prenom'] ?? '');
$cni = $_POST['cni'] ?? ($data['cni'] ?? '');

if (!empty($nom) && !empty($prenom) && !empty($cni)) {
    try {
        // 3. التحقق واش الـ CNI ديجا كاين
        $check = $conn->prepare("SELECT idCitoyen FROM citoyen WHERE cni = ?");
        $check->execute([$cni]);
        
        if ($check->rowCount() > 0) {
            echo json_encode(["status" => "error", "message" => "Ce numéro de CNI est déjà enregistré."]);
        } else {
            // 4. تسجيل المواطن الجديد
            $stmt = $conn->prepare("INSERT INTO citoyen (nom, prenom, cni) VALUES (?, ?, ?)");
            if ($stmt->execute([$nom, $prenom, $cni])) {
                echo json_encode(["status" => "success", "message" => "Inscription réussie !"]);
            } else {
                echo json_encode(["status" => "error", "message" => "Une erreur est survenue lors de l'enregistrement."]);
            }
        }
    } catch (Exception $e) {
        echo json_encode(["status" => "error", "message" => "Erreur DB: " . $e->getMessage()]);
    }
} else {
    echo json_encode(["status" => "error", "message" => "Veuillez remplir tous les champs."]);
}
?>