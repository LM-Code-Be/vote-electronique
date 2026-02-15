<?php
declare(strict_types=1);

require __DIR__ . '/_guard.php';
require_once __DIR__ . '/../app/csrf.php';

if (function_exists('admin_require_superadmin')) {
    admin_require_superadmin(false);
}
?>
<!DOCTYPE html>
<html lang="fr" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admins • Vote Électronique</title>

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
                        <h1 class="h3 mb-0">Gestion des admins</h1>
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modal-admin-user">
                            <i class="bi bi-plus-circle me-1"></i>Nouveau
                        </button>
                    </div>

                    <div class="alert alert-info">
                        <div class="d-flex">
                            <div class="me-2"><i class="bi bi-info-circle"></i></div>
                            <div>
                                <strong>Conseil sécurité :</strong> garde au moins 1 <code>superadmin</code>.
                                Le mot de passe est stocké hashé (bcrypt/argon selon PHP).
                            </div>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-body">
                            <div class="table-responsive">
                                <table id="dt-admin-users" class="table table-bordered w-100">
                                <thead>
                                    <tr>
                                        <th>Username</th>
                                        <th>Rôle</th>
                                        <th>Actif</th>
                                        <th>Créé</th>
                                        <th>Dernière connexion</th>
                                        <th style="width:110px">Actions</th>
                                    </tr>
                                </thead>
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

    <!-- Modal admin user -->
    <div class="modal fade" id="modal-admin-user" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <form class="modal-content" id="form-admin-user">
                <div class="modal-header">
                    <h5 class="modal-title">Admin</h5>
                    <button class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body row g-3">
                    <input type="hidden" id="admin-id">
                    <div class="col-md-6">
                        <label class="form-label">Username</label>
                        <input class="form-control" id="admin-username" placeholder="ex: admin" required>
                        <div class="form-text">3-50, caractères autorisés : a-z A-Z 0-9 . _ -</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Rôle</label>
                        <select class="form-select" id="admin-role" required>
                            <option value="admin">admin</option>
                            <option value="superadmin">superadmin</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Mot de passe</label>
                        <input type="password" class="form-control" id="admin-password" placeholder="(min 8)">
                        <div class="form-text">Laisse vide pour ne pas changer (en édition).</div>
                    </div>
                    <div class="col-md-6 d-flex align-items-end">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="admin-active" checked>
                            <label class="form-check-label" for="admin-active">Compte actif</label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-light" type="button" data-bs-dismiss="modal">Annuler</button>
                    <button class="btn btn-primary"><i class="bi bi-save me-1"></i>Enregistrer</button>
                </div>
            </form>
        </div>
    </div>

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






