<?php
declare(strict_types=1);
require __DIR__ . '/_guard.php';
require_once __DIR__ . '/../app/csrf.php';
$pdo = require __DIR__ . '/../app/db.php';
$settings = $pdo->query("SELECT * FROM settings LIMIT 1")->fetch();
?>
<!DOCTYPE html>
<html lang="fr" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Paramètres • Vote Électronique</title>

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

                    <h1 class="h3 mb-3">Paramètres de l'élection</h1>

                    <form id="form-settings" class="row g-3 needs-validation" novalidate>
                        <div class="col-md-6">
                            <label class="form-label">Titre</label>
                            <input class="form-control" name="title" value="<?=htmlspecialchars($settings['title']??'')?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Date</label>
                            <input type="date" class="form-control" name="election_date" value="<?=htmlspecialchars($settings['election_date']??'')?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Ouverture</label>
                            <input type="datetime-local" class="form-control" name="vote_start" value="<?=str_replace(' ','T',$settings['vote_start']??'')?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Fermeture</label>
                            <input type="datetime-local" class="form-control" name="vote_end" value="<?=str_replace(' ','T',$settings['vote_end']??'')?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Max votes</label>
                            <input type="number" class="form-control" name="max_votes" value="<?=htmlspecialchars($settings['max_votes']??'')?>">
                        </div>
                        <div class="col-md-8 d-flex align-items-end">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="allow_vote_change" <?=!empty($settings['allow_vote_change'])?'checked':''?>>
                                <label class="form-check-label">Autoriser la modification du vote</label>
                            </div>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" rows="3" name="description"><?=htmlspecialchars($settings['description']??'')?></textarea>
                        </div>
                        <div class="col-12 text-end">
                            <button class="btn btn-primary"><i class="bi bi-save me-1"></i>Enregistrer</button>
                        </div>
                    </form>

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
    <script src="<?=htmlspecialchars(app_url('/assets/js/admin.js'))?>"></script>
</body>
</html>


