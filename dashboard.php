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

// Récupérer les statistiques
$stmt = $pdo->prepare("
    SELECT 
        COUNT(DISTINCT c.id) as total_classes,
        COUNT(DISTINCT e.id) as total_eleves,
        COUNT(DISTINCT p.id) as total_paiements,
        COALESCE(SUM(p.montant_paye), 0) as total_montant
    FROM classes c
    LEFT JOIN eleves e ON c.id = e.classe_id
    LEFT JOIN paiements p ON e.id = p.eleve_id
    WHERE c.etablissement_id = ?
");
$stmt->execute([$etablissement_id]);
$stats = $stmt->fetch(PDO::FETCH_ASSOC);
?>

<style>
.main-content {
    background: #f8fafc;
    min-height: 100vh;
    padding: 2rem 0;
}
.dashboard-header {
    background: white;
    border-radius: 12px;
    padding: 2rem;
    margin-bottom: 2rem;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
    border: 1px solid #e2e8f0;
}
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
    gap: 1.5rem;
    margin-bottom: 2rem;
}
.stat-card {
    background: white;
    border-radius: 12px;
    padding: 1.5rem;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
    border: 1px solid #e2e8f0;
    text-align: center;
    transition: transform 0.2s ease;
}
.stat-card:hover {
    transform: translateY(-3px);
}
.stat-icon {
    font-size: 2.5rem;
    margin-bottom: 1rem;
}
.stat-number {
    font-size: 2.2rem;
    font-weight: 700;
    margin-bottom: 0.5rem;
}
.stat-label {
    color: #64748b;
    font-size: 0.9rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    font-weight: 500;
}
.actions-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1.5rem;
}
.action-card {
    background: white;
    border-radius: 12px;
    padding: 2rem 1rem;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
    border: 1px solid #e2e8f0;
    text-align: center;
    text-decoration: none;
    color: inherit;
    transition: all 0.3s ease;
}
.action-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 4px 15px rgba(0,0,0,0.12);
    color: inherit;
    text-decoration: none;
}
.action-icon {
    font-size: 3rem;
    margin-bottom: 1rem;
}
.action-label {
    font-weight: 600;
    color: #1e293b;
    margin: 0;
}
.breadcrumb {
    background: none;
    padding: 0;
    margin-bottom: 0.5rem;
}
.etablissement-badge {
    font-size: 1.1rem;
    padding: 0.8rem 1.5rem;
    border-radius: 25px;
}
</style>

<div class="row">
    <!-- Sidebar -->
    <?php include 'includes/sidebar.php'; ?>

    <!-- Contenu principal -->
    <div class="col-md-9 col-lg-10 ms-auto main-content">
        <div class="container-fluid">
            <!-- En-tête -->
            <!-- En-tête professionnelle -->
<div class="dashboard-header">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <a href="index.php" class="btn btn-outline-primary btn-sm mb-2">
                ← Retour à l'accueil
            </a>
            <h1 class="h2 mb-1 text-dark"><?= htmlspecialchars($etablissement['nom']) ?></h1>
        </div>
        <div class="text-end">
            <div class="badge etablissement-badge bg-<?= $etablissement['couleur'] ?> text-white fs-6 mb-2">
                <?= $etablissement['type'] == 'complexe' ? '🏫 Complexe Scolaire AKWAABA' : '🎓 Collège Privée AKWAABA' ?>
            </div>
        </div>
    </div>
</div>

            <!-- Statistiques -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">🏫</div>
                    <div class="stat-number text-primary"><?= $stats['total_classes'] ?></div>
                    <div class="stat-label">Classes</div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">👨‍🎓</div>
                    <div class="stat-number text-success"><?= $stats['total_eleves'] ?></div>
                    <div class="stat-label">Élèves</div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">💳</div>
                    <div class="stat-number text-info"><?= $stats['total_paiements'] ?></div>
                    <div class="stat-label">Paiements</div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">💰</div>
                    <div class="stat-number text-warning"><?= number_format($stats['total_montant'], 0, ',', ' ') ?> FCFA</div>
                    <div class="stat-label">Montant Total</div>
                </div>
            </div>

            <!-- Actions rapides -->
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white border-0 py-3">
                    <h5 class="mb-0 text-primary">🚀 Actions Rapides</h5>
                </div>
                <div class="card-body">
                    <div class="actions-grid">
                        <a href="classes.php?etablissement=<?= $etablissement_id ?>" class="action-card">
                            <div class="action-icon">🏫</div>
                            <p class="action-label">Voir les Classes</p>
                        </a>
                        
                        <a href="ajouter_eleve.php?etablissement=<?= $etablissement_id ?>" class="action-card">
                            <div class="action-icon">👨‍🎓</div>
                            <p class="action-label">Ajouter un Élève</p>
                        </a>
                        
                        <a href="recherche_eleves.php?etablissement=<?= $etablissement_id ?>" class="action-card">
                            <div class="action-icon">💰</div>
                            <p class="action-label">Gérer Paiements</p>
                        </a>
                        
                        <a href="statistiques.php?etablissement=<?= $etablissement_id ?>" class="action-card">
                            <div class="action-icon">📈</div>
                            <p class="action-label">Voir Statistiques</p>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>