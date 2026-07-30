<?php
include 'includes/config.php';
include 'includes/header.php';

// Vérifier si un établissement est sélectionné
$etablissement_id = $_GET['etablissement'] ?? null;

if (!$etablissement_id) {
    header('Location: index.php');
    exit;
}

// Récupérer les infos de l'établissement
$stmt = $pdo->prepare("SELECT * FROM etablissements WHERE id = ?");
$stmt->execute([$etablissement_id]);
$etablissement = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$etablissement) {
    header('Location: index.php');
    exit;
}

// Récupérer les classes avec statistiques
$stmt = $pdo->prepare("
    SELECT 
        c.*,
        COUNT(DISTINCT e.id) as nb_eleves,
        COALESCE(SUM(p.montant_paye), 0) as total_paiements
    FROM classes c
    LEFT JOIN eleves e ON c.id = e.classe_id
    LEFT JOIN paiements p ON e.id = p.eleve_id
    WHERE c.etablissement_id = ?
    GROUP BY c.id
    ORDER BY 
        CASE 
            WHEN c.nom LIKE '%PS%' OR c.nom LIKE '%Petite%' THEN 1
            WHEN c.nom LIKE '%MS%' OR c.nom LIKE '%Moyenne%' THEN 2
            WHEN c.nom LIKE '%GS%' OR c.nom LIKE '%Grande%' THEN 3
            WHEN c.nom LIKE '%CI%' THEN 4
            WHEN c.nom LIKE '%CP1%' THEN 5
            WHEN c.nom LIKE '%CP2%' THEN 6
            WHEN c.nom LIKE '%CP%' THEN 7
            WHEN c.nom LIKE '%CE1%' THEN 8
            WHEN c.nom LIKE '%CE2%' THEN 9
            WHEN c.nom LIKE '%CM1%' THEN 10
            WHEN c.nom LIKE '%CM2%' THEN 11
            WHEN c.nom LIKE '%6%' THEN 12
            WHEN c.nom LIKE '%5%' THEN 13
            WHEN c.nom LIKE '%4%' THEN 14
            WHEN c.nom LIKE '%3%' THEN 15
            WHEN c.nom LIKE '%2%' THEN 16
            WHEN c.nom LIKE '%1%' THEN 17
            WHEN c.nom LIKE '%Tle%' OR c.nom LIKE '%Terminale%' THEN 18
            ELSE 99 
        END,
        c.nom ASC
");
$stmt->execute([$etablissement_id]);
$classes = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalEleves = array_sum(array_column($classes, 'nb_eleves'));
$totalFraisRecouvrer = array_sum(array_map(fn($c) => $c['frais_scolaires'] * $c['nb_eleves'], $classes));
$totalPerçu = array_sum(array_column($classes, 'total_paiements'));
$totalReste = max(0, $totalFraisRecouvrer - $totalPerçu);
?>

<?php include 'includes/sidebar.php'; ?>

<div class="page-wrapper">
    
    <!-- En-tête de page -->
    <div class="page-header-banner">
        <div class="header-main-info">
            <div class="breadcrumb-trail">
                <a href="dashboard.php?etablissement=<?= $etablissement_id ?>">
                    <i class="fas fa-arrow-left me-1"></i> Tableau de bord
                </a>
            </div>
            <h1 class="page-title"><i class="fas fa-chalkboard text-primary me-2"></i>Gestion des Classes</h1>
            <p class="page-desc">Visualisez les effectifs, frais scolaires et taux de recouvrement par classe.</p>
        </div>
        <div class="header-side-badge">
            <span class="badge-tag">
                <?= $etablissement['type'] == 'complexe' ? '🏫 Complexe Scolaire' : '🎓 Collège Privé' ?>
            </span>
        </div>
    </div>

    <!-- Synthèse financière globale des classes -->
    <div class="summary-stats-bar">
        <div class="summary-item">
            <span class="lbl"><i class="fas fa-door-open me-1"></i> Total Classes</span>
            <span class="val text-primary"><?= count($classes) ?></span>
        </div>
        <div class="summary-item">
            <span class="lbl"><i class="fas fa-users me-1"></i> Total Élèves</span>
            <span class="val text-indigo"><?= number_format($totalEleves) ?></span>
        </div>
        <div class="summary-item">
            <span class="lbl"><i class="fas fa-coins me-1"></i> Total Perçu</span>
            <span class="val text-emerald"><?= number_format($totalPerçu, 0, ',', ' ') ?> <small>FCFA</small></span>
        </div>
        <div class="summary-item">
            <span class="lbl"><i class="fas fa-hourglass-half me-1"></i> Reste à Recouvrer</span>
            <span class="val text-amber"><?= number_format($totalReste, 0, ',', ' ') ?> <small>FCFA</small></span>
        </div>
    </div>

    <!-- Grille Responsive des Classes -->
    <div class="classes-responsive-grid">
        <?php foreach($classes as $classe): 
            $fraisClasseAttendu = $classe['frais_scolaires'] * $classe['nb_eleves'];
            $resteClasse = max(0, $fraisClasseAttendu - $classe['total_paiements']);
            $tauxRecouvrement = $fraisClasseAttendu > 0 ? round(($classe['total_paiements'] / $fraisClasseAttendu) * 100) : 0;
        ?>
        <div class="class-executive-card" 
             onclick="window.location.href='classe_detail.php?classe_id=<?= $classe['id'] ?>&etablissement=<?= $etablissement_id ?>'" 
             style="cursor: pointer;">
            
            <div class="card-head">
                <div class="class-title-group">
                    <h3><?= htmlspecialchars($classe['nom']) ?></h3>
                    <span class="level-pill">
                        <?= $classe['niveau'] == 'primaire' ? 'Primaire' : 'Collège' ?>
                    </span>
                </div>
                <div class="class-pupils-badge">
                    <i class="fas fa-user-graduate me-1"></i>
                    <strong><?= $classe['nb_eleves'] ?></strong> élèves
                </div>
            </div>

            <!-- Jauge de recouvrement -->
            <div class="progress-container">
                <div class="progress-info">
                    <span>Recouvrement</span>
                    <strong><?= $tauxRecouvrement ?>%</strong>
                </div>
                <div class="progress-bar-bg">
                    <div class="progress-bar-fill" style="width: <?= min(100, $tauxRecouvrement) ?>%;"></div>
                </div>
            </div>

            <!-- Métriques de la classe -->
            <div class="class-metrics-grid">
                <div class="metric-box">
                    <span class="m-lbl">Tarif / Élève</span>
                    <span class="m-val"><?= number_format($classe['frais_scolaires'], 0, ',', ' ') ?> <small>FCFA</small></span>
                </div>
                <div class="metric-box">
                    <span class="m-lbl">Perçu</span>
                    <span class="m-val text-emerald"><?= number_format($classe['total_paiements'], 0, ',', ' ') ?> <small>FCFA</small></span>
                </div>
                <div class="metric-box full-width">
                    <span class="m-lbl">Reste à payer</span>
                    <span class="m-val text-amber"><?= number_format($resteClasse, 0, ',', ' ') ?> <small>FCFA</small></span>
                </div>
            </div>

            <div class="card-action">
                <a href="classe_detail.php?classe_id=<?= $classe['id'] ?>&etablissement=<?= $etablissement_id ?>" class="btn-class-detail">
                    <span>Consulter la Liste des Élèves</span>
                    <i class="fas fa-arrow-right icon-slide"></i>
                </a>
            </div>

        </div>
        <?php endforeach; ?>
    </div>

</div>

<?php include 'includes/footer.php'; ?>