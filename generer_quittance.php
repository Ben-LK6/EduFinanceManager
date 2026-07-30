<?php
include 'includes/config.php';

// Vérifier les paramètres
$paiement_id = $_GET['paiement_id'] ?? null;
$etablissement_id = $_GET['etablissement'] ?? null;
$action = $_GET['action'] ?? 'view';

if (!$paiement_id) {
    die("Paramètre paiement_id manquant");
}

// Récupérer les infos du paiement
if ($etablissement_id) {
    $stmt = $pdo->prepare("
        SELECT 
            p.*,
            el.nom as eleve_nom,
            el.prenom as eleve_prenom,
            el.tel_parent,
            el.email_parent,
            c.nom as classe_nom,
            c.frais_scolaires,
            e.id as etablissement_id,
            e.nom as etablissement_nom,
            e.type as etablissement_type,
            e.telephone as etablissement_tel,
            e.email as etablissement_email,
            e.annee_scolaire
        FROM paiements p
        JOIN eleves el ON p.eleve_id = el.id
        JOIN classes c ON el.classe_id = c.id
        JOIN etablissements e ON c.etablissement_id = e.id
        WHERE p.id = ? AND e.id = ?
    ");
    $stmt->execute([$paiement_id, $etablissement_id]);
} else {
    $stmt = $pdo->prepare("
        SELECT 
            p.*,
            el.nom as eleve_nom,
            el.prenom as eleve_prenom,
            el.tel_parent,
            el.email_parent,
            c.nom as classe_nom,
            c.frais_scolaires,
            e.id as etablissement_id,
            e.nom as etablissement_nom,
            e.type as etablissement_type,
            e.telephone as etablissement_tel,
            e.email as etablissement_email,
            e.annee_scolaire
        FROM paiements p
        JOIN eleves el ON p.eleve_id = el.id
        JOIN classes c ON el.classe_id = c.id
        JOIN etablissements e ON c.etablissement_id = e.id
        WHERE p.id = ?
    ");
    $stmt->execute([$paiement_id]);
}
$paiement = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$paiement) {
    die("Paiement non trouvé");
}

$etablissement_id = $paiement['etablissement_id'];

// Calculer les totaux
$stmt = $pdo->prepare("
    SELECT COALESCE(SUM(montant_paye), 0) as total_paye 
    FROM paiements 
    WHERE eleve_id = ? AND id <= ?
");
$stmt->execute([$paiement['eleve_id'], $paiement_id]);
$total_paye = $stmt->fetch(PDO::FETCH_ASSOC)['total_paye'];
$reste_a_payer = $paiement['frais_scolaires'] - $total_paye;
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quittance <?= $paiement['numero_quittance'] ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Arial', sans-serif;
            background: #f5f5f5;
            padding: 20px;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }
        .quittance {
            width: 100%;
            max-width: 600px;
            background: white;
            border: 3px solid #2c3e50;
            border-radius: 15px;
            padding: 30px;
            position: relative;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        
        /* En-tête professionnel */
        .header {
            text-align: center;
            border-bottom: 3px double #2c3e50;
            padding-bottom: 20px;
            margin-bottom: 25px;
        }
        .etablissement {
            font-size: 22px;
            font-weight: bold;
            color: #2c3e50;
            margin-bottom: 5px;
        }
        .titre {
            font-size: 20px;
            color: #34495e;
            margin-bottom: 10px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .numero-quittance {
            background: #2c3e50;
            color: white;
            padding: 8px 20px;
            border-radius: 25px;
            font-size: 14px;
            font-weight: bold;
            display: inline-block;
        }
        
        /* Corps du reçu */
        .montant {
            text-align: center;
            font-size: 32px;
            font-weight: bold;
            color: #27ae60;
            margin: 25px 0;
            padding: 15px;
            background: #f8fff9;
            border: 2px solid #27ae60;
            border-radius: 10px;
        }
        
        .infos-paiement {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 25px;
        }
        .info-groupe {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            border-left: 4px solid #3498db;
        }
        .info-groupe h3 {
            font-size: 14px;
            color: #7f8c8d;
            margin-bottom: 8px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .info-groupe p {
            font-size: 16px;
            font-weight: bold;
            color: #2c3e50;
        }
        
        /* Situation */
        .situation {
            background: #ecf0f1;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 25px;
            text-align: center;
        }
        .situation-titre {
            font-size: 16px;
            color: #34495e;
            margin-bottom: 15px;
            font-weight: bold;
        }
        .stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
        }
        .stat {
            text-align: center;
        }
        .stat-montant {
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 5px;
        }
        .stat-total { color: #27ae60; }
        .stat-reste { color: #e74c3c; }
        .stat-taux { color: #3498db; }
        .stat-label {
            font-size: 12px;
            color: #7f8c8d;
        }
        
        /* Signatures */
        .signatures {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 2px solid #bdc3c7;
        }
        .signature {
            text-align: center;
        }
        .signature-titre {
            font-size: 14px;
            font-weight: bold;
            color: #2c3e50;
            margin-bottom: 40px;
        }
        .ligne-signature {
            border-top: 1px solid #7f8c8d;
            padding-top: 10px;
            font-size: 12px;
            color: #7f8c8d;
        }
        
        /* Pied de page */
        .footer {
            text-align: center;
            margin-top: 20px;
            padding-top: 15px;
            border-top: 1px solid #ecf0f1;
            font-size: 12px;
            color: #95a5a6;
        }


         .header-top {
            display: flex;
            align-items: flex-start;
            gap: 15px;
            margin-bottom: 10px;
        }
        .logo {
            width: 100px;
            height: 100px;
            border-radius: 8px;
            object-fit: cover;
            border: 2px solid #2c3e50;
        }
        
        /* Boutons d'action */
        .actions {
            text-align: center;
            margin-top: 25px;
        }
        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            font-size: 16px;            
            font-weight: bold;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            margin: 0 10px;
            transition: all 0.3s ease;
        }
        .btn-print {
            background: #27ae60;
            color: white;
        }
        .btn-print:hover {
            background: #219a52;
        }
        .btn-download {
            background: #4f46e5;
            color: white;
        }
        .btn-download:hover {
            background: #4338ca;
        }
        .btn-back {
            background: #7f8c8d;
            color: white;
        }
        .btn-back:hover {
            background: #6c7b7d;
        }
        
        /* Impression */
        @media print {
            body {
                background: white;
                padding: 0;
            }
            .quittance {
                border: 2px solid #000;
                box-shadow: none;
                max-width: 100%;
                margin: 0;
            }
            .actions {
                display: none;
            }
         
        }

           /* Supprimer les marges par défaut du navigateur */
    @page {
        margin: 0.5cm;
        size: auto;
    }

    </style>
</head>
<body <?= $action === 'print' ? 'onload="window.print()"' : '' ?>>
    <div class="quittance">
<!-- En-tête -->
<div class="header">
    <div class="header-top">
        <?php if ($paiement['etablissement_type'] == 'college'): ?>
            <img src="assets/images/college.jpeg" alt="Logo Collège" class="logo">
        <?php else: ?>
            <img src="assets/images/primaire.jpeg" alt="Logo Primaire" class="logo">
        <?php endif; ?>
        <div class="header-info">
            <div class="etablissement"><?= htmlspecialchars($paiement['etablissement_nom']) ?></div>
            <div class="autorisation">Autorisation N°124/MEPS/CAB/DC/SGM/DPP/SP du 03/10/2005</div>
            <div class="telephone">Tél : <?= htmlspecialchars($paiement['etablissement_tel'] ?? '+229 0197984540 / 0197071164') ?></div>
            <?php if (!empty($paiement['etablissement_email'])): ?>
            <div class="email" style="font-size:12px; color:#555;">Email : <?= htmlspecialchars($paiement['etablissement_email']) ?></div>
            <?php endif; ?>
        </div>
    </div>
    <div class="titre">Quittance de Paiement</div>
    <div style="display:flex; justify-content:center; gap:10px; align-items:center;">
        <div class="numero-quittance">N° <?= htmlspecialchars($paiement['numero_quittance']) ?></div>
        <div style="background:#e0e7ff; color:#4f46e5; font-size:13px; font-weight:bold; padding:6px 14px; border-radius:20px;">
            Année Scolaire : <?= htmlspecialchars($paiement['annee_scolaire'] ?? '2025-2026') ?>
        </div>
    </div>
</div>
        <!-- Montant -->
        <div class="montant">
            <?= number_format($paiement['montant_paye'], 0, ',', ' ') ?> FCFA
        </div>
        
        <!-- Informations -->
        <div class="infos-paiement">
            <div class="info-groupe">
                <h3>Élève</h3>
                <p><?= htmlspecialchars($paiement['eleve_nom']) ?> <?= htmlspecialchars($paiement['eleve_prenom']) ?></p>
            </div>
            <div class="info-groupe">
                <h3>Classe</h3>
                <p><?= htmlspecialchars($paiement['classe_nom']) ?></p>
            </div>
            <div class="info-groupe">
                <h3>Date de Paiement</h3>
                <p><?= date('d/m/Y', strtotime($paiement['date_paiement'])) ?></p>
            </div>
            <div class="info-groupe">
                <h3>Mode de Paiement</h3>
                <p><?= htmlspecialchars($paiement['mode_paiement']) ?></p>
            </div>
        </div>
        
        <!-- Contact Parent -->
        <div class="info-groupe" style="grid-column: 1 / -1; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
            <div>
                <h3>Contact Parent / Tuteur :</h3>
                <p>
                    <?= htmlspecialchars($paiement['tel_parent'] ?? 'Non renseigné') ?>
                    <?php if (!empty($paiement['email_parent'])): ?>
                        <span style="font-weight:normal; font-size:14px; color:#4b5563; margin-left:10px;">(<?= htmlspecialchars($paiement['email_parent']) ?>)</span>
                    <?php endif; ?>
                </p>
            </div>
        </div>
        
        <!-- Situation -->
        <div class="situation">
            <div class="situation-titre">SITUATION DE PAIEMENT</div>
            <div class="stats">
                <div class="stat">
                    <div class="stat-montant stat-total"><?= number_format($total_paye, 0, ',', ' ') ?> FCFA</div>
                    <div class="stat-label">Total Payé</div>
                </div>
                <div class="stat">
                    <div class="stat-montant stat-reste"><?= number_format($reste_a_payer, 0, ',', ' ') ?> FCFA</div>
                    <div class="stat-label">Reste à Payer</div>
                </div>
                <div class="stat">
                    <div class="stat-montant stat-taux"><?= number_format(($total_paye / $paiement['frais_scolaires']) * 100, 1) ?>%</div>
                    <div class="stat-label">Taux de Paiement</div>
                </div>
            </div>
        </div>
        
        <!-- Signatures -->
        <div class="signatures">
            <div class="signature">
                <div class="signature-titre">SECRETAIRE</div>
                <div class="ligne-signature">Signature</div>
            </div>
            <div class="signature">
            </div>
        </div>
        
        <!-- Pied de page -->
        <div class="footer">
            Reçu émis le <?= date('d/m/Y à H:i') ?> - <?= htmlspecialchars($paiement['etablissement_nom']) ?>
        </div>
        
        <!-- Actions -->
        <?php
            // Préparation liens WhatsApp & Gmail
            $whatsapp_num = preg_replace('/[^0-9]/', '', $paiement['tel_parent'] ?? '');
            $msg_text = "Bonjour, voici la quittance de paiement N° " . $paiement['numero_quittance'] . " d'un montant de " . number_format($paiement['montant_paye'], 0, ',', ' ') . " FCFA pour l'élève " . $paiement['eleve_nom'] . " " . $paiement['eleve_prenom'] . " (" . $paiement['classe_nom'] . "). Merci pour votre confiance ! - " . $paiement['etablissement_nom'];
            $whatsapp_url = "https://wa.me/" . $whatsapp_num . "?text=" . urlencode($msg_text);

            $email_dest = $paiement['email_parent'] ?? '';
            $subject_email = "Quittance de paiement - N° " . $paiement['numero_quittance'] . " (" . $paiement['eleve_nom'] . " " . $paiement['eleve_prenom'] . ")";
            $gmail_url = "https://mail.google.com/mail/?view=cm&fs=1&to=" . urlencode($email_dest) . "&su=" . urlencode($subject_email) . "&body=" . urlencode($msg_text);
        ?>
        <div class="actions" style="display:flex; justify-content:center; align-items:center; gap:8px; flex-wrap:wrap;">
            <button onclick="window.print()" class="btn btn-print">🖨️ Imprimer</button>
            <button onclick="downloadPDF()" class="btn btn-download">⬇️ PDF</button>

            <?php if (!empty($paiement['tel_parent'])): ?>
            <button onclick="shareWhatsApp('<?= addslashes($whatsapp_url) ?>')" class="btn" style="background:#25D366; color:white;" title="Envoyer par WhatsApp">
                💬 WhatsApp
            </button>
            <?php endif; ?>

            <?php if (!empty($paiement['email_parent'])): ?>
            <button onclick="shareGmail('<?= addslashes($gmail_url) ?>')" class="btn" style="background:#ea4335; color:white;" title="Envoyer par Gmail">
                ✉️ Gmail
            </button>
            <?php endif; ?>

            <a href="paiements_eleve.php?eleve_id=<?= $paiement['eleve_id'] ?>&etablissement=<?= $etablissement_id ?>" class="btn btn-back">⬅️ Retour</a>
        </div>
    </div>

    <script>
        function downloadPDF() {
            const msg = "💡 Pour télécharger la quittance en PDF :\n\n" +
                        "1. La fenêtre d'impression s'ouvre\n" +
                        "2. Destination : Choisir « Enregistrer au format PDF »\n" +
                        "3. Enregistrer sur votre appareil\n\nCliquez sur OK pour imprimer/enregistrer.";
            if (confirm(msg)) {
                window.print();
            }
        }

        function shareWhatsApp(url) {
            const confirmMsg = "📲 ASTUCE POUR JOINDRE LE REÇU PDF :\n\n" +
                               "1. Le message texte s'ouvrira dans WhatsApp avec les détails du paiement.\n" +
                               "2. Si vous voulez aussi joindre le fichier PDF, cliquez d'abord sur « ⬇️ PDF » pour enregistrer le reçu.\n" +
                               "3. Ensuite dans WhatsApp, utilisez le trombone (🖇️) pour joindre le PDF enregistré.\n\n" +
                               "Voulez-vous ouvrir WhatsApp maintenant ?";
            if (confirm(confirmMsg)) {
                window.open(url, '_blank');
            }
        }

        function shareGmail(url) {
            const confirmMsg = "✉️ ASTUCE POUR JOINDRE LE REÇU PDF :\n\n" +
                               "1. Gmail s'ouvrira avec l'adresse du parent, l'objet et le texte pré-remplis.\n" +
                               "2. Pensez à cliquer sur « ⬇️ PDF » si ce n'est pas fait pour télécharger la quittance.\n" +
                               "3. Dans Gmail, cliquez sur le trombone (🖇️) pour joindre le fichier PDF télécharge.\n\n" +
                               "Voulez-vous ouvrir Gmail maintenant ?";
            if (confirm(confirmMsg)) {
                window.open(url, '_blank');
            }
        }

        <?php if ($action === 'print'): ?>
        window.onload = function() { window.print(); };
        <?php endif; ?>
    </script>
</body>
</html>