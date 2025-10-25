<style>
    .sidebar-modern {
        background: linear-gradient(180deg, #667eea 0%, #764ba2 100%) !important;
        box-shadow: 2px 0 10px rgba(0,0,0,0.1);
    }
    .nav-link {
        border-radius: 8px;
        margin: 2px 8px;
        padding: 12px 16px;
        transition: all 0.3s ease;
    }
    .nav-link:hover {
        background: rgba(255,255,255,0.1);
        transform: translateX(5px);
    }
    .nav-link.active {
        background: rgba(255,255,255,0.2);
        font-weight: 600;
    }
    .sidebar-header {
        background: rgba(255,255,255,0.1);
        border-radius: 10px;
        padding: 20px;
        margin: 15px;
    }
</style>

<div class="col-md-3 col-lg-2 sidebar-modern text-white vh-100 position-fixed sidebar">
    <div class="sidebar-sticky pt-3">
        <div class="sidebar-header text-center">
            <?php if ($etablissement['type'] == 'complexe'): ?>
                <img src="assets/images/primaire.jpeg" alt="primaire" class="img-fluid rounded-circle mb-2" style="width: 80px; height: 80px; object-fit: cover;">
            <?php elseif ($etablissement['type'] == 'college'): ?>
                <img src="assets/images/college.jpeg" alt="collège" class="img-fluid rounded-circle mb-2" style="width: 80px; height: 80px; object-fit: cover;">
            <?php endif; ?>
            <h6 class="mb-1"><?= htmlspecialchars($etablissement['nom']) ?></h6> 
        </div>
        
        <ul class="nav flex-column mt-4">
            <li class="nav-item">
                <a class="nav-link text-white <?= basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : '' ?>" 
                   href="dashboard.php?etablissement=<?= $etablissement_id ?>">
                    <i class="fas fa-chart-pie me-2"></i>Tableau de bord
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link text-white <?= basename($_SERVER['PHP_SELF']) == 'classes.php' ? 'active' : '' ?>" 
                   href="classes.php?etablissement=<?= $etablissement_id ?>">
                    <i class="fas fa-chalkboard me-2"></i>Classes
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link text-white <?= basename($_SERVER['PHP_SELF']) == 'recherche_eleves.php' ? 'active' : '' ?>" 
                   href="recherche_eleves.php?etablissement=<?= $etablissement_id ?>">
                    <i class="fas fa-users me-2"></i>Élèves & Paiements
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link text-white <?= basename($_SERVER['PHP_SELF']) == 'statistiques.php' ? 'active' : '' ?>" 
                   href="statistiques.php?etablissement=<?= $etablissement_id ?>">
                    <i class="fas fa-chart-bar me-2"></i>Statistiques
                </a>
            </li>
        </ul>
        
        <li class="nav-item">
            <a class="nav-link text-white <?= basename($_SERVER['PHP_SELF']) == 'parametres.php' ? 'active' : '' ?>" 
               href="parametres.php?etablissement=<?= $etablissement_id ?>">
                <i class="fas fa-cog me-2"></i>Paramètres
            </a>
        </li>
        
        <div class="mt-auto p-3">
            <a class="nav-link text-white opacity-75" href="index.php">
                <i class="fas fa-arrow-left me-2"></i>Changer d'établissement
            </a>
        </div>
    </div>
</div>