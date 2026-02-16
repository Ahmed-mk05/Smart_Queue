<?php
// 1. Headers باش تحل مشكلة CORS نهائياً
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");
header("Content-Type: application/json; charset=UTF-8");

// 2. التعامل مع طلبات OPTIONS اللي كيسيفطها Chrome قبل POST
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

include 'db.php';
$conn = connect_db();

// 3. قراءة البيانات (سواء كانت POST عادية أو JSON من Flutter)
$data = json_decode(file_get_contents("php://input"), true);
$cni = $_POST['cni'] ?? ($data['cni'] ?? '');

if (!empty($cni)) {
    try {
        // البحث عن المواطن
        $stmt = $conn->prepare("SELECT * FROM citoyen WHERE cni = ?");
        $stmt->execute([$cni]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            echo json_encode([
                "status" => "success",
                "message" => "Bienvenue " . $user['nom'],
                "user" => [
                    "idCitoyen" => $user['idCitoyen'],
                    "nom" => $user['nom'],
                    "prenom" => $user['prenom'],
                    "cni" => $user['cni']
                ]
            ]);
        } else {
            echo json_encode([
                "status" => "error", 
                "message" => "CNI introuvable. Veuillez vous inscrire."
            ]);
        }
    } catch (Exception $e) {
        echo json_encode(["status" => "error", "message" => "Erreur DB: " . $e->getMessage()]);
    }
} else {
    echo json_encode(["status" => "error", "message" => "Veuillez entrer votre CNI"]);
}
?>