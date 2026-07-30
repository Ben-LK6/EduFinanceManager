<?php
include 'includes/config.php';

// Vérifier si un établissement est sélectionné
$etablissement_id = $_GET['etablissement'] ?? null;

if (!$etablissement_id) {
    die("Établissement non spécifié.");
}

// Récupérer les infos de l'établissement
$stmt = $pdo->prepare("SELECT * FROM etablissements WHERE id = ?");
$stmt->execute([$etablissement_id]);
$etablissement = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$etablissement) {
    die("Établissement introuvable.");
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

$logo_img = ($etablissement['type'] === 'college') ? 'assets/images/college.jpeg' : 'assets/images/primaire.jpeg';
$date_generation = date('d/m/Y à H:i');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rapport Financier - <?= htmlspecialchars($etablissement['nom']) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #f8fafc;
            color: #0f172a;
            padding: 20px;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        /* ── Action Toolbar (Hidden during print) ── */
        .no-print-bar {
            max-width: 1000px;
            margin: 0 auto 20px;
            background: #ffffff;
            padding: 14px 20px;
            border-radius: 16px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.06);
            display: flex;
            align-items: center;
            justify-content: space-between;
            border: 1px solid #e2e8f0;
        }

        .action-btns {
            display: flex;
            gap: 10px;
        }

        .btn-action {
            padding: 0.65rem 1.25rem;
            border-radius: 10px;
            font-weight: 700;
            font-size: 0.88rem;
            border: none;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: transform 0.15s ease;
        }

        .btn-action:hover { transform: translateY(-1px); }
        .btn-print { background: #059669; color: #ffffff; }
        .btn-download { background: #4f46e5; color: #ffffff; }
        .btn-close { background: #64748b; color: #ffffff; }

        /* ── Report Sheet Container ── */
        .report-sheet {
            max-width: 1000px;
            margin: 0 auto;
            background: #ffffff;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.05);
            border: 1px solid #e2e8f0;
        }

        /* ── Header Header ── */
        .report-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2px solid #f1f5f9;
            padding-bottom: 24px;
            margin-bottom: 28px;
        }

        .school-info {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .school-logo {
            width: 75px;
            height: 75px;
            border-radius: 16px;
            object-fit: cover;
            border: 2px solid #e2e8f0;
        }

        .report-title-box h1 {
            font-size: 1.45rem;
            font-weight: 800;
            color: #1e293b;
            letter-spacing: -0.02em;
            margin-bottom: 4px;
        }

        .report-title-box p {
            font-size: 0.85rem;
            color: #64748b;
            font-weight: 600;
        }

        .doc-tag {
            text-align: right;
        }

        .doc-badge {
            background: #e0e7ff;
            color: #3730a3;
            padding: 6px 14px;
            border-radius: 999px;
            font-size: 0.78rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            display: inline-block;
            margin-bottom: 6px;
        }

        .doc-meta {
            font-size: 0.78rem;
            color: #94a3b8;
            font-weight: 600;
        }

        /* ── Financial KPI Grid ── */
        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 16px;
            margin-bottom: 30px;
        }

        .kpi-card {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 16px;
            text-align: center;
        }

        .kpi-card.highlight {
            background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
            color: #ffffff;
            border: none;
        }

        .kpi-title {
            font-size: 0.72rem;
            font-weight: 700;
            text-transform: uppercase;
            color: #64748b;
            letter-spacing: 0.05em;
            margin-bottom: 6px;
        }

        .kpi-card.highlight .kpi-title { color: #94a3b8; }

        .kpi-value {
            font-size: 1.3rem;
            font-weight: 800;
            color: #0f172a;
        }

        .kpi-card.highlight .kpi-value { color: #38bdf8; }
        .text-emerald { color: #059669; }
        .text-amber { color: #d97706; }

        /* ── Table Styling ── */
        .report-section-title {
            font-size: 1.05rem;
            font-weight: 800;
            color: #0f172a;
            margin-bottom: 14px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .report-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 32px;
        }

        .report-table th {
            background: #f1f5f9;
            color: #475569;
            font-size: 0.76rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            padding: 12px 14px;
            text-align: left;
            border-bottom: 2px solid #e2e8f0;
        }

        .report-table td {
            padding: 12px 14px;
            border-bottom: 1px solid #f1f5f9;
            font-size: 0.88rem;
            color: #334155;
        }

        .report-table tr:last-child td {
            border-bottom: none;
        }

        .report-table tr.total-row td {
            background: #f8fafc;
            font-weight: 800;
            color: #0f172a;
            border-top: 2px solid #e2e8f0;
            font-size: 0.95rem;
        }

        /* ── Progress Bar ── */
        .progress-bar-container {
            width: 100px;
            height: 8px;
            background: #e2e8f0;
            border-radius: 999px;
            overflow: hidden;
            display: inline-block;
            vertical-align: middle;
            margin-right: 6px;
        }

        .progress-bar-fill {
            height: 100%;
            background: linear-gradient(90deg, #2563eb, #059669);
            border-radius: 999px;
        }

        /* ── Student Status breakdown strip ── */
        .status-summary-strip {
            display: flex;
            gap: 16px;
            margin-bottom: 36px;
            background: #f8fafc;
            border-radius: 14px;
            padding: 16px 20px;
            border: 1px solid #e2e8f0;
            justify-content: space-around;
        }

        .status-item {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .status-dot {
            width: 12px;
            height: 12px;
            border-radius: 50%;
        }

        .dot-green { background: #10b981; }
        .dot-amber { background: #f59e0b; }
        .dot-red { background: #ef4444; }

        /* ── Signatures Box ── */
        .signatures-box {
            display: flex;
            justify-content: space-between;
            margin-top: 40px;
            padding-top: 20px;
            page-break-inside: avoid;
        }

        .signature-col {
            text-align: center;
            width: 240px;
        }

        .signature-col p {
            font-size: 0.82rem;
            font-weight: 700;
            color: #475569;
            margin-bottom: 60px;
        }

        .signature-line {
            border-top: 1.5px dashed #cbd5e1;
            padding-top: 6px;
            font-size: 0.76rem;
            color: #94a3b8;
        }

        /* ── Footer ── */
        .report-footer {
            margin-top: 40px;
            padding-top: 16px;
            border-top: 1px solid #f1f5f9;
            text-align: center;
            font-size: 0.76rem;
            color: #94a3b8;
        }

        /* ── Print Media Query ── */
        @media print {
            body {
                background: #ffffff;
                padding: 0;
            }
            .no-print-bar {
                display: none !important;
            }
            .report-sheet {
                box-shadow: none;
                border: none;
                padding: 0;
            }
        }
    </style>
</head>
<body>

    <!-- Barre d'action d'impression (Masquée lors de l'impression) -->
    <div class="no-print-bar">
        <div style="font-weight: 700; color: #334155; font-size: 0.9rem;">
            <i class="fas fa-file-invoice text-primary me-2"></i> Export du Rapport Statistiques
        </div>
        <div class="action-btns">
            <button onclick="window.print()" class="btn-action btn-print">
                <i class="fas fa-print"></i> Imprimer
            </button>
            <button onclick="openPdfHelpModal()" class="btn-action btn-download">
                <i class="fas fa-file-pdf"></i> Enregistrer en PDF
            </button>
            <button onclick="window.close()" class="btn-action btn-close">
                <i class="fas fa-times"></i> Fermer
            </button>
        </div>
    </div>

    <!-- Feuille du Rapport Officiel -->
    <div class="report-sheet">
        
        <!-- En-tête du document -->
        <div class="report-header">
            <div class="school-info">
                <img src="<?= $logo_img ?>" alt="Logo Établissement" class="school-logo">
                <div class="report-title-box">
                    <h1><?= htmlspecialchars($etablissement['nom']) ?></h1>
                    <p><i class="fas fa-map-marker-alt me-1 text-primary"></i> République du Bénin • Ministère de l'Enseignement Secondaire</p>
                </div>
            </div>
            <div class="doc-tag">
                <span class="doc-badge">Bilan Financier Global</span>
                <div class="doc-meta">Édité le <?= $date_generation ?></div>
            </div>
        </div>

        <!-- 4 KPI Globaux -->
        <div class="kpi-grid">
            <div class="kpi-card">
                <div class="kpi-title">Frais Attendus (Global)</div>
                <div class="kpi-value"><?= number_format($total_frais_attendus, 0, ',', ' ') ?> FCFA</div>
            </div>
            <div class="kpi-card">
                <div class="kpi-title">Total Recouvré</div>
                <div class="kpi-value text-emerald"><?= number_format($total_recettes_perçues, 0, ',', ' ') ?> FCFA</div>
            </div>
            <div class="kpi-card">
                <div class="kpi-title">Reste à Recouvrer</div>
                <div class="kpi-value text-amber"><?= number_format($total_reste_a_recouvrer, 0, ',', ' ') ?> FCFA</div>
            </div>
            <div class="kpi-card highlight">
                <div class="kpi-title">Taux de Recouvrement</div>
                <div class="kpi-value"><?= $taux_recouvrement_global ?>%</div>
            </div>
        </div>

        <!-- Répartition par statut -->
        <div class="status-summary-strip">
            <div class="status-item">
                <div class="status-dot dot-green"></div>
                <div>
                    <strong style="font-size: 0.95rem;"><?= $status_counts['total_paye'] ?? 0 ?></strong>
                    <span style="font-size: 0.78rem; color: #64748b; margin-left: 4px;">Élèves Soldés (100%)</span>
                </div>
            </div>
            <div class="status-item">
                <div class="status-dot dot-amber"></div>
                <div>
                    <strong style="font-size: 0.95rem;"><?= $status_counts['total_en_cours'] ?? 0 ?></strong>
                    <span style="font-size: 0.78rem; color: #64748b; margin-left: 4px;">En cours de versement</span>
                </div>
            </div>
            <div class="status-item">
                <div class="status-dot dot-red"></div>
                <div>
                    <strong style="font-size: 0.95rem;"><?= $status_counts['total_impaye'] ?? 0 ?></strong>
                    <span style="font-size: 0.78rem; color: #64748b; margin-left: 4px;">Impayés (0%)</span>
                </div>
            </div>
        </div>

        <!-- Tableau détaillé par classe -->
        <h2 class="report-section-title">
            <i class="fas fa-list-ol text-primary"></i> Détail des Performances Financières par Classe
        </h2>

        <table class="report-table">
            <thead>
                <tr>
                    <th>Classe</th>
                    <th style="text-align: center;">Effectif</th>
                    <th style="text-align: right;">Frais / Élève</th>
                    <th style="text-align: right;">Total Attendu</th>
                    <th style="text-align: right;">Total Encaissé</th>
                    <th style="text-align: right;">Reste à Payer</th>
                    <th style="text-align: center;">Taux (%)</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($stats_classes as $c): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($c['classe_nom']) ?></strong></td>
                    <td style="text-align: center;"><?= $c['nb_eleves'] ?></td>
                    <td style="text-align: right;"><?= number_format($c['frais_scolaires'], 0, ',', ' ') ?> FCFA</td>
                    <td style="text-align: right;"><?= number_format($c['frais_totaux'], 0, ',', ' ') ?> FCFA</td>
                    <td style="text-align: right;" class="text-emerald"><strong><?= number_format($c['total_paye'], 0, ',', ' ') ?> FCFA</strong></td>
                    <td style="text-align: right;" class="text-amber"><?= number_format($c['reste_a_payer'], 0, ',', ' ') ?> FCFA</td>
                    <td style="text-align: center;">
                        <div class="progress-bar-container">
                            <div class="progress-bar-fill" style="width: <?= min(100, $c['taux_paiement']) ?>%;"></div>
                        </div>
                        <strong><?= $c['taux_paiement'] ?>%</strong>
                    </td>
                </tr>
                <?php endforeach; ?>

                <tr class="total-row">
                    <td>TOTAL GLOBAL</td>
                    <td style="text-align: center;"><?= $stats_globales['total_eleves'] ?></td>
                    <td style="text-align: right;">-</td>
                    <td style="text-align: right;"><?= number_format($total_frais_attendus, 0, ',', ' ') ?> FCFA</td>
                    <td style="text-align: right;" class="text-emerald"><?= number_format($total_recettes_perçues, 0, ',', ' ') ?> FCFA</td>
                    <td style="text-align: right;" class="text-amber"><?= number_format($total_reste_a_recouvrer, 0, ',', ' ') ?> FCFA</td>
                    <td style="text-align: center;"><?= $taux_recouvrement_global ?>%</td>
                </tr>
            </tbody>
        </table>

        <!-- Zone de Signatures & Validations -->
        <div class="signatures-box">
            <div class="signature-col">
                <p>L'Agent Comptable / Caissier</p>
                <div class="signature-line">Visa &amp; Signature</div>
            </div>
            <div class="signature-col">
                <p>Le Chef d'Établissement</p>
                <div class="signature-line">Sceau &amp; Signature Officielle</div>
            </div>
        </div>

        <!-- Pied de page -->
        <div class="report-footer">
            Document généré automatiquement via EduFinanceManager • <?= htmlspecialchars($etablissement['nom']) ?> • Fait le <?= date('d/m/Y') ?>
        </div>
    </div>

    <script>
        function openPdfHelpModal() {
            alert("Pour enregistrer ce rapport en PDF :\n\n1. Cliquez sur 'OK'.\n2. Dans la boîte de dialogue qui s'ouvre, choisissez la destination 'Enregistrer au format PDF'.\n3. Cliquez sur 'Enregistrer'.");
            window.print();
        }
    </script>
</body>
</html>
