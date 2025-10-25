<?php
include 'includes/config.php';
include 'includes/header.php';

// Vérifier les paramètres
$eleve_id = $_GET['eleve_id'] ?? null;
$etablissement_id = $_GET['etablissement'] ?? null;

if (!$eleve_id || !$etablissement_id) {
    header('Location: index.php');
    exit;
}

// Récupérer les infos de l'élève
$stmt = $pdo->prepare("
    SELECT 
        el.*, 
        c.nom as classe_nom, 
        c.frais_scolaires,
        c.id as classe_id,
        e.nom as etablissement_nom, 
        e.couleur,
        COALESCE(SUM(p.montant_paye), 0) as total_deja_paye,
        (c.frais_scolaires - COALESCE(SUM(p.montant_paye), 0)) as reste_a_payer
    FROM eleves el
    JOIN classes c ON el.classe_id = c.id
    JOIN etablissements e ON c.etablissement_id = e.id
    LEFT JOIN paiements p ON el.id = p.eleve_id
    WHERE el.id = ? AND e.id = ?
    GROUP BY el.id
");
$stmt->execute([$eleve_id, $etablissement_id]);
$eleve = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$eleve) {
    header('Location: index.php');
    exit;
}

// Récupérer l'historique des paiements
$stmt = $pdo->prepare("
    SELECT * FROM paiements 
    WHERE eleve_id = ? 
    ORDER BY date_paiement DESC, created_at DESC
");
$stmt->execute([$eleve_id]);
$paiements = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pourcentage = ($eleve['total_deja_paye'] / $eleve['frais_scolaires']) * 100;
$statut = $pourcentage >= 100 ? 'success' : ($pourcentage > 0 ? 'warning' : 'danger');
?>

<style>
.main-content {
    background: #f8fafc;
    min-height: 100vh;
    padding: 1.5rem 0;
}
.page-header {
    background: white;
    border-radius: 8px;
    padding: 1.25rem;
    margin-bottom: 1.5rem;
    box-shadow: 0 1px 3px rgba(0,0,0,0.08);
    border: 1px solid #e2e8f0;
}
.student-card {
    background: white;
    border-radius: 8px;
    padding: 1.5rem;
    margin-bottom: 1.5rem;
    box-shadow: 0 1px 3px rgba(0,0,0,0.08);
    border: 1px solid #e2e8f0;
}
.stats-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 1rem;
    margin-top: 1rem;
}
.stat-item {
    text-align: center;
    padding: 1rem;
    background: #f8fafc;
    border-radius: 6px;
    border: 1px solid #e2e8f0;
}
.stat-value {
    font-size: 1.1rem;
    font-weight: 600;
    margin-bottom: 0.25rem;
    color: #1f2937;
}
.stat-label {
    color: #6b7280;
    font-size: 0.75rem;
    font-weight: 500;
}
.progress-card {
    background: white;
    border-radius: 8px;
    padding: 1.25rem;
    margin-bottom: 1.5rem;
    box-shadow: 0 1px 3px rgba(0,0,0,0.08);
    border: 1px solid #e2e8f0;
}
.payments-card {
    background: white;
    border-radius: 8px;
    box-shadow: 0 1px 3px rgba(0,0,0,0.08);
    border: 1px solid #e2e8f0;
    overflow: hidden;
}
.table th {
    font-weight: 600;
    color: #374151;
    font-size: 0.8rem;
    padding: 0.75rem;
    background: #f8fafc;
    border-bottom: 1px solid #e2e8f0;
}
.table td {
    padding: 0.75rem;
    font-size: 0.85rem;
    vertical-align: middle;
    border-bottom: 1px solid #f1f5f9;
}
.btn-primary {
    background: #2563eb;
    border: none;
    border-radius: 6px;
    padding: 0.6rem 1.25rem;
    font-weight: 500;
    font-size: 0.85rem;
}
.btn-outline-secondary {
    border: 1px solid #6b7280;
    border-radius: 6px;
    padding: 0.6rem 1.25rem;
    font-size: 0.85rem;
}
.badge {
    font-size: 0.75rem;
    padding: 0.35rem 0.65rem;
    font-weight: 500;
}
.btn-sm {
    padding: 0.4rem 0.6rem;
    font-size: 0.8rem;
}
.progress {
    height: 8px;
    border-radius: 4px;
}
.progress-bar {
    border-radius: 4px;
}
</style>

<!-- Sidebar -->
<?php include 'includes/sidebar.php'; ?>

<!-- Contenu principal -->
<div class="col-md-9 col-lg-10 ms-auto main-content">
    <div class="container-fluid">
        <!-- En-tête -->
        <div class="page-header">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <a href="classe_detail.php?classe_id=<?= $eleve['classe_id'] ?>&etablissement=<?= $etablissement_id ?>" 
                       class="btn btn-outline-secondary btn-sm mb-2">
                        ← Retour
                    </a>
                    <h1 class="h5 mb-1 fw-semibold text-dark">Historique des paiements</h1>
                    <p class="text-muted mb-0 small"><?= htmlspecialchars($eleve['etablissement_nom']) ?></p>
                </div>
                <div class="text-end">
                    <div class="badge bg-<?= $eleve['couleur'] ?> text-white">
                        Paiements
                    </div>
                </div>
            </div>
        </div>

        <!-- Informations de l'élève -->
        <div class="student-card">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <div>
                    <h6 class="fw-semibold text-dark mb-2"><?= htmlspecialchars($eleve['nom']) ?> <?= htmlspecialchars($eleve['prenom']) ?></h6>
                    <div class="row">
                        <div class="col-4">
                            <div class="text-muted small">Classe</div>
                            <div class="fw-medium small"><?= htmlspecialchars($eleve['classe_nom']) ?></div>
                        </div>
                        <div class="col-4">
                            <div class="text-muted small">Contact</div>
                            <div class="fw-medium small"><?= htmlspecialchars($eleve['tel_parent']) ?></div>
                        </div>
                        <div class="col-4">
                            <div class="text-muted small">Statut</div>
                            <?php
                            $statut_text = $pourcentage >= 100 ? 'Payé' : ($pourcentage > 0 ? 'En cours' : 'Impayé');
                            ?>
                            <span class="badge bg-<?= $statut ?>"><?= $statut_text ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Statistiques financières -->
            <div class="stats-grid">
                <div class="stat-item">
                    <div class="stat-value text-primary"><?= number_format($eleve['frais_scolaires'], 0, ',', ' ') ?></div>
                    <div class="stat-label">Frais totaux</div>
                </div>
                <div class="stat-item">
                    <div class="stat-value text-success"><?= number_format($eleve['total_deja_paye'], 0, ',', ' ') ?></div>
                    <div class="stat-label">Déjà payé</div>
                </div>
                <div class="stat-item">
                    <div class="stat-value text-danger"><?= number_format($eleve['reste_a_payer'], 0, ',', ' ') ?></div>
                    <div class="stat-label">Reste à payer</div>
                </div>
                <div class="stat-item">
                    <div class="stat-value text-warning"><?= number_format($pourcentage, 1) ?>%</div>
                    <div class="stat-label">Progression</div>
                </div>
            </div>
        </div>

        <!-- Barre de progression -->
        <div class="progress-card">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="small fw-medium">Progression des paiements</span>
                <span class="small text-muted"><?= number_format($pourcentage, 1) ?>%</span>
            </div>
            <div class="progress">
                <div class="progress-bar bg-<?= $statut ?>" 
                     role="progressbar" 
                     style="width: <?= $pourcentage ?>%;" 
                     aria-valuenow="<?= $pourcentage ?>" 
                     aria-valuemin="0" 
                     aria-valuemax="100">
                </div>
            </div>
        </div>

        <!-- Historique des paiements -->
        <div class="payments-card">
            <div class="p-3 border-bottom bg-light d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-semibold text-dark">Historique des paiements</h6>
                <a href="ajouter_paiement.php?eleve_id=<?= $eleve_id ?>&etablissement=<?= $etablissement_id ?>" class="btn btn-primary btn-sm">
                    Nouveau paiement
                </a>
            </div>
            
            <div class="p-3">
                <?php if (count($paiements) > 0): ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th class="small">Date</th>
                                <th class="small">Quittance</th>
                                <th class="small">Montant</th>
                                <th class="small">Période</th>
                                <th class="small">Mode</th>
                                <th class="small">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($paiements as $paiement): ?>
                            <tr>
                                <td class="small"><?= date('d/m/Y', strtotime($paiement['date_paiement'])) ?></td>
                                <td class="small">
                                    <code class="text-primary"><?= htmlspecialchars($paiement['numero_quittance']) ?></code>
                                </td>
                                <td class="text-success fw-medium small">
                                    <?= number_format($paiement['montant_paye'], 0, ',', ' ') ?>
                                </td>
                                <td class="small"><?= htmlspecialchars($paiement['mois_couvert']) ?></td>
                                <td>
                                    <span class="badge bg-secondary"><?= htmlspecialchars($paiement['mode_paiement']) ?></span>
                                </td>
                                <td>
                                    <div class="d-flex gap-1">
                                        <a href="generer_quittance.php?paiement_id=<?= $paiement['id'] ?>&etablissement=<?= $etablissement_id ?>&action=print" 
                                           class="btn btn-warning btn-sm" title="Imprimer" target="_blank">
                                            🖨️
                                        </a>
                                        <a href="generer_quittance.php?paiement_id=<?= $paiement['id'] ?>&etablissement=<?= $etablissement_id ?>&action=pdf" 
                                           class="btn btn-info btn-sm" title="PDF" target="_blank">
                                            📄
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr class="bg-light">
                                <td colspan="2" class="text-end fw-medium small">Total :</td>
                                <td class="fw-bold text-success small"><?= number_format($eleve['total_deja_paye'], 0, ',', ' ') ?> FCFA</td>
                                <td colspan="3"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                <?php else: ?>
                <div class="text-center py-4">
                    <div class="text-muted mb-3">💸</div>
                    <h6 class="text-muted mb-2">Aucun paiement</h6>
                    <p class="text-muted small mb-3">Aucun paiement enregistré pour cet élève.</p>
                    <a href="ajouter_paiement.php?eleve_id=<?= $eleve_id ?>&etablissement=<?= $etablissement_id ?>" class="btn btn-primary btn-sm">
                        Premier paiement
                    </a>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Actions -->
        <div class="d-flex justify-content-center gap-2 mt-3">
            <a href="classe_detail.php?classe_id=<?= $eleve['classe_id'] ?>&etablissement=<?= $etablissement_id ?>" 
               class="btn btn-outline-secondary btn-sm">
                Retour classe
            </a>
            <a href="ajouter_paiement.php?eleve_id=<?= $eleve_id ?>&etablissement=<?= $etablissement_id ?>" 
               class="btn btn-primary btn-sm">
                Nouveau paiement
            </a>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>