<?php
session_start();
include 'db.php';
$conn = connect_db();

// 1. التأكد أن الموظف مسجل الدخول
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// 2. جلب بيانات الوكيل من الـ Session
$idAgent = $_SESSION['user_id'];

// 3. جلب معلومات الوكيل والخدمة المرتبطة به
$stmt = $conn->prepare("
    SELECT u.*, s.nomService, s.prefix 
    FROM user u 
    LEFT JOIN service s ON u.idService = s.idService 
    WHERE u.idUser = ?
");
$stmt->execute([$idAgent]);
$agent = $stmt->fetch();

if (!$agent) {
    die("Erreur: Agent non trouvé.");
}

// 4. جلب التذكرة الحالية (فقط التي يعالجها هذا الوكيل)
$stmt = $conn->prepare("SELECT * FROM ticket WHERE idUser = ? AND statusTicket = 'en cours' LIMIT 1");
$stmt->execute([$idAgent]);
$current_ticket = $stmt->fetch();

// 5. جلب التذاكر القادمة (التي تنتظر في نفس خدمة الموظف)
$stmt = $conn->prepare("SELECT numero FROM ticket WHERE idService = ? AND statusTicket = 'en attente' ORDER BY idTicket ASC LIMIT 4");
$stmt->execute([$agent['idService'] ?? 0]);
$next_tickets = $stmt->fetchAll();

// 6. عدد المنتظرين في نفس الخدمة
$idS = $agent['idService'] ?? 0;
$waiting_count = $conn->query("SELECT COUNT(*) FROM ticket WHERE idService = $idS AND statusTicket = 'en attente'")->fetchColumn();
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QueueFlow | Guichet Live</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        :root {
            --primary-color: #2563eb;
            --bg-gray: #f8fafc;
        }

        body {
            background-color: var(--bg-gray);
            font-family: 'Inter', sans-serif;
        }

        .main-card {
            border: none;
            border-radius: 24px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
        }

        .btn-call {
            background-color: var(--primary-color);
            border: none;
            border-radius: 12px;
            padding: 15px 30px;
            font-weight: 600;
        }

        .ticket-display {
            font-size: 5rem;
            font-weight: 800;
            color: var(--primary-color);
        }

        .stat-badge {
            background: #eff6ff;
            color: var(--primary-color);
            font-weight: 600;
            border-radius: 10px;
            padding: 8px 16px;
        }

        .logout-btn {
            color: #dc3545;
            text-decoration: none;
            font-weight: 600;
        }
    </style>
</head>

<body>

    <div class="container py-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="fw-bold m-0">Tableau de Bord Agent</h2>
                <p class="text-muted">Guichet #<?php echo $agent['guichet']; ?> • <?php echo $agent['username']; ?></p>            </div>
            <div class="d-flex gap-3 align-items-center">
                <div class="stat-badge">
                    <i class="bi bi-people-fill me-2"></i> <?php echo $waiting_count; ?> en attente
                </div>
                <a href="login.php" class="logout-btn"><i class="bi bi-box-arrow-right"></i> Quitter</a>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-8">
                <div class="card main-card p-5 text-center">
                    <span class="text-muted fw-bold text-uppercase small mb-2">Ticket en cours de traitement</span>
                    <div class="ticket-display mb-3">
                        <?php echo $current_ticket ? $agent['prefix'] . "-" . sprintf("%03d", $current_ticket['numero']) : "---"; ?>
                    </div>
                    <h4 class="fw-bold mb-4"><?php echo $agent['nomService'] ?? 'Aucun service'; ?></h4>

                    <form action="process_ticket.php" method="POST" class="d-flex justify-content-center gap-3">
                        <button type="submit" name="action" value="next" class="btn btn-primary btn-call">
                            <i class="bi bi-megaphone me-2"></i> Appeler suivant
                        </button>
                        <button type="submit" name="action" value="terminate" class="btn btn-outline-success">
                            <i class="bi bi-check2-circle"></i> Terminer
                        </button>
                    </form>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card main-card p-4">
                    <h6 class="fw-bold mb-4"><i class="bi bi-list-ol me-2"></i>File d'attente (Prochains)</h6>
                    <?php if (empty($next_tickets)): ?>
                        <div class="text-center py-4">
                            <i class="bi bi-inbox text-muted display-6"></i>
                            <p class="text-muted small mt-2">Aucun ticket en attente</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($next_tickets as $index => $t): ?>
                            <div class="d-flex justify-content-between align-items-center p-3 mb-2 bg-light rounded-3 border-start border-primary border-4">
                                <span class="fw-bold"><?php echo $agent['prefix'] . "-" . sprintf("%03d", $t['numero']); ?></span>
                                <span class="badge bg-white text-dark border">#<?php echo $index + 1; ?></span>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

</body>

</html>