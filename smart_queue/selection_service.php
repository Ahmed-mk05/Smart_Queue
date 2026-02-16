<?php
session_start();
include 'db.php';
$conn = connect_db();

$services = $conn->query("SELECT * FROM service WHERE statusService = 'active'")->fetchAll();

// مصفوفة للصور التوضيحية (تقدر تبدل الروابط بصور من عندك)
$service_images = [
    'Accueil général' => 'image/accueil.png',
    'Documents administratifs' => 'image/document.jfif',
    'Services bancaires' => 'https://images.unsplash.com/photo-1501167786227-4cba60f6d58f?auto=format&fit=crop&w=400&q=80'
];
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SmartQueue | Portails des Services</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;600;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-color: #f0f4f8;
            --accent-color: #2563eb;
            --card-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.05), 0 10px 10px -5px rgba(0, 0, 0, 0.02);
        }

        body {
            background: linear-gradient(135deg, #f6f8fb 0%, #e5eef9 100%);
            font-family: 'Plus Jakarta Sans', sans-serif;
            min-height: 100vh;
        }

        /* Navbar Style */
        .navbar {
            background: rgba(255, 255, 255, 0.8);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.3);
            padding: 15px 0;
        }

        .navbar-brand {
            font-weight: 800;
            color: var(--accent-color) !important;
            font-size: 1.5rem;
        }

        .header-bg {
            padding: 80px 0 40px;
            background: url('https://www.transparenttextures.com/patterns/cubes.png');
        }

        /* Service Cards */
        .service-card {
            background: white;
            border-radius: 28px;
            overflow: hidden;
            border: none;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            height: 100%;
            box-shadow: var(--card-shadow);
            text-decoration: none;
            color: inherit;
            display: flex;
            flex-direction: column;
        }

        .service-card:hover {
            transform: translateY(-12px) scale(1.02);
            box-shadow: 0 35px 60px -15px rgba(0, 0, 0, 0.1);
        }

        .card-img-container {
            height: 180px;
            overflow: hidden;
            position: relative;
        }

        .card-img-container img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s;
        }

        .service-card:hover .card-img-container img {
            transform: scale(1.1);
        }

        /* Badge status */
        .badge-status {
            position: absolute;
            top: 15px;
            right: 15px;
            background: rgba(255, 255, 255, 0.9);
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 700;
            color: #10b981;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .card-body {
            padding: 25px;
            flex-grow: 1;
        }

        .icon-box {
            width: 50px;
            height: 50px;
            background: #eff6ff;
            color: var(--accent-color);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-bottom: 15px;
        }

        .card-title {
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 10px;
        }

        .waiting-box {
            background: #f8fafc;
            border-radius: 15px;
            padding: 12px;
            display: flex;
            justify-content: space-around;
            margin-top: auto;
        }

        .stat-val {
            display: block;
            font-weight: 800;
            color: #1e293b;
            font-size: 1.1rem;
        }

        .stat-lbl {
            font-size: 0.7rem;
            color: #94a3b8;
            text-transform: uppercase;
        }

        .btn-display-pro {
            background: var(--accent-color);
            color: white;
            padding: 16px 35px;
            border-radius: 50px;
            font-weight: 700;
            text-decoration: none;
            box-shadow: 0 10px 20px rgba(37, 99, 235, 0.2);
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 12px;
        }

        .fw-800 {
            font-weight: 800;
        }

        .bg-primary-soft {
            background-color: rgba(37, 99, 235, 0.1);
        }

        /* ستايل صناديق الخطوات */
        .step-box {
            background: white;
            border-radius: 20px;
            position: relative;
            transition: all 0.3s;
            border: 1px solid rgba(0, 0, 0, 0.05);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.02);
        }

        .step-icon {
            position: absolute;
            top: -10px;
            left: 50%;
            transform: translateX(-50%);
            background: var(--accent-color);
            color: white;
            width: 25px;
            height: 25px;
            border-radius: 50%;
            font-size: 0.8rem;
            font-weight: bold;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 10px rgba(37, 99, 235, 0.3);
        }

        .step-box:hover {
            transform: translateY(-5px);
            border-color: var(--accent-color);
        }
    </style>
</head>

<body>

<nav class="navbar sticky-top bg-white border-bottom py-3">
        <div class="container">
            <a class="navbar-brand fw-bold text-primary" href="#">
                <i class="bi bi-lightning-charge-fill"></i> SmartQueue
            </a>
            <div class="d-flex align-items-center gap-3">
                <span class="text-muted small d-none d-md-block">OULFA , MA</span>
                <div class="vr d-none d-md-block"></div>
                
                <i class="bi bi-person-circle fs-4 text-secondary"></i>
                <a href="login.php" class="btn btn-sm btn-outline-danger rounded-pill px-3 fw-bold d-flex align-items-center gap-2">
                    <i class="bi bi-box-arrow-right"></i>
                    <span class="d-none d-sm-inline">Déconnexion</span>
                </a>

            </div>
        </div>
    </nav>
    <div class="header-bg text-center py-5">
        <div class="container">
            <h1 class="display-4 fw-800 mb-2">Bienvenue au <span class="text-primary">SmartQueue</span></h1>
            <p class="lead text-muted mb-5">Suivez les étapes simples pour obtenir votre service</p>

            <div class="row justify-content-center mb-5 g-4">
                <div class="col-6 col-md-3">
                    <div class="step-box p-3">
                        <div class="step-icon">1</div>
                        <i class="bi bi-list-check fs-2 text-primary"></i>
                        <h6 class="mt-2 fw-bold">Choisissez</h6>
                        <p class="small text-muted mb-0">Sélectionnez votre service</p>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="step-box p-3">
                        <div class="step-icon">2</div>
                        <i class="bi bi-ticket-perforated fs-2 text-primary"></i>
                        <h6 class="mt-2 fw-bold">Obtenez</h6>
                        <p class="small text-muted mb-0">Prenez votre ticket unique</p>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="step-box p-3">
                        <div class="step-icon">3</div>
                        <i class="bi bi-clock-history fs-2 text-primary"></i>
                        <h6 class="mt-2 fw-bold">Attendez</h6>
                        <p class="small text-muted mb-0">Suivez l'écran d'affichage</p>
                    </div>
                </div>
            </div>

            <div class="mb-4">
                <span class="badge bg-primary-soft text-primary px-3 py-2 rounded-pill">
                    <i class="bi bi-arrow-down me-1"></i> Sélectionnez un service ci-dessous
                </span>
            </div>
        </div>
    </div>

    <div class="container pb-5">
        <div class="row g-4 justify-content-center">
            <?php foreach ($services as $service):
                $stmt = $conn->prepare("SELECT COUNT(*) FROM ticket WHERE idService = ? AND statusTicket = 'en attente'");
                $stmt->execute([$service['idService']]);
                $waiting = $stmt->fetchColumn();

                // اختيار صورة عشوائية إذا لم تكن موجودة
                $img = $service_images[$service['nomService']] ?? 'https://images.unsplash.com/photo-1450101499163-c8848c66ca85?auto=format&fit=crop&w=400&q=80';
            ?>
                <div class="col-md-6 col-lg-4">
                    <a href="take_ticket.php?service_id=<?= $service['idService'] ?>" class="service-card">
                        <div class="card-img-container">
                            <div class="badge-status">
                                <span class="spinner-grow spinner-grow-sm"></span> En ligne
                            </div>
                            <img src="<?= $img ?>" alt="Service Image">
                        </div>
                        <div class="card-body">
                            <div class="icon-box">
                                <i class="bi <?= $service['icon'] ?? 'bi-briefcase' ?>"></i>
                            </div>
                            <h4 class="card-title"><?= htmlspecialchars($service['nomService']) ?></h4>
                            <p class="text-muted small mb-4">Accédez à ce service en quelques minutes. Service rapide et efficace.</p>

                            <div class="waiting-box">
                                <div class="text-center">
                                    <span class="stat-val"><?= $waiting ?></span>
                                    <span class="stat-lbl">Clients</span>
                                </div>
                                <div class="text-center border-start ps-3 border-end pe-3">
                                    <span class="stat-val">~<?= $waiting * 5 ?></span>
                                    <span class="stat-lbl">Minutes</span>
                                </div>
                                <div class="text-center">
                                    <span class="stat-val text-success">Active</span>
                                    <span class="stat-lbl">Status</span>
                                </div>
                            </div>
                        </div>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="text-center mt-5">
            <a href="display.php" class="btn-display-pro">
                <i class="bi bi-display"></i>
                Accéder à l'écran d'affichage
            </a>
        </div>
    </div>
    <footer class="mt-auto py-5 border-top bg-white">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-6 text-center text-md-start">
                    <div class="d-flex align-items-center justify-content-center justify-content-md-start mb-2">
                        <i class="bi bi-lightning-charge-fill text-primary me-2"></i>
                        <span class="fw-bold text-dark">SmartQueue System</span>
                    </div>
                    <p class="text-muted small mb-0">© 2024 SmartQueue. Solution de gestion d'attente intelligente.</p>
                </div>
                <div class="col-md-6 text-center text-md-end mt-4 mt-md-0">
                    <div class="social-links">
                        <a href="#" class="text-muted me-3 text-decoration-none small"><i class="bi bi-shield-check"></i> Confidentialité</a>
                        <a href="#" class="text-muted text-decoration-none small"><i class="bi bi-info-circle"></i> Support technique</a>
                    </div>
                    <div class="mt-3">
                        <span class="badge bg-light text-dark border p-2">
                            <i class="bi bi-hdd-network me-1"></i> Borne active: 01
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </footer>

    <style>
        /* إضافة بسيطة للـ CSS باش الـ footer يبقى لتحت ديما */
        body {
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }

        .container {
            flex: 1 0 auto;
        }

        footer {
            flex-shrink: 0;
            background: rgba(255, 255, 255, 0.8) !important;
            backdrop-filter: blur(5px);
        }

        .social-links a:hover {
            color: var(--accent-color) !important;
        }
    </style>
</body>

</html>