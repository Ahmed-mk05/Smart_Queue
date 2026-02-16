<?php
session_start();
include 'db.php';
$conn = connect_db();

// التأكد من اختيار الخدمة وتسجيل الدخول
if (!isset($_GET['service_id']) || !isset($_SESSION['citoyen'])) {
    header("Location: selection_service.php");
    exit();
}

$idService = $_GET['service_id'];
$idCitoyen = $_SESSION['citoyen']['idCitoyen'];

// 1. جلب معلومات الخدمة (Prefix و Nom)
$stmt_s = $conn->prepare("SELECT * FROM service WHERE idService = ?");
$stmt_s->execute([$idService]);
$service = $stmt_s->fetch();

// 2. حساب الرقم الترتيبي الخاص بهاد الخدمة فقط (باش كل خدمة تبدا من 001 ديالها)
// ملاحظة: زدت CURDATE() باش الترقيم يبدا من 1 كل نهار جديد
$stmt_count = $conn->prepare("SELECT COUNT(*) FROM ticket WHERE idService = ? AND DATE(dateTicket) = CURDATE()");
$stmt_count->execute([$idService]);
$next_number = $stmt_count->fetchColumn() + 1;

// 3. تسجيل التيكيت في قاعدة البيانات مع الرقم الترتيبي في خانة 'numero'
$stmt = $conn->prepare("INSERT INTO ticket (idCitoyen, idService, statusTicket, numero, dateTicket) VALUES (?, ?, 'en attente', ?, NOW())");
$stmt->execute([$idCitoyen, $idService, $next_number]);
$idTicket = $conn->lastInsertId();

// 4. حساب عدد الأشخاص اللي كينتظروا "قدامك" في نفس الخدمة
$stmt_w = $conn->prepare("SELECT COUNT(*) FROM ticket WHERE idService = ? AND statusTicket = 'en attente' AND idTicket < ?");
$stmt_w->execute([$idService, $idTicket]);
$waiting = $stmt_w->fetchColumn();

// 5. جلب الرقم اللي كيتم معالجته حالياً (Numéro Actuel) لنفس الخدمة
$stmt_curr = $conn->prepare("SELECT numero FROM ticket WHERE idService = ? AND statusTicket = 'en cours' ORDER BY idTicket DESC LIMIT 1");
$stmt_curr->execute([$idService]);
$curr_num = $stmt_curr->fetchColumn();

// تنسيق الأرقام للعرض (مثلاً A001)
$formatted_number = $service['prefix'] . str_pad($next_number, 3, '0', STR_PAD_LEFT);
$current_display = $curr_num ? $service['prefix'] . str_pad($curr_num, 3, '0', STR_PAD_LEFT) : "---";
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>SmartQueue - Votre Ticket <?= $formatted_number ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body { background-color: #f8fafc; font-family: 'Segoe UI', sans-serif; }
        .ticket-card { background: white; border-radius: 20px; box-shadow: 0 10px 25px rgba(0, 0, 0, 0.05); max-width: 500px; margin: 50px auto; overflow: hidden; border: 1px solid #edf2f7; }
        .ticket-status { background: #f0fdf4; color: #16a34a; padding: 8px 15px; border-radius: 20px; display: inline-block; font-size: 0.85rem; font-weight: 600; margin-bottom: 20px; }
        .your-number-box { background: #f8fafc; border: 2px dashed #cbd5e1; border-radius: 15px; padding: 30px; margin: 20px 0; }
        .big-number { font-size: 6rem; font-weight: 800; color: #1e293b; line-height: 1; margin: 10px 0; }
        .stat-item { padding: 15px; border-right: 1px solid #f1f5f9; }
        .stat-item:last-child { border-right: none; }
        .stat-label { font-size: 0.7rem; color: #64748b; text-transform: uppercase; font-weight: 700; margin-bottom: 5px; display: block; }
        .stat-value { font-size: 1.2rem; font-weight: 700; color: #1e293b; }
        @media print { .no-print { display: none !important; } .ticket-card { box-shadow: none; border: 2px solid #000; width: 100%; max-width: 350px; } .big-number { color: black; } }
    </style>
</head>
<body>

    <div class="container py-4">
        <div class="ticket-card text-center">
            <div class="p-5">
                <div class="ticket-status">
                    <i class="bi bi-patch-check-fill me-1"></i> Ticket confirmé
                </div>

                <h2 class="fw-bold text-dark"><?= htmlspecialchars($service['nomService']) ?></h2>

                <div class="your-number-box">
                    <span class="stat-label">VOTRE NUMÉRO</span>
                    <div class="big-number"><?= $formatted_number ?></div>
                    <p class="text-muted small m-0">Veuillez conserver ce ticket</p>
                </div>

                <div class="row mt-4 g-0 border-top border-bottom bg-light">
                    <div class="col-4 stat-item">
                        <span class="stat-label">En cours</span>
                        <div class="stat-value text-success"><?= $current_display ?></div>
                    </div>
                    <div class="col-4 stat-item">
                        <span class="stat-label">Attente</span>
                        <div class="stat-value"><?= $waiting ?></div>
                    </div>
                    <div class="col-4 stat-item">
                        <span class="stat-label">Temps</span>
                        <div class="stat-value text-primary">~<?= ($waiting * 5) + 5 ?> min</div>
                    </div>
                </div>
            </div>

            <div class="p-4 no-print">
                <div class="d-grid gap-2">
                    <button onclick="window.print()" class="btn btn-success btn-lg rounded-pill shadow-sm">
                        <i class="bi bi-printer me-2"></i> Imprimer mon ticket
                    </button>
                    <a href="annuler_ticket.php?id=<?= $idTicket ?>" 
                       class="btn btn-outline-danger rounded-pill" 
                       onclick="return confirm('Voulez-vous vraiment annuler ?')">
                        Annuler mon ticket
                    </a>
                    <div class="mt-3 border-top pt-3">
                        <a href="selection_service.php" class="text-decoration-none text-muted small">
                            <i class="bi bi-arrow-left me-1"></i> Retour à la liste des services
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

</body>
</html>