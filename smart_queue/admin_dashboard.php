<?php
include 'db.php';
$conn = connect_db();

// 1. الإحصائيات العامة لليوم
$total_today = $conn->query("SELECT COUNT(*) FROM ticket WHERE DATE(dateTicket) = CURDATE()")->fetchColumn();
$waiting = $conn->query("SELECT COUNT(*) FROM ticket WHERE statusTicket = 'en attente' AND DATE(dateTicket) = CURDATE()")->fetchColumn();
$agents_active = $conn->query("SELECT COUNT(*) FROM user WHERE role = 'agent'")->fetchColumn();

// 2. جلب الخدمات مع رقم الشباك (Logic المصلح)
$service_query = $conn->query("
    SELECT 
        s.idService, s.nomService, s.prefix, 
        (SELECT COUNT(*) FROM ticket t WHERE t.idService = s.idService AND t.statusTicket = 'en attente' AND DATE(t.dateTicket) = CURDATE()) as nb_attente,
        (SELECT guichet FROM user WHERE idService = s.idService AND role = 'agent' LIMIT 1) as guichet_agent
    FROM service s
");
$services = $service_query->fetchAll(PDO::FETCH_ASSOC);

// 3. آخر النشاطات مع إظهار رقم الشباك بشكل ذكي
$recent_tickets = $conn->query("
    SELECT t.numero, s.nomService, s.prefix, t.statusTicket, 
    COALESCE(t.guichet, (SELECT guichet FROM user WHERE idService = s.idService AND role = 'agent' LIMIT 1)) as display_guichet
    FROM ticket t 
    JOIN service s ON t.idService = s.idService 
    WHERE DATE(t.dateTicket) = CURDATE()
    ORDER BY t.idTicket DESC LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QueueFlow | Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        :root { --sidebar-width: 260px; --primary-color: #2563eb; --bg-light: #f8fafc; }
        body { background-color: var(--bg-light); font-family: 'Segoe UI', system-ui, sans-serif; }
        
        /* Sidebar Design (نفس اللي كان ف manage_agents) */
        .sidebar { width: var(--sidebar-width); height: 100vh; background: #0f172a; position: fixed; color: white; padding: 1.5rem; z-index: 1000; }
        .nav-link { color: #94a3b8; border-radius: 12px; padding: 0.8rem 1rem; margin-bottom: 0.5rem; display: flex; align-items: center; gap: 12px; transition: 0.2s; text-decoration: none; }
        .nav-link:hover, .nav-link.active { background: var(--primary-color); color: white; }
        
        /* Main Content */
        .main-content { margin-left: var(--sidebar-width); padding: 2.5rem; }
        
        /* Cards & Components */
        .stat-card { background: white; border: 1px solid #e2e8f0; border-radius: 20px; padding: 1.5rem; transition: transform 0.2s; height: 100%; }
        .stat-card:hover { transform: translateY(-5px); box-shadow: 0 10px 20px rgba(0,0,0,0.05); }
        .icon-shape { width: 48px; height: 48px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; }
        
        .content-card { background: white; border-radius: 20px; padding: 1.5rem; border: 1px solid #e2e8f0; }
        .service-item { background: #f8fafc; border-radius: 15px; padding: 1rem; margin-bottom: 1rem; border: 1px solid #edf2f7; }
        
        .badge-status { border-radius: 50px; padding: 0.3rem 0.8rem; font-size: 0.75rem; font-weight: 700; }
        .status-en-cours { background: #dcfce7; color: #166534; }
        .status-en-attente { background: #fef3c7; color: #d97706; }
    </style>
</head>
<body>

<aside class="sidebar shadow">
    <div class="d-flex align-items-center gap-3 mb-5 px-2">
        <div class="bg-primary p-2 rounded-3 text-white"><i class="bi bi-intersect"></i></div>
        <span class="fs-4 fw-bold">QueueFlow</span>
    </div>
    
    <nav class="nav flex-column">
        <a href="admin_dashboard.php" class="nav-link active"><i class="bi bi-grid-1x2-fill"></i> Vue d'ensemble</a>
        <a href="manage_services.php" class="nav-link"><i class="bi bi-stack"></i> Gérer Services</a>
        <a href="manage_agents.php" class="nav-link"><i class="bi bi-people"></i> Gérer Agents</a>
        <a href="reports.php" class="nav-link"><i class="bi bi-bar-chart-line"></i> Rapports</a>
    </nav>
    
    <div class="position-absolute bottom-0 start-0 w-100 p-4">
        <a href="login.php" class="nav-link text-danger border-top pt-3 rounded-0"><i class="bi bi-box-arrow-right"></i> Déconnexion</a>
    </div>
</aside>

<main class="main-content">
    <header class="d-flex justify-content-between align-items-center mb-5">
        <div>
            <h2 class="fw-bold m-0">Dashboard Overview</h2>
            <small class="text-muted">Aperçu en temps réel de votre file d'attente.</small>
        </div>
        <div class="d-flex align-items-center gap-3 bg-white p-2 rounded-pill shadow-sm border px-3">
            <span class="small fw-semibold">OULFA, MA</span>
            <div class="vr"></div>
            <i class="bi bi-person-circle fs-4 text-primary"></i>
        </div>
    </header>

    <div class="row g-4 mb-5">
        <div class="col-md-4">
            <div class="stat-card">
                <div class="icon-shape bg-primary bg-opacity-10 text-primary mb-3"><i class="bi bi-ticket-perforated"></i></div>
                <h3 class="fw-bold m-0"><?php echo $total_today; ?></h3>
                <small class="text-muted">Total Tickets</small>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card">
                <div class="icon-shape bg-warning bg-opacity-10 text-warning mb-3"><i class="bi bi-clock-history"></i></div>
                <h3 class="fw-bold m-0 text-warning"><?php echo $waiting; ?></h3>
                <small class="text-muted">En attente</small>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card">
                <div class="icon-shape bg-success bg-opacity-10 text-success mb-3"><i class="bi bi-person-check"></i></div>
                <h3 class="fw-bold m-0 text-success"><?php echo $agents_active; ?></h3>
                <small class="text-muted">Agents Actifs</small>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="content-card shadow-sm h-100">
                <h5 class="fw-bold mb-4">Services Actifs & Guichets</h5>
                <?php foreach($services as $s): ?>
                <div class="service-item d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="m-0 fw-bold"><?php echo $s['nomService']; ?></h6>
                        <small class="text-primary fw-bold">
                            <i class="bi bi-tv me-1"></i>
                            <?php echo $s['guichet_agent'] ? "Guichet " . $s['guichet_agent'] : "Non assigné"; ?>
                        </small>
                    </div>
                    <span class="badge bg-warning-subtle text-warning px-3 py-2 rounded-pill">
                        <?php echo $s['nb_attente']; ?> en attente
                    </span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="content-card shadow-sm h-100">
                <h5 class="fw-bold mb-4">Activité récente</h5>
                <div class="table-responsive">
                    <table class="table table-borderless align-middle">
                        <thead class="text-muted small">
                            <tr><th>Ticket</th><th>Guichet</th><th class="text-end">Statut</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach($recent_tickets as $rt): ?>
                            <tr>
                                <td class="fw-bold"><?php echo $rt['prefix'].'-'.$rt['numero']; ?></td>
                                <td><span class="badge bg-light text-dark border px-3"><?php echo $rt['display_guichet'] ?? '-'; ?></span></td>
                                <td class="text-end">
                                    <span class="badge-status <?php echo ($rt['statusTicket'] == 'en cours') ? 'status-en-cours' : 'status-en-attente'; ?>">
                                        <?php echo $rt['statusTicket']; ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>