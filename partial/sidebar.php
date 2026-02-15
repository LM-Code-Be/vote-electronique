<nav id="sidebar" class="sidebar js-sidebar">
    <div class="sidebar-content">
        <a class="sidebar-brand" href="<?=htmlspecialchars(app_url('/admin/dashboard.php'))?>">
            <span class="align-middle"><i class="bi bi-shield-check me-2"></i>Admin Vote</span>
        </a>
        <ul class="sidebar-nav">
            <li class="sidebar-header">Pilotage</li>

            <li class="sidebar-item<?=basename($_SERVER['PHP_SELF'])==='dashboard.php'?' active':''?>">
                <a class="sidebar-link" href="<?=htmlspecialchars(app_url('/admin/dashboard.php'))?>"><i class="bi bi-speedometer2"></i><span class="align-middle">Dashboard</span></a>
            </li>
            <li class="sidebar-item<?=basename($_SERVER['PHP_SELF'])==='candidates.php'?' active':''?>">
                <a class="sidebar-link" href="<?=htmlspecialchars(app_url('/admin/candidates.php'))?>"><i class="bi bi-person-badge"></i><span class="align-middle">Candidats</span></a>
            </li>
            <li class="sidebar-item<?=basename($_SERVER['PHP_SELF'])==='voters.php'?' active':''?>">
                <a class="sidebar-link" href="<?=htmlspecialchars(app_url('/admin/voters.php'))?>"><i class="bi bi-people"></i><span class="align-middle">Électeurs</span></a>
            </li>
            <li class="sidebar-item<?=basename($_SERVER['PHP_SELF'])==='settings.php'?' active':''?>">
                <a class="sidebar-link" href="<?=htmlspecialchars(app_url('/admin/settings.php'))?>"><i class="bi bi-sliders"></i><span class="align-middle">Paramètres</span></a>
            </li>
            <li class="sidebar-item<?=basename($_SERVER['PHP_SELF'])==='logs.php'?' active':''?>">
                <a class="sidebar-link" href="<?=htmlspecialchars(app_url('/admin/logs.php'))?>"><i class="bi bi-journal-text"></i><span class="align-middle">Logs</span></a>
            </li>

            <?php if (($_SESSION['admin_role'] ?? '') === 'superadmin'): ?>
            <li class="sidebar-header">Sécurité</li>
            <li class="sidebar-item<?=basename($_SERVER['PHP_SELF'])==='admin-users.php'?' active':''?>">
                <a class="sidebar-link" href="<?=htmlspecialchars(app_url('/admin/admin-users.php'))?>"><i class="bi bi-person-lock"></i><span class="align-middle">Admins</span></a>
            </li>
            <?php endif; ?>
        </ul>
    </div>
</nav>
