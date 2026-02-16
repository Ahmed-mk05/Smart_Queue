<?php
include 'db.php';
$conn = connect_db();

// 1. استقبال نوع الفلتر (Service)
$filter_service = isset($_GET['service']) ? $_GET['service'] : 'all';

// 2. جلب التيكيتات اللي "En cours" لكل شباك
$active_stmt = $conn->query("
    SELECT t.numero, s.nomService, s.prefix, t.guichet 
    FROM ticket t 
    JOIN service s ON t.idService = s.idService 
    WHERE t.statusTicket = 'en cours' 
    ORDER BY t.guichet ASC
");
$active_tickets = $active_stmt->fetchAll(PDO::FETCH_ASSOC);

// 3. بناء الاستعلام ديال لائحة الانتظار على حساب الفلتر
$queue_query = "
    SELECT t.numero, s.nomService, s.prefix 
    FROM ticket t 
    JOIN service s ON t.idService = s.idService 
    WHERE t.statusTicket = 'en attente' ";

if ($filter_service !== 'all') {
    $queue_query .= " AND s.nomService = :service ";
}
$queue_query .= " ORDER BY t.idTicket ASC LIMIT 8";

$queue_stmt = $conn->prepare($queue_query);
if ($filter_service !== 'all') {
    $queue_stmt->bindParam(':service', $filter_service);
}
$queue_stmt->execute();
$waiting_list = $queue_stmt->fetchAll(PDO::FETCH_ASSOC);

// 4. منطق تفعيل الصوت (اختياري: كتحقق واش كاين رقم جديد)
// ملاحظة: هاد الجزء كيحتاج تخزين آخر ID في Session باش نعرفو واش كاين جديد
session_start();
$play_sound = false;
if (!empty($active_tickets)) {
    $latest_id = $active_tickets[0]['numero']; 
    if (!isset($_SESSION['last_called']) || $_SESSION['last_called'] != $latest_id) {
        $play_sound = true;
        $_SESSION['last_called'] = $latest_id;
    }
}

// 5. إرسال البيانات بصيغة JSON
header('Content-Type: application/json');
echo json_encode([
    'active' => $active_tickets,
    'queue' => $waiting_list,
    'play_sound' => $play_sound
]);