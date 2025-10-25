<?php
include 'includes/config.php';
include 'includes/header.php';

// Vérifier les paramètres
$classe_id = $_GET['classe_id'] ?? null;
$etablissement_id = $_GET['etablissement'] ?? null;

if (!$classe_id || !$etablissement_id) {
    header('Location: index.php');
    exit;
}

// Récupérer les infos de la classe et établissement
$stmt = $pdo->prepare("
    SELECT c.*, e.nom as etablissement_nom, e.type as etablissement_type, e.couleur 
    FROM classes c 
    JOIN etablissements e ON c.etablissement_id = e.id 
    WHERE c.id = ? AND e.id = ?
");
$stmt->execute([$classe_id, $etablissement_id]);
$classe = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$classe) {
    header('Location: index.php');
    exit;
}

// Récupérer les élèves de cette classe avec leurs paiements
$stmt = $pdo->prepare("
    SELECT 
        el.*,
        COALESCE(SUM(p.montant_paye), 0) as total_paye,
        c.frais_scolaires,
        (c.frais_scolaires - COALESCE(SUM(p.montant_paye), 0)) as reste_a_payer
    FROM eleves el
    JOIN classes c ON el.classe_id = c.id
    LEFT JOIN paiements p ON el.id = p.eleve_id
    WHERE el.classe_id = ?
    GROUP BY el.id
    ORDER BY el.nom, el.prenom
");
$stmt->execute([$classe_id]);
$eleves = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculs des statistiques
$total_eleves = count($eleves);
$total_paye = array_sum(array_column($eleves, 'total_paye'));
$total_reste = array_sum(array_column($eleves, 'reste_a_payer'));
$taux_paiement = $total_eleves > 0 ? ($total_paye / ($total_eleves * $classe['frais_scolaires'])) * 100 : 0;
?>

<style>
.main-content {
    background: #f8fafc;
    min-height: 100vh;
    padding: 1.5rem 0;
}
.page-header {
    background: white;
    border-radius: 12px;
    padding: 1.5rem;
    margin-bottom: 1.5rem;
    box-shadow: 0 2px 12px rgba(0,0,0,0.08);
    border: 1px solid #e2e8f0;
}
.stats-container {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 1rem;
    margin-bottom: 1.5rem;
}
.stat-item {
    background: white;
    border-radius: 10px;
    padding: 1.25rem;
    text-align: center;
    box-shadow: 0 2px 8px rgba(0,0,0,0.06);
    border: 1px solid #e2e8f0;
    transition: transform 0.2s ease;
}
.stat-item:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}
.stat-number {
    font-size: 1.6rem;
    font-weight: 700;
    margin-bottom: 0.4rem;
    letter-spacing: -0.5px;
}
.stat-label {
    color: #64748b;
    font-size: 0.85rem;
    font-weight: 500;
    letter-spacing: 0.3px;
}
.students-table {
    background: white;
    border-radius: 12px;
    box-shadow: 0 2px 12px rgba(0,0,0,0.08);
    border: 1px solid #e2e8f0;
    overflow: hidden;
}
.table-header {
    background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
    padding: 1.5rem;
    border-bottom: 1px solid #e2e8f0;
}
.table th {
    font-weight: 600;
    color: #374151;
    font-size: 0.88rem;
    padding: 1rem 0.75rem;
    background: #f8fafc;
    border-bottom: 2px solid #e2e8f0;
    letter-spacing: 0.3px;
}
.table td {
    padding: 1rem 0.75rem;
    font-size: 0.9rem;
    vertical-align: middle;
    border-bottom: 1px solid #f1f5f9;
}
.status-badge {
    font-size: 0.75rem;
    padding: 0.35rem 0.7rem;
    border-radius: 8px;
    font-weight: 500;
    letter-spacing: 0.3px;
}
.btn-icon {
    padding: 0.5rem 0.7rem;
    border-radius: 8px;
    text-decoration: none;
    transition: all 0.3s ease;
    font-size: 0.85rem;
    font-weight: 500;
    border: none;
    box-shadow: 0 1px 3px rgba(0,0,0,0.1);
}
.btn-icon:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0,0,0,0.15);
}
.btn-primary {
    background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
    color: white;
}
.btn-success {
    background: linear-gradient(135deg, #10b981 0%, #047857 100%);
    color: white;
}
.btn-outline-primary {
    border: 1.5px solid #3b82f6;
    color: #3b82f6;
    background: transparent;
    font-weight: 500;
}
.btn-outline-primary:hover {
    background: #3b82f6;
    color: white;
}
.actions-container {
    display: flex;
    gap: 0.6rem;
    justify-content: center;
}
.text-primary { color: #2563eb; }
.text-success { color: #10b981; }
.text-warning { color: #f59e0b; }
.text-info { color: #06b6d4; }
.student-name {
    font-weight: 600;
    color: #1f2937;
    font-size: 0.95rem;
}
.student-detail {
    color: #6b7280;
    font-size: 0.85rem;
}
.amount {
    font-weight: 600;
    font-size: 0.9rem;
}
.percentage {
    font-size: 0.75rem;
    font-weight: 500;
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
                    <a href="classes.php?etablissement=<?= $etablissement_id ?>" class="btn btn-outline-primary btn-sm mb-3">
                        ← Retour aux classes
                    </a>
                    <h1 class="h4 mb-2 text-dark fw-bold"><?= htmlspecialchars($classe['nom']) ?></h1>
                    <p class="text-muted mb-0 small"><?= htmlspecialchars($classe['etablissement_nom']) ?></p>
                </div>
                <div class="text-end">
                    <div class="badge bg-<?= $classe['couleur'] ?> text-white px-3 py-2 fw-medium" 
                         style="font-size: 0.85rem; border-radius: 8px;">
                        Frais : <?= number_format($classe['frais_scolaires'], 0, ',', ' ') ?> FCFA
                    </div>
                </div>
            </div>
        </div>

        <!-- Statistiques -->
        <div class="stats-container">
            <div class="stat-item">
                <div class="stat-number text-primary"><?= $total_eleves ?></div>
                <div class="stat-label">ÉLÈVES</div>
            </div>
            <div class="stat-item">
                <div class="stat-number text-success"><?= number_format($total_paye, 0, ',', ' ') ?></div>
                <div class="stat-label">TOTAL PAYÉ</div>
            </div>
            <div class="stat-item">
                <div class="stat-number text-warning"><?= number_format($total_reste, 0, ',', ' ') ?></div>
                <div class="stat-label">RESTE À PAYER</div>
            </div>
            <div class="stat-item">
                <div class="stat-number text-info"><?= number_format($taux_paiement, 1) ?>%</div>
                <div class="stat-label">TAUX DE PAIEMENT</div>
            </div>
        </div>

        <!-- Liste des élèves -->
        <div class="students-table">
            <div class="table-header d-flex justify-content-between align-items-center">
                <h6 class="mb-0 text-dark fw-bold">LISTE DES ÉLÈVES</h6>
                <a href="ajouter_eleve.php?classe_id=<?= $classe_id ?>&etablissement=<?= $etablissement_id ?>" 
                   class="btn btn-success btn-sm fw-medium" 
                   style="background: linear-gradient(135deg, #10b981 0%, #047857 100%); border: none; padding: 0.6rem 1.2rem;">
                    ➕ Ajouter un élève
                </a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>ÉLÈVE</th>
                            <th>TÉLÉPHONE</th>
                            <th>FRAIS</th>
                            <th>PAYÉ</th>
                            <th>RESTE</th>
                            <th>STATUT</th>
                            <th>ACTIONS</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($eleves as $eleve): 
                            $pourcentage_paye = ($eleve['total_paye'] / $eleve['frais_scolaires']) * 100;
                            $statut = $pourcentage_paye >= 100 ? 'success' : ($pourcentage_paye > 0 ? 'warning' : 'danger');
                            $statut_text = $pourcentage_paye >= 100 ? 'Payé' : ($pourcentage_paye > 0 ? 'En cours' : 'Impayé');
                        ?>
                        <tr>
                            <td>
                                <div class="student-name"><?= htmlspecialchars($eleve['nom']) ?></div>
                                <div class="student-detail"><?= htmlspecialchars($eleve['prenom']) ?></div>
                            </td>
                            <td class="student-detail"><?= htmlspecialchars($eleve['tel_parent']) ?></td>
                            <td class="amount"><?= number_format($eleve['frais_scolaires'], 0, ',', ' ') ?></td>
                            <td class="text-success amount"><?= number_format($eleve['total_paye'], 0, ',', ' ') ?></td>
                            <td class="text-danger amount"><?= number_format($eleve['reste_a_payer'], 0, ',', ' ') ?></td>
                            <td>
                                <span class="badge status-badge bg-<?= $statut ?>"><?= $statut_text ?></span>
                                <div class="percentage text-muted mt-1"><?= number_format($pourcentage_paye, 1) ?>%</div>
                            </td>
                            <td>
                                <div class="actions-container">
                                    <a href="paiements_eleve.php?eleve_id=<?= $eleve['id'] ?>&etablissement=<?= $etablissement_id ?>" 
                                       class="btn btn-primary btn-icon" title="Historique des paiements">💳</a>
                                    <a href="ajouter_paiement.php?eleve_id=<?= $eleve['id'] ?>&etablissement=<?= $etablissement_id ?>" 
                                       class="btn btn-success btn-icon" title="Nouveau paiement">➕</a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>