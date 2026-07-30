<nav class="sidebar-modern" id="appSidebar">
    <div class="sidebar-sticky">
        <div class="sidebar-mobile-close" id="sidebarCloseBtn">
            <i class="fas fa-xmark"></i>
        </div>

        <div class="sidebar-header">
            <?php if (isset($etablissement) && $etablissement['type'] == 'complexe'): ?>
                <img src="assets/images/primaire.jpeg" alt="Complexe Scolaire">
            <?php else: ?>
                <img src="assets/images/college.jpeg" alt="Collège Privé">
            <?php endif; ?>
            <h6><?= htmlspecialchars($etablissement['nom'] ?? 'Établissement') ?></h6>
            <div style="display:flex; gap:6px; justify-content:center; align-items:center; flex-wrap:wrap; margin-top:4px;">
                <span class="sidebar-badge">
                    <?= isset($etablissement) && $etablissement['type'] == 'complexe' ? 'CI - CM2' : '6ème - 3ème' ?>
                </span>
                <span class="sidebar-badge" style="background:rgba(255,255,255,0.25); font-weight:800; border:1px solid rgba(255,255,255,0.4);">
                    <i class="fas fa-calendar-alt me-1"></i><?= htmlspecialchars($etablissement['annee_scolaire'] ?? '2025-2026') ?>
                </span>
            </div>
        </div>

        <ul class="sidebar-nav-list">
            <li>
                <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : '' ?>"
                   href="dashboard.php?etablissement=<?= $etablissement_id ?>">
                    <i class="fas fa-chart-pie"></i>
                    <span>Tableau de bord</span>
                </a>
            </li>
            <li>
                <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'classes.php' || basename($_SERVER['PHP_SELF']) == 'classe_detail.php' ? 'active' : '' ?>"
                   href="classes.php?etablissement=<?= $etablissement_id ?>">
                    <i class="fas fa-chalkboard"></i>
                    <span>Classes</span>
                </a>
            </li>
            <li>
                <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'recherche_eleves.php' || basename($_SERVER['PHP_SELF']) == 'paiements_eleve.php' || basename($_SERVER['PHP_SELF']) == 'ajouter_eleve.php' || basename($_SERVER['PHP_SELF']) == 'ajouter_paiement.php' ? 'active' : '' ?>"
                   href="recherche_eleves.php?etablissement=<?= $etablissement_id ?>">
                    <i class="fas fa-users"></i>
                    <span>Élèves &amp; Paiements</span>
                </a>
            </li>
            <li>
                <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'tous_eleves.php' ? 'active' : '' ?>"
                   href="tous_eleves.php?etablissement=<?= $etablissement_id ?>">
                    <i class="fas fa-address-book"></i>
                    <span>Tous les Élèves</span>
                </a>
            </li>
            <li>
                <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'statistiques.php' ? 'active' : '' ?>"
                   href="statistiques.php?etablissement=<?= $etablissement_id ?>">
                    <i class="fas fa-chart-bar"></i>
                    <span>Statistiques</span>
                </a>
            </li>
            <li>
                <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'parametres.php' ? 'active' : '' ?>"
                   href="parametres.php?etablissement=<?= $etablissement_id ?>">
                    <i class="fas fa-cog"></i>
                    <span>Paramètres</span>
                </a>
            </li>
        </ul>

        <div class="sidebar-footer">
            <a class="btn-change-etab" href="index.php">
                <i class="fas fa-arrow-left"></i>
                <span>Changer d'école</span>
            </a>
        </div>
    </div>
</nav>

<div class="main-content">