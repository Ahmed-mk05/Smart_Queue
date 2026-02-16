<?php
include 'db.php';
$conn = connect_db();

// 1. جلب الخدمات
$services = $conn->query("SELECT * FROM service")->fetchAll(PDO::FETCH_ASSOC);

// 2. جلب الوكلاء مع إحصائياتهم (عدد التذاكر اللي خدموا اليوم)
$agents = $conn->query("
    SELECT u.*, s.nomService, 
    (SELECT COUNT(*) FROM ticket t WHERE t.idUser = u.idUser AND DATE(t.dateTicket) = CURDATE()) as tickets_done
    FROM user u 
    LEFT JOIN service s ON u.idService = s.idService 
    WHERE u.role = 'agent' 
    ORDER BY u.idUser DESC
")->fetchAll(PDO::FETCH_ASSOC);

// 3. منطق التعديل (فتح المودال بالـ PHP)
$edit_agent = null;
if (isset($_GET['edit_id'])) {
    $stmt = $conn->prepare("SELECT * FROM user WHERE idUser = ?");
    $stmt->execute([$_GET['edit_id']]);
    $edit_agent = $stmt->fetch(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QueueFlow | Gérer Agents</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        :root { --sidebar-width: 260px; --primary-color: #2563eb; --bg-light: #f8fafc; }
        body { background-color: var(--bg-light); font-family: 'Segoe UI', system-ui, sans-serif; }
        
        /* Sidebar Design */
        .sidebar { width: var(--sidebar-width); height: 100vh; background: #0f172a; position: fixed; color: white; padding: 1.5rem; z-index: 1000; }
        .nav-link { color: #94a3b8; border-radius: 12px; padding: 0.8rem 1rem; margin-bottom: 0.5rem; display: flex; align-items: center; gap: 12px; transition: 0.2s; text-decoration: none; }
        .nav-link:hover, .nav-link.active { background: var(--primary-color); color: white; }
        
        /* Main Content */
        .main-content { margin-left: var(--sidebar-width); padding: 2.5rem; }
        
        /* Cards & Avatars */
        .agent-card { background: white; border: 1px solid #e2e8f0; border-radius: 20px; padding: 1.5rem; transition: transform 0.2s; height: 100%; }
        .agent-card:hover { transform: translateY(-5px); box-shadow: 0 10px 20px rgba(0,0,0,0.05); }
        .avatar-circle { width: 50px; height: 50px; background: #eff6ff; color: var(--primary-color); border-radius: 15px; display: flex; align-items: center; justify-content: center; font-weight: bold; font-size: 1.2rem; }
        
        /* Modal Overlay for PHP-based Modal */
        .modal-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(15, 23, 42, 0.6); backdrop-filter: blur(4px); z-index: 2000; display: flex; align-items: center; justify-content: center; }
    </style>
</head>
<body>

<aside class="sidebar shadow">
    <div class="d-flex align-items-center gap-3 mb-5 px-2">
        <div class="bg-primary p-2 rounded-3 text-white"><i class="bi bi-intersect"></i></div>
        <span class="fs-4 fw-bold">QueueFlow</span>
    </div>
    
    <nav class="nav flex-column">
        <a href="admin_dashboard.php" class="nav-link"><i class="bi bi-grid-1x2-fill"></i> Vue d'ensemble</a>
        <a href="manage_services.php" class="nav-link"><i class="bi bi-stack"></i> Gérer Services</a>
        <a href="manage_agents.php" class="nav-link active"><i class="bi bi-people"></i> Gérer Agents</a>
        <a href="reports.php" class="nav-link"><i class="bi bi-bar-chart-line"></i> Rapports</a>
    </nav>
    
    <div class="position-absolute bottom-0 start-0 w-100 p-4">
        <a href="logout.php" class="nav-link text-danger border-top pt-3 rounded-0"><i class="bi bi-box-arrow-right"></i> Déconnexion</a>
    </div>
</aside>

<main class="main-content">
    <header class="d-flex justify-content-between align-items-center mb-5">
        <div>
            <h2 class="fw-bold m-0">Gestion des Agents</h2>
            <small class="text-muted">Gérez vos équipes et leurs affectations de guichet.</small>
        </div>
        <div class="d-flex align-items-center gap-3">
            <button class="btn btn-primary rounded-pill px-4 fw-bold shadow-sm" data-bs-toggle="modal" data-bs-target="#addAgentModal">
                <i class="bi bi-plus-lg me-2"></i> Nouvel agent
            </button>
            <div class="d-flex align-items-center gap-3 bg-white p-2 rounded-pill shadow-sm border px-3">
                <span class="small fw-semibold">OULFA, MA</span>
                <div class="vr"></div>
                <i class="bi bi-person-circle fs-4 text-primary"></i>
            </div>
        </div>
    </header>

    <div class="row g-4">
        <?php foreach($agents as $agent): ?>
        <div class="col-md-6 col-lg-4">
            <div class="agent-card shadow-sm">
                <div class="d-flex justify-content-between align-items-start mb-4">
                    <div class="d-flex align-items-center gap-3">
                        <div class="avatar-circle"><?php echo strtoupper(substr($agent['username'], 0, 2)); ?></div>
                        <div>
                            <h6 class="fw-bold m-0"><?php echo htmlspecialchars($agent['username']); ?></h6>
                            <span class="badge bg-success-subtle text-success rounded-pill px-3 small">Actif</span>
                        </div>
                    </div>
                    <div class="dropdown">
                        <button class="btn btn-light btn-sm rounded-circle" data-bs-toggle="dropdown"><i class="bi bi-three-dots-vertical"></i></button>
                        <ul class="dropdown-menu dropdown-menu-end border-0 shadow-sm">
                            <li><a class="dropdown-item text-danger" href="delete_agent.php?id=<?php echo $agent['idUser']; ?>" onclick="return confirm('Supprimer?')"><i class="bi bi-trash me-2"></i>Supprimer</a></li>
                        </ul>
                    </div>
                </div>

                <div class="bg-light rounded-4 p-3 mb-3 border-0">
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted small">Guichet</span>
                        <span class="fw-bold text-primary fs-5"><?php echo $agent['guichet'] ?? '-'; ?></span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted small">Tickets servis</span>
                        <span class="fw-bold"><?php echo $agent['tickets_done']; ?></span>
                    </div>
                </div>

                <div class="mb-4">
                    <p class="text-muted small fw-bold mb-2">Service Assigné:</p>
                    <span class="badge bg-primary-subtle text-primary px-3 py-2 rounded-3">
                        <i class="bi bi-tag-fill me-1"></i> <?php echo htmlspecialchars($agent['nomService'] ?? 'Aucun'); ?>
                    </span>
                </div>

                <a href="manage_agents.php?edit_id=<?php echo $agent['idUser']; ?>" class="btn btn-outline-primary w-100 rounded-pill fw-bold">
                    <i class="bi bi-pencil-square me-2"></i> Modifier
                </a>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</main>

<div class="modal fade" id="addAgentModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header bg-primary text-white p-4">
                <h5 class="fw-bold m-0">Créer un nouvel agent</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="save_agent.php" method="POST" class="p-4">
                <div class="mb-3">
                    <label class="form-label small fw-bold text-muted">Nom d'utilisateur</label>
                    <input type="text" name="username" class="form-control bg-light border-0 py-2" required placeholder="ex: agent_01">
                </div>
                <div class="row mb-3">
                    <div class="col">
                        <label class="form-label small fw-bold text-muted">Guichet</label>
                        <input type="number" name="guichet" class="form-control bg-light border-0 py-2" required>
                    </div>
                    <div class="col">
                        <label class="form-label small fw-bold text-muted">Service</label>
                        <select name="idService" class="form-select bg-light border-0 py-2" required>
                            <?php foreach($services as $s): ?>
                                <option value="<?php echo $s['idService']; ?>"><?php echo $s['nomService']; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="mb-4">
                    <label class="form-label small fw-bold text-muted">Mot de passe</label>
                    <input type="password" name="password" class="form-control bg-light border-0 py-2" required>
                </div>
                <button type="submit" class="btn btn-primary w-100 py-3 fw-bold rounded-3 shadow">Enregistrer l'agent</button>
            </form>
        </div>
    </div>
</div>

<?php if ($edit_agent): ?>
<div class="modal-overlay">
    <div class="modal-dialog modal-dialog-centered" style="width: 500px;">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden bg-white">
            <div class="modal-header p-4 pb-0 border-0">
                <h5 class="fw-bold m-0">Modifier l'Agent: <?php echo $edit_agent['username']; ?></h5>
                <a href="manage_agents.php" class="btn-close"></a>
            </div>
            <form action="update_agent.php" method="POST" class="p-4">
                <input type="hidden" name="idUser" value="<?php echo $edit_agent['idUser']; ?>">
                <div class="mb-3">
                    <label class="form-label small fw-bold text-muted">Username</label>
                    <input type="text" name="username" class="form-control bg-light border-0" value="<?php echo $edit_agent['username']; ?>" required>
                </div>
                <div class="row mb-3">
                    <div class="col">
                        <label class="form-label small fw-bold text-muted">Guichet</label>
                        <input type="number" name="guichet" class="form-control bg-light border-0" value="<?php echo $edit_agent['guichet']; ?>" required>
                    </div>
                    <div class="col">
                        <label class="form-label small fw-bold text-muted">Service</label>
                        <select name="idService" class="form-select bg-light border-0">
                            <?php foreach($services as $s): ?>
                                <option value="<?php echo $s['idService']; ?>" <?php echo ($s['idService'] == $edit_agent['idService']) ? 'selected' : ''; ?>>
                                    <?php echo $s['nomService']; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="mb-4">
                    <label class="form-label small fw-bold text-muted">Mot de passe (Laisser vide si inchangé)</label>
                    <input type="password" name="password" class="form-control bg-light border-0">
                </div>
                <div class="d-flex gap-2">
                    <a href="manage_agents.php" class="btn btn-light w-100 py-2 fw-bold">Annuler</a>
                    <button type="submit" class="btn btn-primary w-100 py-2 fw-bold shadow">Mettre à jour</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>