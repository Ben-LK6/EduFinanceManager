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

$pourcentage = $eleve['frais_scolaires'] > 0 ? min(100, round(($eleve['total_deja_paye'] / $eleve['frais_scolaires']) * 100, 1)) : 0;

if ($pourcentage >= 100) {
    $statut_class = 'status-success';
    $statut_text = 'Soldé (100%)';
    $bar_color = 'bg-emerald';
} elseif ($pourcentage > 0) {
    $statut_class = 'status-warning';
    $statut_text = 'En cours (' . $pourcentage . '%)';
    $bar_color = 'bg-amber';
} else {
    $statut_class = 'status-danger';
    $statut_text = 'Impayé (0%)';
    $bar_color = 'bg-danger';
}

$initials = strtoupper(substr($eleve['nom'], 0, 1) . substr($eleve['prenom'], 0, 1));
?>

<?php include 'includes/sidebar.php'; ?>

<div class="page-wrapper">

    <!-- En-tête / Filament -->
    <div class="page-header-banner">
        <div class="header-main-info">
            <div class="breadcrumb-trail">
                <a href="dashboard.php?etablissement=<?= $etablissement_id ?>">
                    <i class="fas fa-home me-1"></i> Tableau de bord
                </a>
                <span class="separator"><i class="fas fa-chevron-right"></i></span>
                <a href="classes.php?etablissement=<?= $etablissement_id ?>">Classes</a>
                <span class="separator"><i class="fas fa-chevron-right"></i></span>
                <a href="classe_detail.php?classe_id=<?= $eleve['classe_id'] ?>&etablissement=<?= $etablissement_id ?>">
                    <?= htmlspecialchars($eleve['classe_nom']) ?>
                </a>
                <span class="separator"><i class="fas fa-chevron-right"></i></span>
                <span>Fiche Élève</span>
            </div>
            
            <div class="d-flex align-items-center gap-3 mt-2">
                <div class="avatar-sm" style="width: 46px; height: 46px; font-size: 1.1rem; flex-shrink:0;">
                    <?= $initials ?>
                </div>
                <div>
                    <h1 class="page-title" style="margin-bottom:2px;">
                        <?= htmlspecialchars($eleve['nom']) ?> <?= htmlspecialchars($eleve['prenom']) ?>
                    </h1>
                    <p class="page-desc" style="margin:0;">
                        <i class="fas fa-school me-1"></i> Classe : <strong><?= htmlspecialchars($eleve['classe_nom']) ?></strong> 
                        • Contact Parent : <strong><?= htmlspecialchars($eleve['tel_parent'] ?: 'Non renseigné') ?></strong>
                    </p>
                </div>
            </div>
        </div>

        <div class="header-actions-group d-flex align-items-center gap-2">
            <a href="ajouter_paiement.php?eleve_id=<?= $eleve_id ?>&etablissement=<?= $etablissement_id ?>" class="btn btn-success">
                <i class="fas fa-plus-circle me-1"></i> Nouveau Versement
            </a>
        </div>
    </div>

    <!-- Statistiques Financières de l'Élève -->
    <div class="stats-overview-grid">
        <div class="stat-executive-card">
            <div class="stat-icon-glow icon-blue">
                <i class="fas fa-file-invoice"></i>
            </div>
            <div class="stat-content">
                <span class="stat-number"><?= number_format($eleve['frais_scolaires'], 0, ',', ' ') ?> <small>FCFA</small></span>
                <span class="stat-title">Frais Scolaires Totaux</span>
            </div>
        </div>

        <div class="stat-executive-card">
            <div class="stat-icon-glow icon-emerald">
                <i class="fas fa-check-circle"></i>
            </div>
            <div class="stat-content">
                <span class="stat-number text-emerald"><?= number_format($eleve['total_deja_paye'], 0, ',', ' ') ?> <small>FCFA</small></span>
                <span class="stat-title">Montant Encaissement</span>
            </div>
        </div>

        <div class="stat-executive-card highlight-card">
            <div class="stat-icon-glow icon-amber">
                <i class="fas fa-exclamation-circle"></i>
            </div>
            <div class="stat-content">
                <span class="stat-number"><?= number_format(max(0, $eleve['reste_a_payer']), 0, ',', ' ') ?> <small>FCFA</small></span>
                <span class="stat-title">Solde Restant à Payer</span>
            </div>
        </div>

        <div class="stat-executive-card">
            <div class="stat-icon-glow icon-indigo">
                <i class="fas fa-percentage"></i>
            </div>
            <div class="stat-content">
                <span class="stat-number"><?= $pourcentage ?>%</span>
                <span class="stat-title">Taux de Règlement</span>
            </div>
        </div>
    </div>

    <!-- Barre de Progression Solde -->
    <div class="search-filter-card mb-4">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <span class="form-label mb-0"><i class="fas fa-wallet text-primary me-1"></i> Progression du paiement des frais</span>
            <span class="status-pill <?= $statut_class ?>">
                <span class="dot"></span> <?= $statut_text ?>
            </span>
        </div>
        <div class="progress-bar-bg" style="height: 10px;">
            <div class="progress-bar-fill <?= $bar_color ?>" style="width: <?= $pourcentage ?>%;"></div>
        </div>
    </div>

    <!-- Bloc Historique des Paiements -->
    <div class="section-block">
        <div class="block-title d-flex justify-content-between align-items-center">
            <h2><i class="fas fa-history text-primary me-2"></i>Historique des Quittances & Règlements</h2>
            <a href="ajouter_paiement.php?eleve_id=<?= $eleve_id ?>&etablissement=<?= $etablissement_id ?>" class="btn btn-sm btn-success">
                <i class="fas fa-plus me-1"></i> Encaisser un paiement
            </a>
        </div>

        <div class="table-container">
            <?php if (count($paiements) > 0): ?>
            <table class="custom-table responsive-table">
                <thead>
                    <tr>
                        <th>Date de paiement</th>
                        <th>N° Quittance</th>
                        <th>Montant Versé</th>
                        <th>Mois / Période</th>
                        <th>Mode de Paiement</th>
                        <th class="text-end">Impression / Reçu</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($paiements as $paiement): ?>
                    <tr>
                        <td data-label="Date">
                            <strong><i class="far fa-calendar-alt text-muted me-1"></i> <?= date('d/m/Y', strtotime($paiement['date_paiement'])) ?></strong>
                        </td>

                        <td data-label="N° Quittance">
                            <span class="badge-subtle text-primary fw-bold" style="font-family: monospace; font-size: 0.85rem;">
                                <?= htmlspecialchars($paiement['numero_quittance']) ?>
                            </span>
                        </td>

                        <td data-label="Montant Versé">
                            <span class="text-emerald fw-bold" style="font-size: 0.95rem;">
                                + <?= number_format($paiement['montant_paye'], 0, ',', ' ') ?>
                            </span> <small class="sub-text">FCFA</small>
                        </td>

                        <td data-label="Mois / Période">
                            <span><?= htmlspecialchars($paiement['mois_couvert']) ?></span>
                        </td>

                        <td data-label="Mode">
                            <span class="badge-subtle">
                                <i class="fas fa-credit-card me-1 text-muted"></i> <?= htmlspecialchars($paiement['mode_paiement']) ?>
                            </span>
                        </td>

                        <td data-label="Actions" class="text-end">
                            <div class="table-actions">
                                <a href="generer_quittance.php?paiement_id=<?= $paiement['id'] ?>&etablissement=<?= $etablissement_id ?>&action=print" 
                                   class="btn-action-icon primary" title="Imprimer la quittance" target="_blank">
                                    <i class="fas fa-print"></i>
                                </a>
                                <a href="generer_quittance.php?paiement_id=<?= $paiement['id'] ?>&etablissement=<?= $etablissement_id ?>&action=pdf" 
                                   class="btn-action-icon success" title="Télécharger PDF" target="_blank">
                                    <i class="fas fa-file-pdf"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr style="background: var(--surface-2);">
                        <td colspan="2" class="text-end font-weight-bold"><strong>Total encaissé pour cet élève :</strong></td>
                        <td><strong class="text-emerald font-size-1rem"><?= number_format($eleve['total_deja_paye'], 0, ',', ' ') ?> FCFA</strong></td>
                        <td colspan="3"></td>
                    </tr>
                </tfoot>
            </table>
            <?php else: ?>
            <div class="empty-state-box">
                <div class="empty-icon"><i class="fas fa-receipt"></i></div>
                <h3>Aucun paiement enregistré</h3>
                <p>Aucune quittance n'a encore été délivrée pour cet élève.</p>
                <a href="ajouter_paiement.php?eleve_id=<?= $eleve_id ?>&etablissement=<?= $etablissement_id ?>" class="btn btn-success">
                    <i class="fas fa-plus-circle me-1"></i> Enregistrer le Premier Paiement
                </a>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Navigation retour -->
    <div class="d-flex justify-content-start mt-4">
        <a href="classe_detail.php?classe_id=<?= $eleve['classe_id'] ?>&etablissement=<?= $etablissement_id ?>" class="btn btn-outline">
            <i class="fas fa-arrow-left me-1"></i> Retour à la classe (<?= htmlspecialchars($eleve['classe_nom']) ?>)
        </a>
    </div>

</div>

<?php include 'includes/footer.php'; ?>