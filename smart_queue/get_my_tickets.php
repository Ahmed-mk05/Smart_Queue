<?php
// header("Access-Control-Allow-Origin: *");
// header("Content-Type: application/json");
// include 'db.php';
// $conn = connect_db();

// $userId = $_GET['user_id'] ?? null;

// if (!$userId) {
//     echo json_encode([]);
//     exit();
// }

// try {
//     // كنجمعو معلومات التيكيت والخدمة لي تابعة ليها
//     $stmt = $conn->prepare("SELECT t.*, s.nomService, s.prefix 
//                             FROM ticket t 
//                             JOIN service s ON t.idService = s.idService 
//                             WHERE t.idCitoyen = ? 
//                             ORDER BY t.dateTicket DESC");
//     $stmt->execute([$userId]);
//     $tickets = $stmt->fetchAll(PDO::FETCH_ASSOC);

//     // إضافة الـ prefix للنمرة باش تبان بحال (A001)
//     foreach ($tickets as &$t) {
//         $t['numero'] = $t['prefix'] . str_pad($t['numero'], 3, '0', STR_PAD_LEFT);
//     }

//     echo json_encode($tickets);
// } catch (Exception $e) {
//     echo json_encode([]);
// }
?>
<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");
include 'db.php';
$conn = connect_db();

$idCitoyen = $_GET['citoyen_id'];

// كنجيبو كاع التيكيتات ديال هاد الشخص اللي ماشي "terminé"
$sql = "SELECT t.idTicket, t.numero, t.statusTicket, t.dateTicket, s.nomService, s.prefix 
        FROM ticket t 
        JOIN service s ON t.idService = s.idService 
        WHERE t.idCitoyen = ? AND t.statusTicket != 'terminé' 
        ORDER BY t.dateTicket DESC";

$stmt = $conn->prepare($sql);
$stmt->execute([$idCitoyen]);
echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
?>