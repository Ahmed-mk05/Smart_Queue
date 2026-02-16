<?php
include 'db.php';
$conn = connect_db();
$error = "";

// تحديد الدور المختار من الرابط (Default: visiteur)
$role = isset($_GET['role']) ? $_GET['role'] : 'visiteur';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    // 1. منطق دخول الموظفين (Admin / Agent)
    if (isset($_POST['login_user'])) {
        $username = $_POST['username'];
        $password = $_POST['password']; // نصيحة: فالمستقبل استعمل password_hash
        $selected_role = $role;

        $stmt = $conn->prepare("SELECT * FROM user WHERE username = ? AND password = ? AND role = ?");
        $stmt->execute([$username, $password, $selected_role]);
        $user = $stmt->fetch();

        if ($user) {
            if (session_status() === PHP_SESSION_NONE) { session_start(); }
            
            // --- التعديل المهم هنا ---
            $_SESSION['user_id'] = $user['idUser'];
            $_SESSION['nomUser'] = $user['nomUser'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['guichet'] = $user['guichet']; // هنا فين كنخزنو رقم الشباك
            // ------------------------

            if ($user['role'] == 'admin') {
                header("Location: admin_dashboard.php");
            } else {
                header("Location: agent_dashboard.php");
            }
            exit();
        } else {
            $error = "Accès refusé : Identifiants incorrects.";
        }
    }

    // 2. منطق دخول المواطن (Visiteur)
    if (isset($_POST['login_citoyen'])) {
        $cni = $_POST['cni'];
        
        $stmt = $conn->prepare("SELECT * FROM citoyen WHERE cni = ?");
        $stmt->execute([$cni]);
        $citoyen = $stmt->fetch();

        if ($citoyen) {
            if (session_status() === PHP_SESSION_NONE) { session_start(); }
            $_SESSION['citoyen'] = $citoyen;
            header("Location: selection_service.php");
            exit();
        } else {
            $error = "Ce numéro de CNI n'existe pas.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Smart Queue - Connexion</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        :root { --primary-color: #0d6efd; }
        body, html { height: 100%; margin: 0; font-family: 'Segoe UI', sans-serif; overflow: hidden; }
        
        .split-container { display: flex; height: 100vh; width: 100%; }
        
        /* الجهة اليسرى: الفورم */
        .login-side { flex: 1; display: flex; align-items: center; justify-content: center; background: #fff; padding: 40px; }
        .form-wrapper { width: 100%; max-width: 400px; }
        
        /* الجهة اليمنى: اللوغو والجمالية */
        .info-side { 
            flex: 1.2; 
            background: #1a44a1; /* لون أزرق غامق خلفي */
            display: flex; flex-direction: column; align-items: center; justify-content: center; 
            color: white;
            position: relative; text-align: center; 
        }

        /* الطبقة الملونة فوق الصورة باش تبان الكتابة */
        .info-side::before {
            content: ""; position: absolute; top: 0; left: 0; width: 100%; height: 100%;
            background: linear-gradient(135deg, rgba(26, 68, 161, 0.85) 0%, rgba(13, 110, 253, 0.85) 100%);
            z-index: 2;
        }

        .info-side::after {
            content: ""; position: absolute; width: 100%; height: 100%;
            background: url('image/V803413658_g.jpg'); 
            background-position: center;
            background-size: cover;
            opacity: 1.5; /* الصورة باهتة شوية باش الكتابة تخرج */
            z-index: 0;
        }

        /* ضمان أن النص واللوغو فوق الطبقات */
        .info-side > * { position: relative; z-index: 3; }

        .logo-box { 
            background: rgba(255, 255, 255, 0.2); 
            padding: 20px; border-radius: 20px; 
            backdrop-filter: blur(10px); margin-bottom: 20px;
            font-size: 50px;
            border: 1px solid rgba(255,255,255,0.3);
        }

        /* توضيح العناوين */
        h1.display-4 { font-weight: 800 !important; text-shadow: 2px 2px 4px rgba(0,0,0,0.2); }
        .info-desc { font-size: 1.2rem; font-weight: 600; color: #ffffff; margin-top: 10px; }
        
        .role-card { 
            text-decoration: none; color: #444; display: block;
            border: 2px solid #eee; border-radius: 15px; transition: 0.3s;
            background: #fff; padding: 15px; font-weight: 600;
        }
        .role-card:hover { border-color: #0d6efd; transform: translateY(-3px); }
        .role-card.active { border-color: #0d6efd; background-color: #f0f7ff; color: #0d6efd; }
        
        .icon-box { 
            width: 40px; height: 40px; border-radius: 10px; 
            display: flex; align-items: center; justify-content: center; 
            margin: 0 auto 8px; font-size: 18px; 
        }

        .btn-custom { border-radius: 12px; padding: 12px; font-weight: 700; transition: 0.3s; }

        @media (max-width: 992px) { .info-side { display: none; } }
    </style>
</head>
<body>

<div class="split-container">
    <div class="login-side">
        <div class="form-wrapper">
            <h2 class="fw-bold mb-1">Bienvenue !</h2>
            <p class="text-muted mb-4 small">Veuillez choisir votre profil pour vous connecter.</p>
            
            <div class="row g-2 mb-4">
                <div class="col-4 text-center">
                    <a href="?role=admin" class="role-card <?php echo $role == 'admin' ? 'active' : ''; ?>">
                        <div class="icon-box <?php echo $role == 'admin' ? 'bg-primary text-white' : 'bg-light'; ?>"><i class="bi bi-shield-lock"></i></div>
                        <span class="small fw-bold">Admin</span>
                    </a>
                </div>
                <div class="col-4 text-center">
                    <a href="?role=agent" class="role-card <?php echo $role == 'agent' ? 'active' : ''; ?>">
                        <div class="icon-box <?php echo $role == 'agent' ? 'bg-info text-white' : 'bg-light'; ?>"><i class="bi bi-person-badge"></i></div>
                        <span class="small fw-bold">Agent</span>
                    </a>
                </div>
                <div class="col-4 text-center">
                    <a href="?role=visiteur" class="role-card <?php echo $role == 'visiteur' ? 'active' : ''; ?>">
                        <div class="icon-box <?php echo $role == 'visiteur' ? 'bg-success text-white' : 'bg-light'; ?>"><i class="bi bi-people"></i></div>
                        <span class="small fw-bold">Visiteur</span>
                    </a>
                </div>
            </div>

            <?php if($error): ?>
                <div class="alert alert-danger py-2 text-center small border-0 shadow-sm mb-3"><?php echo $error; ?></div>
            <?php endif; ?>

            <form method="POST" action="login.php?role=<?php echo $role; ?>">
                <?php if($role == 'visiteur'): ?>
                    <div class="mb-3">
                        <label class="form-label text-dark small fw-bold">NUMÉRO DE CNI</label>
                        <div class="input-group shadow-sm">
                            <span class="input-group-text bg-light border-0"><i class="bi bi-card-text"></i></span>
                            <input type="text" name="cni" class="form-control bg-light border-0" placeholder="Ex: AB123456" required>
                        </div>
                    </div>
                    <button type="submit" name="login_citoyen" class="btn btn-success btn-custom w-100 shadow-sm mt-2">
                        Accéder aux Services <i class="bi bi-arrow-right ms-2"></i>
                    </button>
                    <div class="text-center mt-4">
                        <span class="text-muted small">Nouveau ici ?</span> 
                        <a href="register_citoyen.php" class="text-success small fw-bold text-decoration-none border-bottom border-success">Inscrivez-vous</a>
                    </div>

                <?php else: ?>
                    <div class="mb-3">
                        <label class="form-label text-dark small fw-bold">IDENTIFIANT (<?php echo strtoupper($role); ?>)</label>
                        <div class="input-group shadow-sm">
                            <span class="input-group-text bg-light border-0"><i class="bi bi-person"></i></span>
                            <input type="text" name="username" class="form-control bg-light border-0" placeholder="admin" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-dark small fw-bold">MOT DE PASSE</label>
                        <div class="input-group shadow-sm">
                            <span class="input-group-text bg-light border-0"><i class="bi bi-lock"></i></span>
                            <input type="password" name="password" class="form-control bg-light border-0" placeholder="••••••••" required>
                        </div>
                    </div>
                    <button type="submit" name="login_user" class="btn btn-primary btn-custom w-100 shadow-sm mt-2">
                        Se connecter <i class="bi bi-box-arrow-in-right ms-2"></i>
                    </button>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <div class="info-side">
        <div class="logo-box shadow-lg">
            <i class="bi bi-layers-fill"></i>
        </div>
        <h1 class="fw-bold display-4 mb-2">Smart Queue</h1>
        <p class="info-desc">Gérez vos files d'attente de manière intelligente et efficace.</p>
        <div class="mt-4">
            <span class="badge bg-white text-primary px-4 py-2 rounded-pill fw-bold shadow">Version 1.0</span>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>