<script>
window.APP_BASE_PATH = <?=json_encode(APP_BASE_PATH, JSON_UNESCAPED_SLASHES)?>;
</script>
<nav class="navbar navbar-expand navbar-light navbar-bg px-3">
    <a class="nav-link js-sidebar-toggle p-2 me-2" href="#" aria-label="Ouvrir/Fermer le menu">
        <i class="bi bi-list fs-4"></i>
    </a>
    <div class="navbar-collapse collapse">
        <ul class="navbar-nav ms-auto align-items-center">
            <li class="nav-item me-2">
                <a class="nav-link" href="<?=htmlspecialchars(app_url('/index.php'))?>" target="_blank" rel="noopener" title="Portail vote">
                    <i class="bi bi-box-arrow-up-right"></i>
                </a>
            </li>
            <li class="nav-item">
                <a class="btn btn-sm btn-outline-danger" href="<?=htmlspecialchars(app_url('/admin/logout.php'))?>">
                    <i class="bi bi-box-arrow-right me-1"></i>Déconnexion
                </a>
            </li>
        </ul>
    </div>
</nav>
