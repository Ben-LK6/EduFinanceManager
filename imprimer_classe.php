<?php
include 'includes/config.php';

$classe_id       = $_GET['classe_id']     ?? null;
$etablissement_id = $_GET['etablissement'] ?? null;
$action          = $_GET['action']         ?? 'view'; // view | print | download

if (!$classe_id || !$etablissement_id) {
    die("Paramètres manquants.");
}

// Infos de la classe et de l'établissement
$stmt = $pdo->prepare("
    SELECT c.*, e.nom as etablissement_nom, e.type as etablissement_type
    FROM classes c
    JOIN etablissements e ON c.etablissement_id = e.id
    WHERE c.id = ? AND e.id = ?
");
$stmt->execute([$classe_id, $etablissement_id]);
$classe = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$classe) {
    die("Classe introuvable.");
}

// Élèves avec paiements
$stmt = $pdo->prepare("
    SELECT 
        el.*,
        COALESCE(SUM(p.montant_paye), 0) as total_paye,
        c.frais_scolaires,
        GREATEST(0, c.frais_scolaires - COALESCE(SUM(p.montant_paye), 0)) as reste_a_payer
    FROM eleves el
    JOIN classes c ON el.classe_id = c.id
    LEFT JOIN paiements p ON el.id = p.eleve_id
    WHERE el.classe_id = ?
    GROUP BY el.id
    ORDER BY el.nom, el.prenom
");
$stmt->execute([$classe_id]);
$eleves = $stmt->fetchAll(PDO::FETCH_ASSOC);

$total_eleves          = count($eleves);
$total_paye_global     = array_sum(array_column($eleves, 'total_paye'));
$frais_totaux_attendus = $total_eleves * $classe['frais_scolaires'];
$total_reste_global    = max(0, $frais_totaux_attendus - $total_paye_global);
$taux_paiement         = $frais_totaux_attendus > 0 ? round(($total_paye_global / $frais_totaux_attendus) * 100, 1) : 0;
$date_impression       = date('d/m/Y à H:i');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rapport Classe — <?= htmlspecialchars($classe['nom']) ?> — <?= htmlspecialchars($classe['etablissement_nom']) ?></title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Arial', 'Helvetica Neue', sans-serif;
            background: #f0f4f8;
            padding: 24px;
            color: #1e293b;
        }

        /* ==== CONTENEUR DOCUMENT ==== */
        .document {
            max-width: 860px;
            margin: 0 auto;
            background: #fff;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 8px 40px rgba(0,0,0,0.10);
        }

        /* ==== EN-TÊTE DU DOCUMENT ==== */
        .doc-header {
            background: linear-gradient(135deg, #1e293b 0%, #334155 100%);
            color: white;
            padding: 30px 36px;
            display: flex;
            align-items: center;
            gap: 22px;
        }
        .doc-header .logo-box {
            width: 72px;
            height: 72px;
            border-radius: 12px;
            overflow: hidden;
            border: 2px solid rgba(255,255,255,0.25);
            flex-shrink: 0;
            background: #fff;
        }
        .doc-header .logo-box img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .doc-header h1 {
            font-size: 1.5rem;
            font-weight: 800;
            letter-spacing: -0.3px;
            margin-bottom: 4px;
        }
        .doc-header .subtitle {
            font-size: 0.88rem;
            opacity: 0.75;
            line-height: 1.5;
        }
        .doc-header .classe-badge {
            margin-left: auto;
            background: rgba(255,255,255,0.15);
            border: 1px solid rgba(255,255,255,0.3);
            border-radius: 10px;
            padding: 10px 20px;
            text-align: center;
            flex-shrink: 0;
        }
        .doc-header .classe-badge .badge-nom {
            font-size: 2rem;
            font-weight: 900;
            line-height: 1;
        }
        .doc-header .classe-badge .badge-label {
            font-size: 0.72rem;
            opacity: 0.7;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-top: 4px;
        }

        /* ==== BARRE D'ACTIONS (cachée à l'impression) ==== */
        .actions-bar {
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            padding: 12px 36px;
            display: flex;
            gap: 10px;
            align-items: center;
            flex-wrap: wrap;
        }
        .actions-bar .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 9px 20px;
            border-radius: 8px;
            font-size: 0.88rem;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
            border: none;
            transition: all 0.2s;
        }
        .btn-print  { background: #059669; color: #fff; }
        .btn-print:hover  { background: #047857; }
        .btn-download { background: #4f46e5; color: #fff; }
        .btn-download:hover { background: #4338ca; }
        .btn-back   { background: #fff; color: #475569; border: 1px solid #cbd5e1; }
        .btn-back:hover   { background: #f1f5f9; }
        .actions-bar .info-date {
            margin-left: auto;
            font-size: 0.8rem;
            color: #94a3b8;
        }

        /* ==== CORPS DU DOCUMENT ==== */
        .doc-body { padding: 30px 36px; }

        /* Bande de résumé financier */
        .summary-band {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 12px;
            margin-bottom: 28px;
        }
        .summary-item {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 14px 16px;
            text-align: center;
        }
        .summary-item .s-val {
            font-size: 1.15rem;
            font-weight: 800;
            display: block;
            margin-bottom: 4px;
        }
        .summary-item .s-lbl {
            font-size: 0.74rem;
            color: #94a3b8;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 600;
        }
        .c-emerald { color: #059669; }
        .c-amber   { color: #f59e0b; }
        .c-indigo  { color: #4f46e5; }
        .c-dark    { color: #1e293b; }

        /* Barre de progression */
        .progress-section {
            margin-bottom: 28px;
        }
        .progress-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 8px;
            font-size: 0.85rem;
            font-weight: 600;
            color: #475569;
        }
        .progress-track {
            height: 10px;
            background: #e2e8f0;
            border-radius: 99px;
            overflow: hidden;
        }
        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, #059669, #10b981);
            border-radius: 99px;
            transition: width 0.4s;
        }

        /* Titre de section */
        .section-title {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 1rem;
            font-weight: 800;
            color: #1e293b;
            margin-bottom: 14px;
            padding-bottom: 10px;
            border-bottom: 2px solid #e2e8f0;
        }
        .section-title .icon {
            width: 28px;
            height: 28px;
            background: #eef2ff;
            border-radius: 7px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.9rem;
            color: #4f46e5;
        }

        /* Tableau des élèves */
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.84rem;
        }
        thead tr {
            background: #1e293b;
            color: #fff;
        }
        thead th {
            padding: 11px 13px;
            font-weight: 700;
            text-align: left;
            font-size: 0.78rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        tbody tr {
            border-bottom: 1px solid #f1f5f9;
        }
        tbody tr:nth-child(even) {
            background: #fafbfc;
        }
        tbody td {
            padding: 10px 13px;
            vertical-align: middle;
        }
        .num-col { color: #94a3b8; font-size: 0.75rem; font-weight: 700; width: 36px; text-align: center; }
        .eleve-name { font-weight: 700; color: #1e293b; display: block; }
        .eleve-prenom { font-size: 0.78rem; color: #64748b; }
        .tel { font-size: 0.8rem; color: #475569; }
        .montant-paye { color: #059669; font-weight: 700; }
        .montant-reste { color: #f59e0b; font-weight: 700; }
        .montant-reste.zero { color: #10b981; }

        /* Mini-barre de progression dans le tableau */
        .mini-bar-wrap { display: flex; align-items: center; gap: 7px; min-width: 90px; }
        .mini-bar {
            flex: 1;
            height: 6px;
            background: #e2e8f0;
            border-radius: 99px;
            overflow: hidden;
        }
        .mini-fill { height: 100%; border-radius: 99px; }
        .fill-green  { background: #059669; }
        .fill-amber  { background: #f59e0b; }
        .fill-red    { background: #ef4444; }
        .pct-text { font-size: 0.75rem; font-weight: 700; color: #475569; white-space: nowrap; }

        /* Statut badge */
        .pill {
            display: inline-block;
            padding: 3px 9px;
            border-radius: 99px;
            font-size: 0.72rem;
            font-weight: 700;
        }
        .pill-solde   { background: #d1fae5; color: #065f46; }
        .pill-encours { background: #fef3c7; color: #92400e; }
        .pill-impaye  { background: #fee2e2; color: #991b1b; }

        /* Pied du document */
        .doc-footer {
            background: #f8fafc;
            border-top: 1px solid #e2e8f0;
            padding: 14px 36px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 0.78rem;
            color: #94a3b8;
        }

        /* ==== IMPRESSION SEULEMENT ==== */
        @media print {
            body { background: white; padding: 0; }
            .document { box-shadow: none; border-radius: 0; max-width: 100%; }
            .actions-bar { display: none !important; }
            .doc-footer { page-break-inside: avoid; }
        }

        @page {
            margin: 0.8cm;
            size: A4 portrait;
        }
    </style>
</head>
<body <?= $action === 'print' ? 'onload="triggerPrint()"' : '' ?>>

<div class="document">

    <!-- EN-TÊTE -->
    <div class="doc-header">
        <div class="logo-box">
            <?php if ($classe['etablissement_type'] === 'college'): ?>
                <img src="assets/images/college.jpeg" alt="Logo">
            <?php else: ?>
                <img src="assets/images/primaire.jpeg" alt="Logo">
            <?php endif; ?>
        </div>
        <div>
            <h1><?= htmlspecialchars($classe['etablissement_nom']) ?></h1>
            <div class="subtitle">
                Autorisation N°124/MEPS/CAB/DC/SGM/DPP/SP du 03/10/2005<br>
                Tél : +229 0197984540 / 0197071164 / 0197011998
            </div>
        </div>
        <div class="classe-badge">
            <div class="badge-nom"><?= htmlspecialchars($classe['nom']) ?></div>
            <div class="badge-label">Classe</div>
        </div>
    </div>

    <!-- BARRE D'ACTIONS -->
    <div class="actions-bar">
        <button onclick="triggerPrint()" class="btn btn-print">
            🖨️ Imprimer
        </button>
        <button onclick="triggerDownload()" class="btn btn-download">
            ⬇️ Télécharger PDF
        </button>
        <a href="classe_detail.php?classe_id=<?= $classe_id ?>&etablissement=<?= $etablissement_id ?>" class="btn btn-back">
            ← Retour à la classe
        </a>
        <span class="info-date">Imprimé le <?= $date_impression ?></span>
    </div>

    <!-- CORPS -->
    <div class="doc-body">

        <!-- Synthèse financière -->
        <div class="summary-band">
            <div class="summary-item">
                <span class="s-val c-dark"><?= $total_eleves ?></span>
                <span class="s-lbl">Élèves inscrits</span>
            </div>
            <div class="summary-item">
                <span class="s-val c-indigo"><?= number_format($frais_totaux_attendus, 0, ',', ' ') ?> <small>F</small></span>
                <span class="s-lbl">Frais Attendus</span>
            </div>
            <div class="summary-item">
                <span class="s-val c-emerald"><?= number_format($total_paye_global, 0, ',', ' ') ?> <small>F</small></span>
                <span class="s-lbl">Total Perçu</span>
            </div>
            <div class="summary-item">
                <span class="s-val c-amber"><?= number_format($total_reste_global, 0, ',', ' ') ?> <small>F</small></span>
                <span class="s-lbl">Reste à Recouvrer</span>
            </div>
        </div>

        <!-- Barre de progression globale -->
        <div class="progress-section">
            <div class="progress-meta">
                <span>Taux de Recouvrement Global de la Classe</span>
                <strong class="c-emerald"><?= $taux_paiement ?>%</strong>
            </div>
            <div class="progress-track">
                <div class="progress-fill" style="width: <?= min(100, $taux_paiement) ?>%;"></div>
            </div>
        </div>

        <!-- Tableau des élèves -->
        <div class="section-title">
            <div class="icon">👥</div>
            Liste des Élèves — <?= $total_eleves ?> inscrits
        </div>

        <?php if ($total_eleves > 0): ?>
        <table>
            <thead>
                <tr>
                    <th class="num-col">#</th>
                    <th>Élève</th>
                    <th>Contact Parent</th>
                    <th>Frais Scolaires</th>
                    <th>Total Payé</th>
                    <th>Reste à Payer</th>
                    <th>Progression</th>
                    <th>Statut</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($eleves as $i => $el):
                    $pct = $el['frais_scolaires'] > 0 ? min(100, round(($el['total_paye'] / $el['frais_scolaires']) * 100, 1)) : 0;
                    if ($pct >= 100)      { $fill_class = 'fill-green';  $pill = 'pill-solde';   $label = 'Soldé'; }
                    elseif ($pct > 0)     { $fill_class = 'fill-amber';  $pill = 'pill-encours'; $label = 'En cours'; }
                    else                  { $fill_class = 'fill-red';    $pill = 'pill-impaye';  $label = 'Impayé'; }
                    $reste_class = $el['reste_a_payer'] > 0 ? 'montant-reste' : 'montant-reste zero';
                ?>
                <tr>
                    <td class="num-col"><?= $i + 1 ?></td>
                    <td>
                        <span class="eleve-name"><?= htmlspecialchars($el['nom']) ?></span>
                        <span class="eleve-prenom"><?= htmlspecialchars($el['prenom']) ?></span>
                    </td>
                    <td class="tel"><?= htmlspecialchars($el['tel_parent'] ?: '—') ?></td>
                    <td><?= number_format($el['frais_scolaires'], 0, ',', ' ') ?> F</td>
                    <td class="montant-paye"><?= number_format($el['total_paye'], 0, ',', ' ') ?> F</td>
                    <td class="<?= $reste_class ?>"><?= number_format($el['reste_a_payer'], 0, ',', ' ') ?> F</td>
                    <td>
                        <div class="mini-bar-wrap">
                            <div class="mini-bar">
                                <div class="mini-fill <?= $fill_class ?>" style="width: <?= $pct ?>%;"></div>
                            </div>
                            <span class="pct-text"><?= $pct ?>%</span>
                        </div>
                    </td>
                    <td><span class="pill <?= $pill ?>"><?= $label ?></span></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php else: ?>
            <p style="text-align:center; color: #94a3b8; padding: 40px 0;">Aucun élève inscrit dans cette classe.</p>
        <?php endif; ?>

    </div>

    <!-- PIED DU DOCUMENT -->
    <div class="doc-footer">
        <span>EduFinance Manager — <?= htmlspecialchars($classe['etablissement_nom']) ?></span>
        <span>Rapport généré le <?= $date_impression ?></span>
    </div>

</div>

<script>
function triggerPrint() {
    window.print();
}

function triggerDownload() {
    // Instructions à l'utilisateur pour choisir "Enregistrer en PDF" dans la boîte de dialogue
    const ok = confirm(
        "💡 Pour télécharger en PDF :\n\n" +
        "1. Cliquez OK pour ouvrir la boîte d'impression\n" +
        "2. Dans « Destination », choisissez « Enregistrer en PDF »\n" +
        "3. Cliquez « Enregistrer »\n\n" +
        "Cliquez Annuler pour fermer."
    );
    if (ok) {
        window.print();
    }
}

<?php if ($action === 'print'): ?>
window.onload = function() { window.print(); };
<?php endif; ?>
</script>

</body>
</html>
