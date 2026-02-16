<?php
// السماح للـ App بالاتصال بالسيرفر
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Content-Type: application/json; charset=UTF-8");

include 'db.php';
$conn = connect_db();

// استلام البيانات من Flutter (عبر POST)
$idService = $_POST['idService'] ?? null;
$idCitoyen = $_POST['idCitoyen'] ?? null;

if (!$idService || !$idCitoyen) {
    echo json_encode([
        "status" => "error", 
        "message" => "Données manquantes (Service ou Citoyen)"
    ]);
    exit();
}

try {
    // 1. جلب Prefix ديال الخدمة (باش نصاوبو التيكيت بحال A001)
    $stmt_s = $conn->prepare("SELECT prefix, nomService FROM service WHERE idService = ?");
    $stmt_s->execute([$idService]);
    $service = $stmt_s->fetch(PDO::FETCH_ASSOC);

    if (!$service) {
        echo json_encode(["status" => "error", "message" => "Service non trouvé"]);
        exit();
    }

    // 2. حساب الرقم الترتيبي (Next Number) لليوم فقط
    $stmt_count = $conn->prepare("SELECT COUNT(*) FROM ticket WHERE idService = ? AND DATE(dateTicket) = CURDATE()");
    $stmt_count->execute([$idService]);
    $next_number = $stmt_count->fetchColumn() + 1;

    // 3. تسجيل التيكيت فـ القاعدة البيانات
    $stmt = $conn->prepare("INSERT INTO ticket (idCitoyen, idService, statusTicket, numero, dateTicket) VALUES (?, ?, 'en attente', ?, NOW())");
    $stmt->execute([$idCitoyen, $idService, $next_number]);
    $idTicket = $conn->lastInsertId();

    // 4. تنسيق الرقم النهائي (مثلاً B003)
    $formatted_number = $service['prefix'] . str_pad($next_number, 3, '0', STR_PAD_LEFT);

    // إرسال النتيجة لـ Flutter
    echo json_encode([
        "status" => "success",
        "numero" => $formatted_number,
        "serviceName" => $service['nomService'],
        "idTicket" => $idTicket
    ]);

} catch (PDOException $e) {
    echo json_encode(["status" => "error", "message" => "Erreur DB: " . $e->getMessage()]);
}
?>