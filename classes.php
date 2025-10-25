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
        CASE c.niveau 
            WHEN 'primaire' THEN 1 
            WHEN 'college' THEN 2 
            ELSE 3 
        END,
        c.nom
");
$stmt->execute([$etablissement_id]);
$classes = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<style>
.main-content {
    background: #f8fafc;
    min-height: 100vh;
    padding: 2rem 0;
}
.page-header {
    background: white;
    border-radius: 12px;
    padding: 2rem;
    margin-bottom: 2rem;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
    border: 1px solid #e2e8f0;
}
.classes-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 1.5rem;
    margin-bottom: 2rem;
}
.class-card {
    background: white;
    border-radius: 12px;
    padding: 1.5rem;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
    border: 1px solid #e2e8f0;
    transition: all 0.3s ease;
}
.class-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 4px 15px rgba(0,0,0,0.12);
}
.class-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1rem;
    padding-bottom: 1rem;
    border-bottom: 1px solid #e2e8f0;
}
.class-name {
    font-size: 1.3rem;
    font-weight: 600;
    color: #1e293b;
    margin: 0;
}
.class-level {
    background: #64748b;
    color: white;
    padding: 0.3rem 0.8rem;
    border-radius: 20px;
    font-size: 0.8rem;
    font-weight: 500;
}
.class-stats {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1rem;
    margin-bottom: 1.5rem;
}
.stat-item {
    text-align: center;
    padding: 0.8rem;
    background: #f8fafc;
    border-radius: 8px;
}
.stat-value {
    font-size: 1.5rem;
    font-weight: 700;
    margin-bottom: 0.3rem;
}
.stat-label {
    font-size: 0.8rem;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}
.btn-view {
    background: #2563eb;
    color: white;
    border: none;
    padding: 0.7rem 1.5rem;
    border-radius: 8px;
    font-weight: 500;
    text-decoration: none;
    transition: all 0.3s ease;
    display: block;
    text-align: center;
}
.btn-view:hover {
    background: #1d4ed8;
    color: white;
    transform: translateY(-1px);
}
.stats-rectangle {
    background: white;
    border-radius: 12px;
    padding: 2.5rem;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
    border: 1px solid #e2e8f0;
}
.stats-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 2rem;
    text-align: center;
}
.stat-large {
    padding: 1rem;
}
.stat-large-value {
    font-size: 2.5rem;
    font-weight: 700;
    margin-bottom: 0.5rem;
}
.stat-large-label {
    color: #64748b;
    font-size: 1rem;
    font-weight: 500;
}
.text-primary { color: #2563eb; }
.text-success { color: #10b981; }
.text-info { color: #06b6d4; }
.text-warning { color: #f59e0b; }

@media (max-width: 1200px) {
    .classes-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
        gap: 1.5rem;
    }
}

@media (max-width: 768px) {
    .classes-grid {
        grid-template-columns: 1fr;
    }
    .stats-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<!-- Sidebar -->
<?php include 'includes/sidebar.php'; ?>

<!-- Contenu principal -->
<div class="col-md-9 col-lg-10 ms-auto main-content">
    <div class="container-fluid">
        <!-- En-tête -->
        <div class="page-header">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <a href="dashboard.php?etablissement=<?= $etablissement_id ?>" class="btn btn-outline-primary btn-sm mb-3">
                        ← Retour au tableau de bord
                    </a>
                    <h1 class="h2 mb-1 text-dark">🏫 Gestion des Classes</h1>
            
                </div>
                <div class="text-end">
                    <div class="badge bg-<?= $etablissement['couleur'] ?> text-white fs-6 p-3 mb-2">
                        <?= $etablissement['type'] == 'complexe' ? '🏫 Complexe Scolaire' : '🎓 Collège' ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Grille des classes - 3 par ligne -->
        <div class="classes-grid">
            <?php foreach($classes as $classe): ?>
            <div class="class-card">
                <div class="class-header">
                    <h3 class="class-name"><?= htmlspecialchars($classe['nom']) ?></h3>
                    <span class="class-level">
                        <?= $classe['niveau'] == 'primaire' ? 'Primaire' : 'Collège' ?>
                    </span>
                </div>
                
                <div class="class-stats">
                    <div class="stat-item">
                        <div class="stat-value text-primary"><?= $classe['nb_eleves'] ?></div>
                        <div class="stat-label">Élèves</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-value text-success"><?= number_format($classe['frais_scolaires'], 0, ',', ' ') ?></div>
                        <div class="stat-label">Frais (FCFA)</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-value text-info"><?= number_format($classe['total_paiements'], 0, ',', ' ') ?></div>
                        <div class="stat-label">Perçus (FCFA)</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-value text-warning"><?= number_format($classe['frais_scolaires'] - $classe['total_paiements'], 0, ',', ' ') ?></div>
                        <div class="stat-label">Reste (FCFA)</div>
                    </div>
                </div>

                <a href="classe_detail.php?classe_id=<?= $classe['id'] ?>&etablissement=<?= $etablissement_id ?>" class="btn-view">
                    👀 Voir le détail
                </a>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Rectangle de statistiques couché -->
        <div class="stats-rectangle">
            <div class="stats-grid">
                <div class="stat-large">
                    <div class="stat-large-value text-primary"><?= count($classes) ?></div>
                    <div class="stat-large-label">Total Classes</div>
                </div>
                <div class="stat-large">
                    <div class="stat-large-value text-success"><?= array_sum(array_column($classes, 'nb_eleves')) ?></div>
                    <div class="stat-large-label">Total Élèves</div>
                </div>
                <div class="stat-large">
                    <div class="stat-large-value text-info"><?= number_format(array_sum(array_column($classes, 'frais_scolaires')), 0, ',', ' ') ?></div>
                    <div class="stat-large-label">Frais Totaux (FCFA)</div>
                </div>
                <div class="stat-large">
                    <div class="stat-large-value text-warning"><?= number_format(array_sum(array_column($classes, 'total_paiements')), 0, ',', ' ') ?></div>
                    <div class="stat-large-label">Paiements Perçus (FCFA)</div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>