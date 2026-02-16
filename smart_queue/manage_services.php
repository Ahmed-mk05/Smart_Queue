<?php
include 'db.php';
$conn = connect_db();

// 1. جلب الخدمات من جدول service
$stmt = $conn->prepare("SELECT * FROM service ORDER BY idService DESC");
$stmt->execute();
$services = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 2. منطق التعديل (فتح المودال بالـ PHP بحال صفحة Agents)
$edit_service_data = null;
if (isset($_GET['edit_id'])) {
    $stmtE = $conn->prepare("SELECT * FROM service WHERE idService = ?");
    $stmtE->execute([$_GET['edit_id']]);
    $edit_service_data = $stmtE->fetch(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QueueFlow | Gérer Services</title>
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
        
        /* Table Style */
        .table-container { background: white; border-radius: 20px; border: 1px solid #e2e8f0; box-shadow: 0 4px 6px rgba(0,0,0,0.02); overflow: hidden; }
        .prefix-badge { width: 40px; height: 40px; display: flex; align-items: center; justify-content: center; background: #eff6ff; color: var(--primary-color); border-radius: 10px; font-weight: 800; }
        
        /* Modal Overlay for PHP-based Modal */
        .modal-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(15, 23, 42, 0.6); backdrop-filter: blur(4px); z-index: 2000; display: flex; align-items: center; justify-content: center; }
    </style>
</head>
<body>

<aside class="sidebar shadow">
    <div class="d-flex align-items-center gap-3 mb-5 px-2">
        <div class="bg-primary p-2 rounded-3 text-white"><i class="bi bi-intersect"></i></div>
        <span class="fs-4 fw-bold text-white">QueueFlow</span>
    </div>
    
    <nav class="nav flex-column">
        <a href="admin_dashboard.php" class="nav-link"><i class="bi bi-grid-1x2-fill"></i> Vue d'ensemble</a>
        <a href="manage_services.php" class="nav-link active"><i class="bi bi-stack"></i> Gérer Services</a>
        <a href="manage_agents.php" class="nav-link"><i class="bi bi-people"></i> Gérer Agents</a>
        <a href="reports.php" class="nav-link"><i class="bi bi-bar-chart-line"></i> Rapports</a>
    </nav>
    
    <div class="position-absolute bottom-0 start-0 w-100 p-4">
        <a href="logout.php" class="nav-link text-danger border-top pt-3 rounded-0"><i class="bi bi-box-arrow-right"></i> Déconnexion</a>
    </div>
</aside>

<main class="main-content">
    <header class="d-flex justify-content-between align-items-center mb-5">
        <div>
            <h2 class="fw-bold m-0">Gestion des Services</h2>
            <small class="text-muted">Configurez les départements et les préfixes de tickets.</small>
        </div>
        <div class="d-flex align-items-center gap-3">
            <button class="btn btn-primary rounded-pill px-4 fw-bold shadow-sm" data-bs-toggle="modal" data-bs-target="#addServiceModal">
                <i class="bi bi-plus-lg me-2"></i> Nouveau service
            </button>
            <div class="d-flex align-items-center gap-3 bg-white p-2 rounded-pill shadow-sm border px-3">
                <span class="small fw-semibold">OULFA, MA</span>
                <div class="vr"></div>
                <i class="bi bi-person-circle fs-4 text-primary"></i>
            </div>
        </div>
    </header>

    <div class="table-container shadow-sm">
        <table class="table align-middle mb-0">
            <thead class="bg-light">
                <tr class="text-muted small">
                    <th class="ps-4 py-3">PRÉFIXE</th>
                    <th class="py-3">NOM DU SERVICE</th>
                    <th class="py-3">DESCRIPTION</th>
                    <th class="py-3 text-center">STATUT</th>
                    <th class="text-end pe-4 py-3">ACTIONS</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($services as $s): ?>
                <tr>
                    <td class="ps-4">
                        <div class="prefix-badge"><?php echo htmlspecialchars($s['prefix']); ?></div>
                    </td>
                    <td><h6 class="fw-bold mb-0"><?php echo htmlspecialchars($s['nomService']); ?></h6></td>
                    <td class="text-muted small"><?php echo htmlspecialchars($s['description']); ?></td>
                    <td class="text-center">
                        <span class="badge bg-success-subtle text-success rounded-pill px-3 py-2">✓ Actif</span>
                    </td>
                    <td class="text-end pe-4">
                        <div class="d-flex justify-content-end gap-2">
                            <a href="manage_services.php?edit_id=<?php echo $s['idService']; ?>" class="btn btn-sm btn-light border rounded-pill px-3 fw-bold">
                                <i class="bi bi-pencil me-1"></i> Modifier
                            </a>
                            <a href="delete_service.php?id=<?php echo $s['idService']; ?>" class="btn btn-sm btn-light border text-danger rounded-pill" onclick="return confirm('Supprimer ce service ?')">
                                <i class="bi bi-trash"></i>
                            </a>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</main>

<div class="modal fade" id="addServiceModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header bg-primary text-white p-4">
                <h5 class="fw-bold m-0">Créer un nouveau service</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="save_service.php" method="POST" class="p-4">
                <div class="row g-3">
                    <div class="col-8">
                        <label class="form-label small fw-bold text-muted">Nom du service</label>
                        <input type="text" name="nomService" class="form-control bg-light border-0 py-2" placeholder="Ex: Accueil" required>
                    </div>
                    <div class="col-4">
                        <label class="form-label small fw-bold text-muted">Préfixe</label>
                        <input type="text" name="prefix" class="form-control bg-light border-0 py-2 text-center fw-bold" placeholder="Ex: A" maxlength="2" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-bold text-muted">Description</label>
                        <textarea name="description" class="form-control bg-light border-0" rows="3" placeholder="Décrivez le service..."></textarea>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary w-100 py-3 fw-bold rounded-3 shadow mt-4">Créer le service</button>
            </form>
        </div>
    </div>
</div>

<?php if ($edit_service_data): ?>
<div class="modal-overlay">
    <div class="modal-dialog modal-dialog-centered" style="width: 500px;">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden bg-white">
            <div class="modal-header p-4 pb-0 border-0">
                <h5 class="fw-bold m-0">Modifier Service: <?php echo $edit_service_data['nomService']; ?></h5>
                <a href="manage_services.php" class="btn-close"></a>
            </div>
            <form action="update_service.php" method="POST" class="p-4">
                <input type="hidden" name="idService" value="<?php echo $edit_service_data['idService']; ?>">
                <div class="row g-3">
                    <div class="col-8">
                        <label class="form-label small fw-bold text-muted">Nom du service</label>
                        <input type="text" name="nomService" class="form-control bg-light border-0" value="<?php echo htmlspecialchars($edit_service_data['nomService']); ?>" required>
                    </div>
                    <div class="col-4">
                        <label class="form-label small fw-bold text-muted">Préfixe</label>
                        <input type="text" name="prefix" class="form-control bg-light border-0 text-center fw-bold" value="<?php echo htmlspecialchars($edit_service_data['prefix']); ?>" maxlength="2" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-bold text-muted">Description</label>
                        <textarea name="description" class="form-control bg-light border-0" rows="3"><?php echo htmlspecialchars($edit_service_data['description']); ?></textarea>
                    </div>
                </div>
                <div class="d-flex gap-2 mt-4">
                    <a href="manage_services.php" class="btn btn-light w-100 py-2 fw-bold">Annuler</a>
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