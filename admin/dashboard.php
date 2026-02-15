<?php
declare(strict_types=1);
require __DIR__ . '/_guard.php';
require_once __DIR__ . '/../app/csrf.php';
?>
<!DOCTYPE html>
<html lang="fr" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard • Vote Électronique</title>

    <link rel="icon" href="<?=htmlspecialchars(app_url('/assets/favicon.svg'))?>">
    <?php include __DIR__ . '/../partial/head-assets.php'; ?>
</head>
<body class="layout-fixed">
    <div class="wrapper">
        <?php include __DIR__ . '/../partial/sidebar.php'; ?>
        <div class="main">
            <?php include __DIR__ . '/../partial/topbar.php'; ?>

            <main class="content">
                <div class="container-fluid p-0">
                    <div class="d-flex justify-content-between align-items-center mb-3 page-header">
                        <h1 class="h3 mb-0">Dashboard</h1>
                        <a class="btn btn-outline-secondary" href="<?=htmlspecialchars(app_url('/admin/logout.php'))?>">
                            <i class="bi bi-box-arrow-right me-1"></i>Déconnexion
                        </a>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <div class="card bg-primary text-white">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <div class="small opacity-75">Votes enregistrés</div>
                                            <div class="h2 mb-0" id="stat-total-votes">—</div>
                                        </div>
                                        <div class="display-6"><i class="bi bi-check2-circle"></i></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card bg-success text-white">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <div class="small opacity-75">Participation</div>
                                            <div class="h2 mb-0" id="stat-participation">—</div>
                                        </div>
                                        <div class="display-6"><i class="bi bi-people-fill"></i></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card bg-info text-white">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <div class="small opacity-75">Candidats</div>
                                            <div class="h2 mb-0" id="stat-candidates">—</div>
                                        </div>
                                        <div class="display-6"><i class="bi bi-person-badge"></i></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-lg-7">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="card-title mb-0">Résultats</h5>
                                </div>
                                <div class="card-body">
                                    <canvas id="chart-results" height="120"></canvas>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-5">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="card-title mb-0">Derniers votes</h5>
                                </div>
                                <div class="card-body p-0">
                                    <div class="table-responsive">
                                        <table class="table mb-0">
                                            <thead>
                                                <tr><th>Date</th><th>Électeur</th><th>Candidat</th></tr>
                                            </thead>
                                            <tbody id="table-recent-votes"></tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            </main>

            <?php include __DIR__ . '/../partial/footer.php'; ?>
        </div>
    </div>

    <?php include __DIR__ . '/../partial/toasts.php'; ?>
    <script>
    window.CSRF_TOKEN = <?=json_encode(csrf_token(), JSON_UNESCAPED_SLASHES)?>;
    </script>
    <?php include __DIR__ . '/../partial/scripts-assets.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script src="<?=htmlspecialchars(app_url('/assets/js/admin.js'))?>"></script>
</body>
</html>



