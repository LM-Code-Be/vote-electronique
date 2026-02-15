<script>
window.APP_BASE_PATH = <?=json_encode(APP_BASE_PATH, JSON_UNESCAPED_SLASHES)?>;
window.CSRF_TOKEN = <?=json_encode(csrf_token(), JSON_UNESCAPED_SLASHES)?>;
</script>
<nav class="navbar navbar-expand navbar-light navbar-bg px-3">
    <a class="nav-link js-sidebar-toggle p-2 me-2" href="#" aria-label="Menu latéral">
        <i class="bi bi-list fs-4"></i>
    </a>
    <div class="navbar-collapse collapse">
        <ul class="navbar-nav ms-auto align-items-center gap-1">
            <li class="nav-item me-2 d-none d-md-inline text-muted small">
                <i class="bi bi-person-circle me-1"></i><?=htmlspecialchars(user_current_username() ?? 'Utilisateur')?>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="<?=htmlspecialchars(app_url('/enterprise/elections.php'))?>" title="Portail votant" aria-label="Portail votant">
                    <i class="bi bi-box-arrow-up-right"></i>
                </a>
            </li>
            <li class="nav-item">
                <button class="btn btn-sm btn-outline-secondary" id="btn-theme-toggle" type="button" aria-pressed="false" aria-label="Basculer thème clair/sombre">
                    <i class="bi bi-moon-stars"></i>
                </button>
            </li>
            <li class="nav-item">
                <button class="btn btn-sm btn-outline-secondary" id="btn-contrast-toggle" type="button" aria-pressed="false" aria-label="Basculer contraste élevé">
                    <i class="bi bi-circle-half"></i>
                </button>
            </li>
            <li class="nav-item">
                <a class="btn btn-sm btn-outline-danger" href="<?=htmlspecialchars(app_url('/enterprise/logout.php?csrf=' . urlencode(csrf_token())))?>" title="Déconnexion" aria-label="Déconnexion">
                    <i class="bi bi-box-arrow-right"></i>
                </a>
            </li>
        </ul>
    </div>
</nav>
