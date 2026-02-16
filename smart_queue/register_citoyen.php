<?php
include 'db.php';
$conn = connect_db();
$message = "";
$messageClass = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nom = $_POST['nom'];
    $prenom = $_POST['prenom'];
    $cni = $_POST['cni'];

    // التحقق من أن الرقم الوطني غير موجود مسبقاً
    $check = $conn->prepare("SELECT * FROM citoyen WHERE cni = ?");
    $check->execute([$cni]);
    
    if ($check->rowCount() > 0) {
        $message = "Ce numéro de CNI est déjà enregistré.";
        $messageClass = "alert-danger";
    } else {
        $stmt = $conn->prepare("INSERT INTO citoyen (nom, prenom, cni) VALUES (?, ?, ?)");
        if ($stmt->execute([$nom, $prenom, $cni])) {
            $message = "Inscription réussie ! Vous pouvez اآلان se connecter.";
            $messageClass = "alert-success";
        } else {
            $message = "Une erreur est survenue.";
            $messageClass = "alert-danger";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Smart Queue - Inscription</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body, html { height: 100%; margin: 0; font-family: 'Segoe UI', sans-serif; overflow: hidden; }
        .split-container { display: flex; height: 100vh; width: 100%; }
        
        /* الجهة اليسرى: فورم التسجيل */
        .register-side { flex: 1; display: flex; align-items: center; justify-content: center; background: #fff; padding: 40px; }
        .form-wrapper { width: 100%; max-width: 400px; }
        
        /* الجهة اليمنى: الجمالية */
        .info-side { 
            flex: 1.2; 
            background: linear-gradient(135deg, #198754 0%, #146c43 100%); 
            display: flex; flex-direction: column; align-items: center; justify-content: center; 
            color: white; position: relative; text-align: center; 
        }

        /* إضافة صورة توضيحية بسيطة */
        .info-side::after {
            content: ""; position: absolute; width: 100%; height: 100%;
            background: url('https://illustrations.popsy.co/white/creative-work.svg') no-repeat center;
            background-size: 60%;
            opacity: 0.2;
        }

        .info-side > * { position: relative; z-index: 2; }

        .btn-register { border-radius: 12px; padding: 12px; font-weight: 700; background-color: #198754; border: none; }
        .btn-register:hover { background-color: #146c43; }
        
        .form-control { border-radius: 10px; padding: 12px; background: #f8f9fa; border: 1px solid #eee; }
        .form-control:focus { box-shadow: none; border-color: #198754; }

        @media (max-width: 992px) { .info-side { display: none; } }
    </style>
</head>
<body>

<div class="split-container">
    <div class="register-side">
        <div class="form-wrapper">
            <a href="login.php" class="text-decoration-none text-muted small mb-4 d-inline-block">
                <i class="bi bi-arrow-left"></i> Retour à la connexion
            </a>
            <h2 class="fw-bold mb-1 text-success">Créer un compte</h2>
            <p class="text-muted mb-4 small">Rejoignez Smart Queue pour gagner du temps.</p>

            <?php if($message): ?>
                <div class="alert <?php echo $messageClass; ?> py-2 small border-0 shadow-sm mb-3 text-center">
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>

            <form method="POST">
                <div class="mb-3">
                    <label class="form-label text-dark small fw-bold">NOM</label>
                    <input type="text" name="nom" class="form-control" placeholder="Votre nom" required>
                </div>
                <div class="mb-3">
                    <label class="form-label text-dark small fw-bold">PRÉNOM</label>
                    <input type="text" name="prenom" class="form-control" placeholder="Votre prénom" required>
                </div>
                <div class="mb-4">
                    <label class="form-label text-dark small fw-bold">NUMÉRO DE CNI</label>
                    <input type="text" name="cni" class="form-control" placeholder="Ex: AB123456" required>
                </div>
                <button type="submit" class="btn btn-success btn-register w-100 shadow-sm">
                    S'inscrire maintenant <i class="bi bi-check-circle ms-2"></i>
                </button>
            </form>
        </div>
    </div>

    <div class="info-side">
        <h1 class="fw-bold display-4 mb-2">Inscription Citoyen</h1>
        <p class="fs-5 opacity-75">Simplifiez vos démarches administratives</p>
        <div class="mt-4">
            <div class="badge bg-white text-success px-4 py-2 rounded-pill fw-bold shadow">Rapide & Gratuit</div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>