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

// Récupérer les statistiques globales
$stmt = $pdo->prepare("
    SELECT 
        COUNT(DISTINCT c.id) as total_classes,
        COUNT(DISTINCT el.id) as total_eleves,
        COUNT(DISTINCT p.id) as total_paiements,
        COALESCE(SUM(p.montant_paye), 0) as total_montant
    FROM classes c
    LEFT JOIN eleves el ON c.id = el.classe_id
    LEFT JOIN paiements p ON el.id = p.eleve_id
    WHERE c.etablissement_id = ?
");
$stmt->execute([$etablissement_id]);
$stats_globales = $stmt->fetch(PDO::FETCH_ASSOC);

// Statistiques par classe avec ordre pédagogique
$stmt = $pdo->prepare("
    SELECT 
        c.id as classe_id,
        c.nom as classe_nom,
        c.frais_scolaires,
        COUNT(DISTINCT el.id) as nb_eleves,
        COALESCE(SUM(p.montant_paye), 0) as total_paye
    FROM classes c
    LEFT JOIN eleves el ON c.id = el.classe_id
    LEFT JOIN paiements p ON el.id = p.eleve_id
    WHERE c.etablissement_id = ?
    GROUP BY c.id, c.nom, c.frais_scolaires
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
$stats_classes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculs financiers globaux
$total_frais_attendus = 0;
$total_recettes_perçues = $stats_globales['total_montant'];

foreach ($stats_classes as &$classe) {
    $frais_totaux = $classe['frais_scolaires'] * $classe['nb_eleves'];
    $classe['frais_totaux'] = $frais_totaux;
    $classe['reste_a_payer'] = max(0, $frais_totaux - $classe['total_paye']);
    $classe['taux_paiement'] = ($frais_totaux > 0) ? round(($classe['total_paye'] / $frais_totaux) * 100, 1) : 0;
    $total_frais_attendus += $frais_totaux;
}
unset($classe);

$total_reste_a_recouvrer = max(0, $total_frais_attendus - $total_recettes_perçues);
$taux_recouvrement_global = ($total_frais_attendus > 0) ? round(($total_recettes_perçues / $total_frais_attendus) * 100, 1) : 0;

// Statistiques répartition élèves par statut
$stmtStatus = $pdo->prepare("
    SELECT 
        COUNT(CASE WHEN percentage >= 100 THEN 1 END) as total_paye,
        COUNT(CASE WHEN percentage > 0 AND percentage < 100 THEN 1 END) as total_en_cours,
        COUNT(CASE WHEN percentage = 0 THEN 1 END) as total_impaye
    FROM (
        SELECT 
            el.id,
            CASE 
                WHEN c.frais_scolaires > 0 THEN (COALESCE(SUM(p.montant_paye), 0) / c.frais_scolaires) * 100 
                ELSE 0 
            END as percentage
        FROM eleves el
        JOIN classes c ON el.classe_id = c.id
        LEFT JOIN paiements p ON el.id = p.eleve_id
        WHERE c.etablissement_id = ?
        GROUP BY el.id
    ) as status_sub
");
$stmtStatus->execute([$etablissement_id]);
$status_counts = $stmtStatus->fetch(PDO::FETCH_ASSOC);

// Préparation des tableaux JS pour Chart.js
$chart_class_names = json_encode(array_column($stats_classes, 'classe_nom'));
$chart_class_percu = json_encode(array_column($stats_classes, 'total_paye'));
$chart_class_reste = json_encode(array_column($stats_classes, 'reste_a_payer'));
?>

<?php include 'includes/sidebar.php'; ?>

<!-- Chart.js CDN -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<style>
.analytics-tab-bar {
    display: flex;
    gap: 0.5rem;
    flex-wrap: wrap;
    background: #ffffff;
    padding: 6px;
    border-radius: 14px;
    border: 1px solid var(--border);
    box-shadow: 0 2px 10px rgba(0,0,0,0.03);
}

.analytics-tab-btn {
    padding: 0.65rem 1.25rem;
    border: none;
    background: transparent;
    border-radius: 10px;
    font-weight: 700;
    font-size: 0.88rem;
    color: #64748b;
    cursor: pointer;
    transition: all 0.2s ease;
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
}

.analytics-tab-btn:hover {
    color: #4f46e5;
    background: rgba(79, 70, 229, 0.06);
}

.analytics-tab-btn.active {
    background: #4f46e5;
    color: #ffffff;
    box-shadow: 0 4px 12px rgba(79, 70, 229, 0.25);
}

.chart-card-wrapper {
    transition: all 0.3s ease;
}
</style>

<div class="page-wrapper">
    
    <!-- En-tête -->
    <div class="page-header-banner">
        <div class="header-main-info">
            <div class="breadcrumb-trail">
                <a href="dashboard.php?etablissement=<?= $etablissement_id ?>">
                    <i class="fas fa-arrow-left me-1"></i> Tableau de bord
                </a>
            </div>
            <h1 class="page-title"><i class="fas fa-chart-pie text-primary me-2"></i>Analytics Financiers &amp; Graphiques</h1>
            <p class="page-desc">Visualisation interactive des performances financières pour <?= htmlspecialchars($etablissement['nom']) ?></p>
        </div>
        <div class="header-side-badge d-flex align-items-center gap-2">
            <a href="imprimer_statistiques.php?etablissement=<?= $etablissement_id ?>" target="_blank" class="btn btn-primary" style="border-radius: 12px; font-weight: 700; padding: 0.65rem 1.2rem;">
                <i class="fas fa-print me-1"></i> Imprimer / PDF Bilan
            </a>
        </div>
    </div>

    <!-- 4 Cartes Exécutives Haut de Page -->
    <div class="stats-overview-grid mb-4">
        <div class="stat-executive-card">
            <div class="stat-icon-glow icon-blue">
                <i class="fas fa-coins"></i>
            </div>
            <div class="stat-content">
                <span class="stat-number"><?= number_format($total_frais_attendus, 0, ',', ' ') ?> <small>FCFA</small></span>
                <span class="stat-title">Frais Attendu (Global)</span>
            </div>
        </div>

        <div class="stat-executive-card">
            <div class="stat-icon-glow icon-emerald">
                <i class="fas fa-check-circle"></i>
            </div>
            <div class="stat-content">
                <span class="stat-number text-emerald"><?= number_format($total_recettes_perçues, 0, ',', ' ') ?> <small>FCFA</small></span>
                <span class="stat-title">Recettes Perçues</span>
            </div>
        </div>

        <div class="stat-executive-card">
            <div class="stat-icon-glow icon-amber">
                <i class="fas fa-clock"></i>
            </div>
            <div class="stat-content">
                <span class="stat-number text-amber"><?= number_format($total_reste_a_recouvrer, 0, ',', ' ') ?> <small>FCFA</small></span>
                <span class="stat-title">Reste à Recouvrer</span>
            </div>
        </div>

        <div class="stat-executive-card highlight-card">
            <div class="stat-icon-glow icon-indigo">
                <i class="fas fa-chart-line"></i>
            </div>
            <div class="stat-content">
                <span class="stat-number text-primary"><?= $taux_recouvrement_global ?>%</span>
                <span class="stat-title">Taux de Recouvrement</span>
            </div>
        </div>
    </div>

    <!-- Barre d'Onglets des Graphiques & Tableau -->
    <div class="analytics-tab-bar mb-4">
        <button type="button" class="analytics-tab-btn active" onclick="switchAnalyticsTab('all', this)">
            <i class="fas fa-layer-group"></i> Vue d'Ensemble (Tous)
        </button>
        <button type="button" class="analytics-tab-btn" onclick="switchAnalyticsTab('donut', this)">
            <i class="fas fa-chart-pie"></i> Encaissements (Donut)
        </button>
        <button type="button" class="analytics-tab-btn" onclick="switchAnalyticsTab('bar', this)">
            <i class="fas fa-chart-column"></i> Recouvrement par Classe (Barres)
        </button>
        <button type="button" class="analytics-tab-btn" onclick="switchAnalyticsTab('pie', this)">
            <i class="fas fa-users"></i> Statut des Élèves (Camembert)
        </button>
        <button type="button" class="analytics-tab-btn" onclick="switchAnalyticsTab('table', this)">
            <i class="fas fa-table-list"></i> Tableau Détaillé des Performances par Classe
        </button>
    </div>

    <!-- Grille des Graphiques Interactifs Chart.js -->
    <div class="row g-4 mb-4" id="chartsContainer" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 1.5rem;">
        
        <!-- Graphique 1 : Donut Répartition Financière -->
        <div class="form-card chart-card-wrapper" id="cardDonut" style="display: flex; flex-direction: column; justify-content: space-between;">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div class="form-section-title m-0">
                    <div class="stat-icon-wrapper bg-gradient-emerald" style="width: 32px; height: 32px; font-size: 0.85rem;">
                        <i class="fas fa-chart-pie"></i>
                    </div>
                    <span>Répartition des Encaissements</span>
                </div>
                <span class="badge-subtle text-emerald" style="font-weight: 800; font-size: 0.88rem;">
                    <?= $taux_recouvrement_global ?>% Recouvré
                </span>
            </div>
            
            <div style="position: relative; height: 280px; width: 100%; display: flex; justify-content: center; align-items: center;">
                <canvas id="financialDonutChart"></canvas>
            </div>

            <div class="d-flex justify-content-around mt-3 pt-3" style="border-top: 1px solid var(--border); text-align: center;">
                <div>
                    <span style="display: inline-block; width: 10px; height: 10px; background: #059669; border-radius: 50%; margin-right: 4px;"></span>
                    <span style="font-size: 0.82rem; color: #64748b;">Perçu : <strong><?= number_format($total_recettes_perçues, 0, ',', ' ') ?> F</strong></span>
                </div>
                <div>
                    <span style="display: inline-block; width: 10px; height: 10px; background: #f59e0b; border-radius: 50%; margin-right: 4px;"></span>
                    <span style="font-size: 0.82rem; color: #64748b;">Reste : <strong><?= number_format($total_reste_a_recouvrer, 0, ',', ' ') ?> F</strong></span>
                </div>
            </div>
        </div>

        <!-- Graphique 2 : Histogramme par Classe (Perçu vs Reste) -->
        <div class="form-card chart-card-wrapper" id="cardBar" style="display: flex; flex-direction: column; justify-content: space-between;">
            <div class="form-section-title mb-3">
                <div class="stat-icon-wrapper bg-gradient-indigo" style="width: 32px; height: 32px; font-size: 0.85rem;">
                    <i class="fas fa-chart-column"></i>
                </div>
                <span>Recouvrement par Classe (FCFA)</span>
            </div>

            <div style="position: relative; height: 280px; width: 100%;">
                <canvas id="classesBarChart"></canvas>
            </div>

            <div class="d-flex justify-content-between align-items-center mt-3 pt-3" style="border-top: 1px solid var(--border); font-size: 0.82rem; color: #64748b;">
                <span><i class="fas fa-info-circle me-1 text-primary"></i> Encaissements et soldes par classe</span>
                <span class="badge-subtle"><?= count($stats_classes) ?> classes</span>
            </div>
        </div>

        <!-- Graphique 3 : Répartition des Élèves par Statut (Payé / En Cours / Impayé) -->
        <div class="form-card chart-card-wrapper" id="cardPie" style="display: flex; flex-direction: column; justify-content: space-between;">
            <div class="form-section-title mb-3">
                <div class="stat-icon-wrapper bg-gradient-amber" style="width: 32px; height: 32px; font-size: 0.85rem;">
                    <i class="fas fa-users-viewfinder"></i>
                </div>
                <span>Statut de Règlement des Élèves</span>
            </div>

            <div style="position: relative; height: 280px; width: 100%;">
                <canvas id="pupilsStatusPieChart"></canvas>
            </div>

            <div class="d-flex justify-content-around mt-3 pt-3" style="border-top: 1px solid var(--border); text-align: center; font-size: 0.8rem;">
                <div><strong class="text-emerald"><?= $status_counts['total_paye'] ?? 0 ?></strong> Soldés</div>
                <div><strong class="text-amber"><?= $status_counts['total_en_cours'] ?? 0 ?></strong> Acomptes</div>
                <div><strong class="text-danger"><?= $status_counts['total_impaye'] ?? 0 ?></strong> Non payés</div>
            </div>
        </div>

    </div>

    <!-- Tableau de Synthèse détaillé par classe -->
    <div class="section-block mt-4" id="detailedTableSection">
        <div class="block-title">
            <i class="fas fa-list-ol text-primary"></i>
            <h2>Tableau Détaillé des Performances par Classe</h2>
        </div>

        <div class="table-container">
            <?php if (count($stats_classes) > 0): ?>
            <table class="custom-table responsive-table">
                <thead>
                    <tr>
                        <th>Classe</th>
                        <th>Effectif</th>
                        <th>Tarif / Élève</th>
                        <th>Recettes Attendues</th>
                        <th>Perçu (Encaissements)</th>
                        <th>Reste à Payer</th>
                        <th>Taux de Recouvrement</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($stats_classes as $c): 
                        $taux = round($c['taux_paiement'], 1);
                        $barColor = $taux >= 80 ? 'bg-emerald' : ($taux >= 40 ? 'bg-amber' : 'bg-danger');
                    ?>
                    <tr>
                        <td data-label="Classe">
                            <strong><?= htmlspecialchars($c['classe_nom']) ?></strong>
                        </td>
                        <td data-label="Effectif">
                            <span class="badge-subtle"><?= $c['nb_eleves'] ?> élève(s)</span>
                        </td>
                        <td data-label="Tarif / Élève">
                            <?= number_format($c['frais_scolaires'], 0, ',', ' ') ?> FCFA
                        </td>
                        <td data-label="Recettes Attendues">
                            <strong><?= number_format($c['frais_totaux'], 0, ',', ' ') ?> FCFA</strong>
                        </td>
                        <td data-label="Perçu">
                            <strong class="text-emerald"><?= number_format($c['total_paye'], 0, ',', ' ') ?> FCFA</strong>
                        </td>
                        <td data-label="Reste à Payer">
                            <strong class="<?= $c['reste_a_payer'] > 0 ? 'text-amber' : 'text-muted' ?>">
                                <?= number_format($c['reste_a_payer'], 0, ',', ' ') ?> FCFA
                            </strong>
                        </td>
                        <td data-label="Taux de Recouvrement">
                            <div class="table-progress-box">
                                <div class="table-progress-bar">
                                    <div class="fill <?= $barColor ?>" style="width: <?= min(100, $taux) ?>%;"></div>
                                </div>
                                <span class="progress-val"><strong><?= $taux ?>%</strong></span>
                            </div>
                        </td>
                        <td data-label="Action" class="text-end">
                            <a href="classe_detail.php?classe_id=<?= $c['classe_id'] ?>&etablissement=<?= $etablissement_id ?>" 
                               class="btn-action-icon primary" title="Consulter la classe">
                                <i class="fas fa-arrow-right"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="empty-state-box">
                <div class="empty-icon"><i class="fas fa-chart-line"></i></div>
                <h3>Aucune donnée statistique</h3>
                <p>Aucune classe n'a encore été créée dans cet établissement.</p>
            </div>
            <?php endif; ?>
        </div>
    </div>

</div>

<!-- Script de filtrage des onglets & Chart.js -->
<script>
let chartDonutInstance, chartBarInstance, chartPieInstance;

document.addEventListener("DOMContentLoaded", function() {
    const colorEmerald = '#059669';
    const colorAmber = '#f59e0b';
    const colorDanger = '#ef4444';

    // 1. Graphique Donut (Net sans superposition)
    const ctxDonut = document.getElementById('financialDonutChart').getContext('2d');
    chartDonutInstance = new Chart(ctxDonut, {
        type: 'doughnut',
        data: {
            labels: ['Montant Perçu (FCFA)', 'Reste à Recouvrer (FCFA)'],
            datasets: [{
                data: [<?= $total_recettes_perçues ?>, <?= $total_reste_a_recouvrer ?>],
                backgroundColor: [colorEmerald, colorAmber],
                borderWidth: 3,
                borderColor: '#ffffff',
                hoverOffset: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '70%',
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            let label = context.label || '';
                            if (label) label += ': ';
                            label += new Intl.NumberFormat('fr-FR').format(context.raw) + ' FCFA';
                            return label;
                        }
                    }
                }
            }
        }
    });

    // 2. Graphique Barres
    const ctxBar = document.getElementById('classesBarChart').getContext('2d');
    chartBarInstance = new Chart(ctxBar, {
        type: 'bar',
        data: {
            labels: <?= $chart_class_names ?>,
            datasets: [
                {
                    label: 'Perçu (FCFA)',
                    data: <?= $chart_class_percu ?>,
                    backgroundColor: colorEmerald,
                    borderRadius: 6
                },
                {
                    label: 'Reste (FCFA)',
                    data: <?= $chart_class_reste ?>,
                    backgroundColor: colorAmber,
                    borderRadius: 6
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                x: { grid: { display: false } },
                y: { 
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return new Intl.NumberFormat('fr-FR').format(value) + ' F';
                        }
                    }
                }
            },
            plugins: {
                legend: { position: 'top', labels: { font: { family: 'Plus Jakarta Sans', weight: '600' } } }
            }
        }
    });

    // 3. Graphique Camembert
    const ctxPupils = document.getElementById('pupilsStatusPieChart').getContext('2d');
    chartPieInstance = new Chart(ctxPupils, {
        type: 'pie',
        data: {
            labels: ['Élèves Soldés (100%)', 'Acomptes en Cours', 'Aucun Versement'],
            datasets: [{
                data: [
                    <?= $status_counts['total_paye'] ?? 0 ?>, 
                    <?= $status_counts['total_en_cours'] ?? 0 ?>, 
                    <?= $status_counts['total_impaye'] ?? 0 ?>
                ],
                backgroundColor: [colorEmerald, colorAmber, colorDanger],
                borderWidth: 2,
                borderColor: '#ffffff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom', labels: { font: { family: 'Plus Jakarta Sans', size: 11 } } }
            }
        }
    });
});

function switchAnalyticsTab(type, btnElement) {
    // Boutons actifs
    document.querySelectorAll('.analytics-tab-btn').forEach(btn => btn.classList.remove('active'));
    if (btnElement) btnElement.classList.add('active');

    const cardDonut = document.getElementById('cardDonut');
    const cardBar = document.getElementById('cardBar');
    const cardPie = document.getElementById('cardPie');
    const container = document.getElementById('chartsContainer');
    const tableSection = document.getElementById('detailedTableSection');

    if (type === 'all') {
        container.style.display = 'grid';
        cardDonut.style.display = 'flex';
        cardBar.style.display = 'flex';
        cardPie.style.display = 'flex';
        tableSection.style.display = 'block';
        container.style.gridTemplateColumns = 'repeat(auto-fit, minmax(320px, 1fr))';
    } else if (type === 'table') {
        container.style.display = 'none';
        tableSection.style.display = 'block';
        tableSection.scrollIntoView({ behavior: 'smooth' });
    } else {
        container.style.display = 'grid';
        tableSection.style.display = 'block';
        cardDonut.style.display = (type === 'donut') ? 'flex' : 'none';
        cardBar.style.display = (type === 'bar') ? 'flex' : 'none';
        cardPie.style.display = (type === 'pie') ? 'flex' : 'none';
        container.style.gridTemplateColumns = '1fr';
    }

    // Resize Chart.js to fit new container dimensions smoothly
    setTimeout(() => {
        if (chartDonutInstance) chartDonutInstance.resize();
        if (chartBarInstance) chartBarInstance.resize();
        if (chartPieInstance) chartPieInstance.resize();
    }, 50);
}
</script>

<?php include 'includes/footer.php'; ?>