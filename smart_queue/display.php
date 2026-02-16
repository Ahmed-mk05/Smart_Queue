<?php
include 'db.php';
$conn = connect_db();
$services = $conn->query("SELECT * FROM service")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <title>QueueFlow - Affichage en temps réel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body {
            background-color: #f4f7fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        /* Header */
        .navbar-custom {
            background: white;
            padding: 15px 30px;
            border-bottom: 1px solid #e1e8f0;
        }

        .brand-logo {
            color: #000;
            font-weight: 700;
            font-size: 1.4rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .logo-icon {
            background: #2563eb;
            color: white;
            padding: 5px 8px;
            border-radius: 8px;
        }

        /* Guichet Cards */
        .guichet-card {
            background: white;
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.03);
            border: 1px solid #edf2f7;
            text-align: center;
            position: relative;
            min-height: 200px;
        }

        .guichet-label {
            font-size: 1.1rem;
            color: #94a3b8;
            font-weight: 500;
        }

        .guichet-badge {
            position: absolute;
            top: 20px;
            right: 20px;
            background: #2563eb;
            color: white;
            width: 45px;
            height: 45px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
        }

        .ticket-number {
            font-size: 4rem;
            font-weight: 800;
            color: #2563eb;
            margin: 15px 0;
            letter-spacing: -2px;
        }

        /* File d'attente */
        .sidebar-right {
            background: white;
            border-radius: 24px;
            padding: 25px;
            height: calc(100vh - 120px);
        }

        .queue-item {
            background: #f8fafc;
            border-radius: 15px;
            padding: 15px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 12px;
            border: 1px solid #f1f5f9;
        }

        .q-rank {
            color: #94a3b8;
            font-weight: 600;
            font-size: 0.9rem;
            margin-right: 15px;
        }

        .q-number {
            font-weight: 700;
            color: #1e293b;
            font-size: 1.1rem;
        }

        .q-service {
            color: #64748b;
            font-size: 0.85rem;
        }

        /* Filter Tabs */
        .filter-tabs {
            display: flex;
            gap: 8px;
            overflow-x: auto;
            padding-bottom: 15px;
            scrollbar-width: none;
        }

        .filter-btn {
            padding: 8px 18px;
            border-radius: 50px;
            background: #f1f5f9;
            border: none;
            color: #64748b;
            font-size: 0.85rem;
            font-weight: 600;
            white-space: nowrap;
        }

        .filter-btn.active {
            background: #2563eb;
            color: white;
        }

        /* Table Historique */
        .hist-card {
            background: white;
            border-radius: 20px;
            padding: 25px;
            margin-top: 30px;
            border: 1px solid #edf2f7;
        }

        .status-pill {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .status-encours {
            background: #eff6ff;
            color: #2563eb;
        }

        .btn-outline-secondary {
            border-color: #e1e8f0;
            color: #64748b;
            background: #fff;
            font-size: 0.9rem;
            font-weight: 600;
            transition: all 0.2s;
        }

        .btn-outline-secondary:hover {
            background: #f8fafc;
            border-color: #cbd5e1;
            color: #1e293b;
            transform: translateX(-3px);
        }
    </style>
</head>

<body>

    <nav class="navbar-custom d-flex justify-content-between align-items-center">
        <div class="d-flex align-items-center gap-4">
            <a href="take_ticket.php" class="btn btn-outline-secondary rounded-pill px-3 shadow-sm">
                <i class="bi bi-arrow-left me-1"></i> Retour
            </a>

            <div class="brand-logo">
                <div class="logo-icon"><i class="bi bi-buildings-fill"></i></div>
                <div>QueueFlow <br><small class="text-muted fw-normal" style="font-size: 0.7rem;">Affichage en temps réel</small></div>
            </div>
        </div>
        <div class="text-muted fs-5 fw-bold"><i class="bi bi-clock me-2"></i><span id="live-clock">00:00</span></div>
        </nav>

        <div class="container-fluid py-4">
            <div class="row g-4">
                <div class="col-lg-8">
                    <h5 class="mb-4 fw-bold text-dark"><i class="bi bi-broadcast text-primary me-2"></i>En cours de traitement</h5>
                    <div class="row g-4" id="active-area">
                    </div>

                    <div class="hist-card">
                        <h5 class="fw-bold mb-4">Historique récent</h5>
                        <table class="table">
                            <thead class="table-light">
                                <tr>
                                    <th>Ticket</th>
                                    <th>Service</th>
                                    <th>Guichet</th>
                                    <th>Statut</th>
                                </tr>
                            </thead>
                            <tbody id="hist-area">
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="sidebar-right">
                        <h5 class="fw-bold mb-3">File d'attente <span class="text-muted fs-6" id="total-wait">(0)</span></h5>

                        <div class="filter-tabs">
                            <button class="filter-btn active" onclick="setFilter('all', this)">Tous</button>
                            <?php foreach ($services as $s): ?>
                                <button class="filter-btn" onclick="setFilter('<?= $s['nomService'] ?>', this)"><?= $s['nomService'] ?></button>
                            <?php endforeach; ?>
                        </div>

                        <div id="queue-area" style="overflow-y: auto; height: calc(100vh - 320px); padding-right: 5px;">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <audio id="ding" src="https://assets.mixkit.co/active_storage/sfx/2869/2869-preview.mp3"></audio>

        <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
        <script>
            let filter = 'all';

            function setFilter(val, btn) {
                filter = val;
                $('.filter-btn').removeClass('active');
                $(btn).addClass('active');
                fetchData();
            }

            function fetchData() {
                $.ajax({
                    url: 'get_display_data.php',
                    data: {
                        service: filter
                    },
                    dataType: 'json',
                    success: function(res) {
                        // 1. الأرقام النشطة
                        let activeHtml = '';
                        res.active.forEach(t => {
                            activeHtml += `
                        <div class="col-md-6">
                            <div class="guichet-card">
                                <div class="guichet-badge">${t.guichet}</div>
                                <div class="guichet-label">Guichet</div>
                                <div class="ticket-number">${t.prefix}${t.numero.toString().padStart(3, '0')}</div>
                                <div class="text-muted fw-bold">${t.nomService}</div>
                            </div>
                        </div>`;
                        });
                        $('#active-area').html(activeHtml);

                        // 2. لائحة الانتظار
                        let queueHtml = '';
                        res.queue.forEach((q, i) => {
                            queueHtml += `
                        <div class="queue-item">
                            <div class="d-flex align-items-center">
                                <span class="q-rank">${i+1}</span>
                                <span class="q-number">${q.prefix}${q.numero.toString().padStart(3, '0')}</span>
                            </div>
                            <span class="q-service">${q.nomService}</span>
                        </div>`;
                        });
                        $('#queue-area').html(queueHtml);
                        $('#total-wait').text(`(${res.queue.length} en attente)`);

                        if (res.play_sound) document.getElementById('ding').play();
                    }
                });
            }

            setInterval(() => {
                $('#live-clock').text(new Date().toLocaleTimeString('fr-FR', {
                    hour: '2-digit',
                    minute: '2-digit'
                }));
                fetchData();
            }, 3000);
        </script>
</body>

</html>