<?php
include 'includes/auth.php';
include 'includes/config.php';
include 'includes/header.php';

// Statistiques globales
$stats = $pdo->query("
    SELECT
        COUNT(DISTINCT e.id) as total_etablissements,
        COUNT(DISTINCT c.id) as total_classes,
        COUNT(DISTINCT el.id) as total_eleves,
        COUNT(DISTINCT p.id) as total_paiements,
        COALESCE(SUM(p.montant_paye), 0) as total_montant
    FROM etablissements e
    LEFT JOIN classes c ON e.id = c.etablissement_id
    LEFT JOIN eleves el ON c.id = el.classe_id
    LEFT JOIN paiements p ON el.id = p.eleve_id
")->fetch(PDO::FETCH_ASSOC);

// Récupération des 2 établissements avec détails des classes
$etablissements = $pdo->query("SELECT * FROM etablissements ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="hub-container">
    
    <!-- Hero Banner de Bienvenue -->
    <div class="hub-welcome-banner">
        <div class="welcome-bg-glow"></div>
        <div class="welcome-content">
            <div class="welcome-badge">
                <i class="fas fa-shield-halved"></i> Espace Administrateur · AKWAABA
            </div>
            <h1>Bonjour, <span class="admin-name"><?= htmlspecialchars($_SESSION['admin_username'] ?? 'Admin') ?></span> 👋</h1>
            <p>Bienvenue sur votre plateforme de gestion scolaire &amp; financière. Sélectionnez un établissement ci-dessous pour piloter son activité.</p>
        </div>
        <div class="welcome-date-chip">
            <div class="status-indicator">
                <span class="pulse-dot"></span>
                <span>Système en ligne</span>
            </div>
            <div class="date-text">
                <i class="far fa-calendar-alt"></i> <?= date('d/m/Y') ?>
            </div>
        </div>
    </div>

    <!-- Statistiques globales de synthèse -->
    <div class="hub-stats-grid">
        <div class="hub-stat-card">
            <div class="stat-icon-wrapper bg-gradient-blue">
                <i class="fas fa-building-columns"></i>
            </div>
            <div class="stat-details">
                <span class="stat-num"><?= number_format($stats['total_etablissements']) ?></span>
                <span class="stat-lbl">Établissements</span>
            </div>
        </div>

        <div class="hub-stat-card">
            <div class="stat-icon-wrapper bg-gradient-emerald">
                <i class="fas fa-chalkboard-user"></i>
            </div>
            <div class="stat-details">
                <span class="stat-num"><?= number_format($stats['total_classes']) ?></span>
                <span class="stat-lbl">Classes Actives</span>
            </div>
        </div>

        <div class="hub-stat-card">
            <div class="stat-icon-wrapper bg-gradient-amber">
                <i class="fas fa-user-graduate"></i>
            </div>
            <div class="stat-details">
                <span class="stat-num"><?= number_format($stats['total_eleves']) ?></span>
                <span class="stat-lbl">Élèves Inscrits</span>
            </div>
        </div>

        <div class="hub-stat-card">
            <div class="stat-icon-wrapper bg-gradient-indigo">
                <i class="fas fa-receipt"></i>
            </div>
            <div class="stat-details">
                <span class="stat-num"><?= number_format($stats['total_paiements']) ?></span>
                <span class="stat-lbl">Paiements Enregistrés</span>
            </div>
        </div>
    </div>

    <!-- Section Sélecteur d'Établissements -->
    <div class="hub-section-header">
        <h2><i class="fas fa-school me-2 text-primary"></i>Vos Établissements Scolaires</h2>
        <p>Cliquez sur l'un des établissements pour accéder à la gestion complète (classes, élèves, quittances &amp; statistiques).</p>
    </div>

    <div class="etab-cards-grid">
        <?php foreach($etablissements as $etab): 
            $isComplexe = ($etab['type'] == 'complexe');
            $imgSrc = $isComplexe ? 'assets/images/primaire.jpeg' : 'assets/images/college.jpeg';
            $badgeText = $isComplexe ? '🏫 Complexe Scolaire (Primaire)' : '🎓 Collège Privé (Secondaire)';
            $badgeColor = $isComplexe ? 'badge-primary' : 'badge-success';
            $levelDesc = $isComplexe ? 'Classes de CI, CP, CE1, CE2, CM1 et CM2' : 'Classes de 6ème, 5ème, 4ème et 3ème';
            
            // Compter les classes et élèves de cet établissement
            $stmtCount = $pdo->prepare("
                SELECT COUNT(DISTINCT c.id) as nb_classes, COUNT(DISTINCT el.id) as nb_eleves 
                FROM classes c 
                LEFT JOIN eleves el ON c.id = el.classe_id 
                WHERE c.etablissement_id = ?
            ");
            $stmtCount->execute([$etab['id']]);
            $counts = $stmtCount->fetch(PDO::FETCH_ASSOC);
        ?>
        <div class="etab-executive-card">
            <div class="etab-card-image-header">
                <img src="<?= $imgSrc ?>" alt="<?= htmlspecialchars($etab['nom']) ?>" class="etab-cover-img">
                <div class="etab-image-overlay"></div>
                <span class="etab-badge <?= $badgeColor ?>">
                    <?= $badgeText ?>
                </span>
            </div>

            <div class="etab-card-body">
                <h3 class="etab-title"><?= htmlspecialchars($etab['nom']) ?></h3>
                <p class="etab-desc"><?= $levelDesc ?></p>

                <div class="etab-metrics-chips">
                    <div class="chip">
                        <i class="fas fa-door-open"></i>
                        <span><strong><?= $counts['nb_classes'] ?></strong> classes</span>
                    </div>
                    <div class="chip">
                        <i class="fas fa-user-group"></i>
                        <span><strong><?= $counts['nb_eleves'] ?></strong> élèves</span>
                    </div>
                </div>
            </div>

            <div class="etab-card-footer">
                <a href="dashboard.php?etablissement=<?= $etab['id'] ?>" class="btn-enter-dashboard">
                    <span>Accéder au Tableau de Bord</span>
                    <i class="fas fa-arrow-right icon-slide"></i>
                </a>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Banner Financier Global -->
    <?php if ($stats['total_montant'] > 0): ?>
    <div class="hub-finance-banner">
        <div class="finance-banner-info">
            <span class="finance-lbl"><i class="fas fa-vault me-2"></i>Total Général Recouvré (Tous établissements)</span>
            <span class="finance-amount"><?= number_format($stats['total_montant'], 0, ',', ' ') ?> <small>FCFA</small></span>
        </div>
        <div class="finance-banner-icon">
            <i class="fas fa-coins"></i>
        </div>
    </div>
    <?php endif; ?>

</div>

<?php include 'includes/footer.php'; ?>

