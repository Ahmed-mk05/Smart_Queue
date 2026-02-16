<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");

include 'db.php';
$conn = connect_db();

// كناخدو البيانات من الـ App (POST)
$idService = $_POST['service_id'] ?? null;
$idCitoyen = $_POST['citoyen_id'] ?? null;

if (!$idService || !$idCitoyen) {
    echo json_encode(["status" => "error", "message" => "Données manquantes"]);
    exit();
}

try {
    // 1. جلب معلومات الخدمة
    $stmt_s = $conn->prepare("SELECT prefix, nomService FROM service WHERE idService = ?");
    $stmt_s->execute([$idService]);
    $service = $stmt_s->fetch(PDO::FETCH_ASSOC);

    // 2. حساب الرقم الترتيبي (لليوم فقط)
    $stmt_count = $conn->prepare("SELECT COUNT(*) FROM ticket WHERE idService = ? AND DATE(dateTicket) = CURDATE()");
    $stmt_count->execute([$idService]);
    $next_number = $stmt_count->fetchColumn() + 1;

    // 3. تسجيل التيكيت
    $stmt = $conn->prepare("INSERT INTO ticket (idCitoyen, idService, statusTicket, numero, dateTicket) VALUES (?, ?, 'en attente', ?, NOW())");
    $stmt->execute([$idCitoyen, $idService, $next_number]);
    $idTicket = $conn->lastInsertId();

    // 4. حساب الانتظار (شحال من واحد قدامك)
    $stmt_w = $conn->prepare("SELECT COUNT(*) FROM ticket WHERE idService = ? AND statusTicket = 'en attente' AND idTicket < ?");
    $stmt_w->execute([$idService, $idTicket]);
    $waiting = $stmt_w->fetchColumn();

    // 5. الرقم الحالي (En cours)
    $stmt_curr = $conn->prepare("SELECT numero FROM ticket WHERE idService = ? AND statusTicket = 'en cours' ORDER BY idTicket DESC LIMIT 1");
    $stmt_curr->execute([$idService]);
    $curr_num = $stmt_curr->fetchColumn();

    // تنسيق المعلومات للإرسال
    $formatted_number = $service['prefix'] . str_pad($next_number, 3, '0', STR_PAD_LEFT);
    $current_display = $curr_num ? $service['prefix'] . str_pad($curr_num, 3, '0', STR_PAD_LEFT) : "---";

    echo json_encode([
        "status" => "success",
        "ticket_id" => $idTicket,
        "numero_ticket" => $formatted_number,
        "nom_service" => $service['nomService'],
        "attente" => $waiting,
        "en_cours" => $current_display,
        "temps_estime" => ($waiting * 5) + 5
    ]);

} catch (Exception $e) {
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}
?>