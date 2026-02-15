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
    <title>Logs • Vote Électronique</title>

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

                    <h1 class="h3 mb-3">Journal des actions</h1>

                    <div class="card">
                        <div class="card-body">
                            <div class="table-responsive">
                                <table id="dt-logs" class="table table-bordered w-100">
                                <thead><tr><th>Date</th><th>Action</th><th>Email</th><th>Détails</th></tr></thead>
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




