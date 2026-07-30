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

// Derniers paiements enregistrés
$stmtPaiements = $pdo->prepare("
    SELECT p.*, el.nom, el.prenom, c.nom as classe_nom
    FROM paiements p
    JOIN eleves el ON p.eleve_id = el.id
    JOIN classes c ON el.classe_id = c.id
    WHERE c.etablissement_id = ?
    ORDER BY p.date_paiement DESC, p.id DESC
    LIMIT 5
");
$stmtPaiements->execute([$etablissement_id]);
$recentPaiements = $stmtPaiements->fetchAll(PDO::FETCH_ASSOC);
?>

<?php include 'includes/sidebar.php'; ?>

<div class="dashboard-wrapper">
    
    <!-- En-tête Tableau de bord -->
    <div class="dashboard-header-card">
        <div class="header-left">
            <div class="breadcrumb-trail">
                <a href="index.php"><i class="fas fa-home me-1"></i> Établissements</a>
                <i class="fas fa-chevron-right separator"></i>
                <span class="text-emerald font-weight-bold"><?= htmlspecialchars($etablissement['nom']) ?></span>
            </div>
            <h1 class="dashboard-title text-emerald" style="font-weight: 800; color: #059669;"><?= htmlspecialchars($etablissement['nom']) ?></h1>
            <p class="dashboard-subtitle">Tableau de bord financier et suivi des effectifs en temps réel.</p>
        </div>
    </div>

    <!-- Statistiques Clés -->
    <div class="stats-overview-grid">
        
        <div class="stat-executive-card">
            <div class="stat-icon-glow icon-blue">
                <i class="fas fa-chalkboard-user"></i>
            </div>
            <div class="stat-content">
                <span class="stat-number"><?= number_format($stats['total_classes']) ?></span>
                <span class="stat-title">Classes d'Enseignement</span>
            </div>
        </div>

        <a href="tous_eleves.php?etablissement=<?= $etablissement_id ?>" class="stat-executive-card" style="text-decoration: none; cursor: pointer;">
            <div class="stat-icon-glow icon-emerald">
                <i class="fas fa-user-graduate"></i>
            </div>
            <div class="stat-content">
                <span class="stat-number"><?= number_format($stats['total_eleves']) ?></span>
                <span class="stat-title">Élèves Inscrits (Annuaire)</span>
            </div>
        </a>

        <div class="stat-executive-card">
            <div class="stat-icon-glow icon-indigo">
                <i class="fas fa-receipt"></i>
            </div>
            <div class="stat-content">
                <span class="stat-number"><?= number_format($stats['total_paiements']) ?></span>
                <span class="stat-title">Quittances Enregistrées</span>
            </div>
        </div>

        <div class="stat-executive-card highlight-card">
            <div class="stat-icon-glow icon-amber">
                <i class="fas fa-vault"></i>
            </div>
            <div class="stat-content">
                <span class="stat-number"><?= number_format($stats['total_montant'], 0, ',', ' ') ?> <small>FCFA</small></span>
                <span class="stat-title">Total Perçu Établissement</span>
            </div>
        </div>

    </div>

    <!-- Actions Rapides & Accès Direct -->
    <div class="section-block">
        <div class="block-title">
            <i class="fas fa-bolt text-primary"></i>
            <h2>Actions &amp; Accès Rapides</h2>
        </div>

        <div class="actions-cards-grid">
            <a href="classes.php?etablissement=<?= $etablissement_id ?>" class="quick-action-card">
                <div class="action-card-icon icon-blue">
                    <i class="fas fa-door-open"></i>
                </div>
                <div class="action-card-text">
                    <h3>Consulter les Classes</h3>
                    <p>Liste des classes, effectifs et état des règlements</p>
                </div>
                <i class="fas fa-arrow-right action-arrow"></i>
            </a>

            <a href="ajouter_eleve.php?etablissement=<?= $etablissement_id ?>" class="quick-action-card">
                <div class="action-card-icon icon-emerald">
                    <i class="fas fa-user-plus"></i>
                </div>
                <div class="action-card-text">
                    <h3>Inscrire un Élève</h3>
                    <p>Enregistrer une nouvelle inscription d'élève</p>
                </div>
                <i class="fas fa-arrow-right action-arrow"></i>
            </a>

            <a href="recherche_eleves.php?etablissement=<?= $etablissement_id ?>" class="quick-action-card">
                <div class="action-card-icon icon-indigo">
                    <i class="fas fa-search-dollar"></i>
                </div>
                <div class="action-card-text">
                    <h3>Gérer les Paiements</h3>
                    <p>Rechercher un élève et enregistrer ses versments</p>
                </div>
                <i class="fas fa-arrow-right action-arrow"></i>
            </a>

            <a href="statistiques.php?etablissement=<?= $etablissement_id ?>" class="quick-action-card">
                <div class="action-card-icon icon-amber">
                    <i class="fas fa-chart-column"></i>
                </div>
                <div class="action-card-text">
                    <h3>Rapports &amp; Analytics</h3>
                    <p>Analyses financières et taux de recouvrement</p>
                </div>
                <i class="fas fa-arrow-right action-arrow"></i>
            </a>
        </div>
    </div>

    <!-- Dernières Transactions -->
    <?php if (count($recentPaiements) > 0): ?>
    <div class="section-block">
        <div class="block-title">
            <i class="fas fa-history text-primary"></i>
            <h2>Dernières Quittances Enregistrées</h2>
        </div>

        <div class="table-container">
            <table class="custom-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Élève</th>
                        <th>Classe</th>
                        <th>Montant</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentPaiements as $p): ?>
                    <tr>
                        <td>
                            <i class="far fa-calendar text-muted me-1"></i>
                            <?= date('d/m/Y', strtotime($p['date_paiement'])) ?>
                        </td>
                        <td>
                            <strong><?= htmlspecialchars($p['nom'] . ' ' . $p['prenom']) ?></strong>
                        </td>
                        <td>
                            <span class="badge-subtle"><?= htmlspecialchars($p['classe_nom']) ?></span>
                        </td>
                        <td>
                            <strong class="text-success"><?= number_format($p['montant_paye'], 0, ',', ' ') ?> FCFA</strong>
                        </td>
                        <td>
                            <a href="generer_quittance.php?paiement_id=<?= $p['id'] ?>&etablissement=<?= $etablissement_id ?>" target="_blank" class="btn-action-icon" title="Imprimer quittance">
                                <i class="fas fa-print"></i> Reçu
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>

</div>

<?php include 'includes/footer.php'; ?>