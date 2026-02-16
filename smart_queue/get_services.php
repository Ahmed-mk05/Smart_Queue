<?php
// هاد السطور كيعطيو الإذن لـ Flutter باش ياخد الداتا
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Content-Type: application/json; charset=UTF-8");

// إذا كان الطلب مجرد "تأكد من الإذن" (OPTIONS) كنحبسوه هنا
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

include 'db.php';
$conn = connect_db();

try {
    $sql = "SELECT idService as id, nomService as name, prefix FROM service";
    $stmt = $conn->query($sql);
    $services = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // كنزيدو معلومات وهمية للتجربة إلا كانت الـ DB خاوية
    foreach ($services as &$s) {
        $s['attente_count'] = rand(1, 10);
        $s['temps_moyen'] = $s['attente_count'] * 5;
    }

    echo json_encode($services);
} catch (Exception $e) {
    echo json_encode(["error" => $e->getMessage()]);
}
?>