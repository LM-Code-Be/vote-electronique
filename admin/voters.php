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
    <title>Électeurs • Vote Électronique</title>

    <link rel="icon" href="<?=htmlspecialchars(app_url('/assets/favicon.svg'))?>">
    <?php include __DIR__ . '/../partial/head-assets.php'; ?>
    <link href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css" rel="stylesheet">
</head>
<body class="layout-fixed">
    <div class="wrapper">
        <?php include __DIR__ . '/../partial/sidebar.php'; ?>
        <div class="main">
            <?php include __DIR__ . '/../partial/topbar.php'; ?>

            <main class="content">
                <div class="container-fluid p-0">
                    <div class="d-flex justify-content-between align-items-center mb-3 page-header">
                        <h1 class="h3">Électeurs</h1>
                        <div>
                            <input type="file" id="file-voters" accept=".csv" hidden>
                            <button class="btn btn-outline-primary" id="btn-import-voters">
                                <i class="bi bi-upload me-1"></i>Importer CSV
                            </button>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-body">
                            <div class="table-responsive">
                                <table id="dt-voters" class="table table-bordered w-100">
                                <thead><tr><th>Prénom</th><th>Nom</th><th>Email</th><th>Département</th><th>A voté</th></tr></thead>
                                <tbody></tbody>
                            </table>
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
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    <script src="<?=htmlspecialchars(app_url('/assets/js/admin.js'))?>"></script>
</body>
</html>





