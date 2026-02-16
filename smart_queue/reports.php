<?php
include 'db.php';
$conn = connect_db();

// 1. جلب الإحصائيات الحقيقية للتقارير
$total_today = $conn->query("SELECT COUNT(*) FROM ticket WHERE DATE(dateTicket) = CURDATE()")->fetchColumn();
$tickets_served = $conn->query("SELECT COUNT(*) FROM ticket WHERE statusTicket = 'terminé' AND DATE(dateTicket) = CURDATE()")->fetchColumn();
$waiting = $conn->query("SELECT COUNT(*) FROM ticket WHERE statusTicket = 'en attente'")->fetchColumn();
$agents_active = $conn->query("SELECT COUNT(*) FROM user WHERE role = 'agent'")->fetchColumn();

// حساب نسبة الإنجاز
$completion_rate = ($total_today > 0) ? round(($tickets_served / $total_today) * 100) : 0;

// 2. جلب أداء الخدمات (Service Performance)
$service_stats = $conn->query("
    SELECT s.nomService, s.prefix,
    (SELECT COUNT(*) FROM ticket t WHERE t.idService = s.idService AND DATE(t.dateTicket) = CURDATE()) as total,
    (SELECT COUNT(*) FROM ticket t WHERE t.idService = s.idService AND t.statusTicket = 'terminé' AND DATE(t.dateTicket) = CURDATE()) as served
    FROM service s
")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QueueFlow | Rapports Analytics</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        :root { --sidebar-width: 260px; --primary-color: #2563eb; --bg-light: #f8fafc; }
        body { background-color: var(--bg-light); font-family: 'Segoe UI', system-ui, sans-serif; }
        
        /* Sidebar Design - الموحد */
        .sidebar { width: var(--sidebar-width); height: 100vh; background: #0f172a; position: fixed; color: white; padding: 1.5rem; transition: all 0.3s; }
        .nav-link { color: #94a3b8; border-radius: 12px; padding: 0.8rem 1rem; margin-bottom: 0.5rem; display: flex; align-items: center; gap: 12px; transition: 0.2s; text-decoration: none; }
        .nav-link:hover, .nav-link.active { background: var(--primary-color); color: white; }
        
        /* Main Content */
        .main-content { margin-left: var(--sidebar-width); padding: 2.5rem; }
        
        /* Stat Cards */
        .stat-card { background: white; border: 1px solid #e2e8f0; border-radius: 20px; padding: 1.5rem; transition: transform 0.2s; height: 100%; }
        .icon-shape { width: 48px; height: 48px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; }

        /* Progress Bars */
        .progress { height: 10px; border-radius: 10px; background: #f1f5f9; }
        .service-card { background: white; border: 1px solid #e2e8f0; border-radius: 16px; padding: 20px; margin-bottom: 15px; }
    </style>
</head>
<body>

<aside class="sidebar shadow">
    <div class="d-flex align-items-center gap-3 mb-5 px-2">
        <div class="bg-primary p-2 rounded-3"><i class="bi bi-intersect"></i></div>
        <span class="fs-4 fw-bold text-white">QueueFlow</span>
    </div>
    
    <nav class="nav flex-column">
        <a href="admin_dashboard.php" class="nav-link"><i class="bi bi-grid-1x2-fill"></i> Vue d'ensemble</a>
        <a href="manage_services.php" class="nav-link"><i class="bi bi-stack"></i> Gérer Services</a>
        <a href="manage_agents.php" class="nav-link"><i class="bi bi-people"></i> Gérer Agents</a>
        <a href="reports.php" class="nav-link active"><i class="bi bi-bar-chart-line"></i> Rapports</a>
    </nav>
    
    <div class="position-absolute bottom-0 start-0 w-100 p-4">
        <a href="logout.php" class="nav-link text-danger border-top pt-3 rounded-0"><i class="bi bi-box-arrow-right"></i> Déconnexion</a>
    </div>
</aside>

<main class="main-content">
    <header class="d-flex justify-content-between align-items-center mb-5">
        <div>
            <h2 class="fw-bold m-0">Rapports & Analytics</h2>
            <small class="text-muted">Analyse des performances de la file d'attente.</small>
        </div>
        <div class="d-flex align-items-center gap-3 bg-white p-2 rounded-pill shadow-sm border px-3">
            <span class="small fw-semibold">OULFA, MA</span>
            <div class="vr"></div>
            <i class="bi bi-person-circle fs-4 text-primary"></i>
        </div>
    </header>

    <div class="row g-4 mb-5">
        <div class="col-md-3">
            <div class="stat-card shadow-sm">
                <div class="d-flex justify-content-between mb-3">
                    <div class="icon-shape" style="background: #eff6ff; color: #2563eb;"><i class="bi bi-ticket-perforated"></i></div>
                    <span class="text-success small fw-bold">+12%</span>
                </div>
                <h3 class="fw-bold m-0"><?php echo $total_today; ?></h3>
                <small class="text-muted">Tickets Aujourd'hui</small>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card shadow-sm">
                <div class="d-flex justify-content-between mb-3">
                    <div class="icon-shape" style="background: #f0fdf4; color: #166534;"><i class="bi bi-check2-circle"></i></div>
                    <span class="text-success small fw-bold"><?php echo $completion_rate; ?>%</span>
                </div>
                <h3 class="fw-bold m-0"><?php echo $tickets_served; ?></h3>
                <small class="text-muted">Services Terminés</small>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card shadow-sm">
                <div class="d-flex justify-content-between mb-3">
                    <div class="icon-shape" style="background: #fffbeb; color: #d97706;"><i class="bi bi-clock-history"></i></div>
                </div>
                <h3 class="fw-bold m-0 text-warning"><?php echo $waiting; ?></h3>
                <small class="text-muted">En Attente</small>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card shadow-sm">
                <div class="d-flex justify-content-between mb-3">
                    <div class="icon-shape" style="background: #fdf2f2; color: #991b1b;"><i class="bi bi-people"></i></div>
                </div>
                <h3 class="fw-bold m-0"><?php echo $agents_active; ?></h3>
                <small class="text-muted">Agents Actifs</small>
            </div>
        </div>
    </div>

    <div class="bg-white rounded-4 p-4 shadow-sm border">
        <h5 class="fw-bold mb-4">Performance par Service</h5>
        <div class="row">
            <?php foreach($service_stats as $s): 
                $perc = ($s['total'] > 0) ? ($s['served'] / $s['total']) * 100 : 0;
            ?>
            <div class="col-md-6">
                <div class="service-card shadow-sm">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge bg-primary rounded-circle"><?php echo $s['prefix']; ?></span>
                            <span class="fw-bold"><?php echo $s['nomService']; ?></span>
                        </div>
                        <span class="small text-muted"><?php echo $s['served']; ?>/<?php echo $s['total']; ?> terminés</span>
                    </div>
                    <div class="progress mb-2">
                        <div class="progress-bar bg-primary" style="width: <?php echo $perc; ?>%"></div>
                    </div>
                    <div class="d-flex justify-content-between small">
                        <span class="text-muted">Efficacité</span>
                        <span class="fw-bold"><?php echo round($perc); ?>%</span>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</main>

</body>
</html>