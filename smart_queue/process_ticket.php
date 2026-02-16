<?php
session_start();
include 'db.php';
$conn = connect_db();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$idAgent = $_SESSION['user_id'];
$action = $_POST['action'] ?? '';

// جلب معلومات الخدمة ديال هاد الموظف
$stmt = $conn->prepare("SELECT idService FROM user WHERE idUser = ?");
$stmt->execute([$idAgent]);
$agent = $stmt->fetch();
$idService = $agent['idService'];

if ($action == 'next') {
    // 1. إنهاء أي تذكرة قديمة كانت "en cours" عند هاد الموظف
    $stmt = $conn->prepare("UPDATE ticket SET statusTicket = 'terminé' WHERE idUser = ? AND statusTicket = 'en cours'");
    $stmt->execute([$idAgent]);

    // 2. جلب أول تذكرة "en attente" لهاد الخدمة
    $stmt = $conn->prepare("SELECT idTicket FROM ticket WHERE idService = ? AND statusTicket = 'en attente' ORDER BY idTicket ASC LIMIT 1");
    $stmt->execute([$idService]);
    $next_ticket = $stmt->fetch();

    if ($next_ticket) {
        // 3. تحديث التذكرة الجديدة: إعطاؤها للموظف وتغيير حالتها لـ "en cours"
        $stmt = $conn->prepare("UPDATE ticket SET statusTicket = 'en cours', idUser = ? WHERE idTicket = ?");
        $stmt->execute([$idAgent, $next_ticket['idTicket']]);
    }
} 
elseif ($action == 'terminate') {
    // إنهاء التذكرة الحالية فقط
    $stmt = $conn->prepare("UPDATE ticket SET statusTicket = 'terminé' WHERE idUser = ? AND statusTicket = 'en cours'");
    $stmt->execute([$idAgent]);
}

// الرجوع للوحة التحكم
header("Location: agent_dashboard.php");
exit();