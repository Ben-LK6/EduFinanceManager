<?php
include 'includes/auth.php';
include 'includes/config.php';
include 'includes/header.php';

// Récupérer les statistiques globales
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

// Récupérer les établissements
$etablissements = $pdo->query("SELECT * FROM etablissements")->fetchAll(PDO::FETCH_ASSOC);
?>

<style>
    .main-container {
        background: #f8fafc;
        min-height: 100vh;
        padding: 2rem 0;
    }
    .content-wrapper {
        max-width: 1200px;
        margin: 0 auto;
        padding: 0 1rem;
    }
    .page-header {
        text-align: center;
        margin-bottom: 3rem;
    }
    .page-header h1 {
        font-size: 2.2rem;
        font-weight: 700;
        color: #1e293b;
        margin-bottom: 0.5rem;
    }
    .page-header p {
        color: #64748b;
        font-size: 1.1rem;
    }
    .etablissements-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 1.5rem;
        margin-bottom: 3rem;
    }
    .etablissement-card {
        background: white;
        border-radius: 12px;
        padding: 1.5rem;
        box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        border: 1px solid #e2e8f0;
        text-align: center;
        transition: all 0.3s ease;
        text-decoration: none;
        color: inherit;
        display: block;
        cursor: pointer;
    }
    .etablissement-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 4px 15px rgba(0,0,0,0.12);
        text-decoration: none;
        color: inherit;
    }
    .etablissement-icon {
        font-size: 2.5rem;
        margin-bottom: 1rem;
        opacity: 0.9;
    }
    .etablissement-card h3 {
        font-size: 1.3rem;
        font-weight: 600;
        color: #1e293b;
        margin-bottom: 0.5rem;
    }
    .etablissement-card p {
        color: #64748b;
        margin-bottom: 1.5rem;
    }
    .btn-access {
        background: #2563eb;
        color: white;
        border: none;
        padding: 0.7rem 1.5rem;
        border-radius: 8px;
        font-weight: 500;
        text-decoration: none;
        transition: all 0.3s ease;
        display: inline-block;
    }
    .btn-access:hover {
        background: #1d4ed8;
        color: white;
        transform: translateY(-1px);
    }
    .stats-rectangle {
        background: white;
        border-radius: 12px;
        padding: 2rem;
        box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        border: 1px solid #e2e8f0;
    }
    .stats-title {
        font-size: 1.3rem;
        font-weight: 600;
        color: #1e293b;
        margin-bottom: 2rem;
        text-align: center;
    }
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1.5rem;
        margin-bottom: 1.5rem;
    }
    .stat-item {
        text-align: center;
        padding: 1rem;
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
    .text-primary { color: #2563eb; }
    .text-success { color: #10b981; }
    .text-warning { color: #f59e0b; }
    .text-info { color: #06b6d4; }
    .total-amount {
        text-align: center;
        padding-top: 1.5rem;
        border-top: 1px solid #e2e8f0;
        margin-top: 1rem;
    }
    .total-amount h5 {
        color: #10b981;
        font-weight: 600;
        font-size: 1.2rem;
        margin: 0;
    }
</style>

<div class="main-container">
    <div class="content-wrapper">
        <!-- En-tête de page -->
        <div class="page-header">
            <h1>Choisir ton Ecole</h1>
            <p>Gestion scolaire simplifiée</p>
        </div>

        <!-- Grille des établissements -->
        <div class="etablissements-grid">
            <?php foreach($etablissements as $etab): ?>
            <a href="dashboard.php?etablissement=<?= $etab['id'] ?>" class="etablissement-card">
                <div class="etablissement-icon">
                    <?= $etab['type'] == 'complexe' ? '🏫' : '🎓' ?>
                </div>
                <h3><?= htmlspecialchars($etab['nom']) ?></h3>
                <p><?= $etab['type'] == 'complexe' ? 'Complexe Scolaire' : 'Collège' ?></p>
                <div class="btn-access">
                    Accéder
                </div>
            </a>
            <?php endforeach; ?>
        </div>

        <!-- Rectangle des statistiques -->
        <div class="stats-rectangle">
            <h5 class="stats-title">Statistiques Globales</h5>
            
            <div class="stats-grid">
                <div class="stat-item">
                    <div class="stat-number text-primary"><?= $stats['total_etablissements'] ?></div>
                    <div class="stat-label">Établissements</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number text-success"><?= $stats['total_classes'] ?></div>
                    <div class="stat-label">Classes</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number text-warning"><?= $stats['total_eleves'] ?></div>
                    <div class="stat-label">Élèves</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number text-info"><?= $stats['total_paiements'] ?></div>
                    <div class="stat-label">Paiements</div>
                </div>
            </div>

            <?php if ($stats['total_montant'] > 0): ?>
            <div class="total-amount">
                <h5>Total collecté : <?= number_format($stats['total_montant'], 0, ',', ' ') ?> FCFA</h5>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>