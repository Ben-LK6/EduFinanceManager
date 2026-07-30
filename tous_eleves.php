<?php
include 'includes/config.php';
include 'includes/header.php';

$etablissement_id = $_GET['etablissement'] ?? null;
if (!$etablissement_id) { header('Location: index.php'); exit; }

$stmt = $pdo->prepare("SELECT * FROM etablissements WHERE id = ?");
$stmt->execute([$etablissement_id]);
$etablissement = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$etablissement) { header('Location: index.php'); exit; }

// ═══ POST : Transférer un seul élève ═══
if (isset($_POST['transferer_eleve'])) {
    try {
        $eleve_id_mv  = (int)$_POST['eleve_id'];
        $dest_class   = (int)$_POST['nouvelle_classe_id'];
        $chk = $pdo->prepare("SELECT COUNT(*) FROM classes WHERE id=? AND etablissement_id=?");
        $chk->execute([$dest_class, $etablissement_id]);
        if (!$chk->fetchColumn()) throw new Exception("Classe de destination invalide.");

        $el = $pdo->prepare("SELECT nom,prenom FROM eleves WHERE id=?");
        $el->execute([$eleve_id_mv]); $elRow = $el->fetch(PDO::FETCH_ASSOC);
        $cl = $pdo->prepare("SELECT nom FROM classes WHERE id=?");
        $cl->execute([$dest_class]); $clNom = $cl->fetchColumn();

        $pdo->prepare("UPDATE eleves SET classe_id=? WHERE id=?")->execute([$dest_class, $eleve_id_mv]);
        $_SESSION['flash_success'] = htmlspecialchars($elRow['nom'].' '.$elRow['prenom']) . " a été transféré(e) en « " . htmlspecialchars($clNom) . " » avec succès.";
    } catch (Exception $e) { $_SESSION['flash_error'] = $e->getMessage(); }
    header("Location: tous_eleves.php?etablissement=".$etablissement_id); exit;
}

// ═══ POST : Promouvoir toute une classe ═══
if (isset($_POST['promouvoir_classe'])) {
    try {
        $src  = (int)$_POST['classe_source_id'];
        $dest = (int)$_POST['classe_dest_id'];
        $chk  = $pdo->prepare("SELECT COUNT(*) FROM classes WHERE id=? AND etablissement_id=?");
        $chk->execute([$src, $etablissement_id]);
        if (!$chk->fetchColumn()) throw new Exception("Classe source invalide.");
        $chk->execute([$dest, $etablissement_id]);
        if (!$chk->fetchColumn()) throw new Exception("Classe destination invalide.");

        $cntStmt = $pdo->prepare("SELECT COUNT(*) FROM eleves WHERE classe_id=?");
        $cntStmt->execute([$src]); $nb = $cntStmt->fetchColumn();

        $srcNom  = $pdo->prepare("SELECT nom FROM classes WHERE id=?"); $srcNom->execute([$src]);  $sn = $srcNom->fetchColumn();
        $destNom = $pdo->prepare("SELECT nom FROM classes WHERE id=?"); $destNom->execute([$dest]); $dn = $destNom->fetchColumn();

        $pdo->prepare("UPDATE eleves SET classe_id=? WHERE classe_id=?")->execute([$dest, $src]);
        $_SESSION['flash_success'] = $nb . " élève(s) de « ".htmlspecialchars($sn)." » promus en « ".htmlspecialchars($dn)." » avec succès ! 🎓";
    } catch (Exception $e) { $_SESSION['flash_error'] = $e->getMessage(); }
    header("Location: tous_eleves.php?etablissement=".$etablissement_id); exit;
}

$flash_success = $_SESSION['flash_success'] ?? null;
$flash_error   = $_SESSION['flash_error']   ?? null;
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

// Classes triées pédagogiquement
$stmt = $pdo->prepare("
    SELECT * FROM classes WHERE etablissement_id = ? 
    ORDER BY CASE 
        WHEN nom LIKE '%PS%' OR nom LIKE '%Petite%' THEN 1
        WHEN nom LIKE '%MS%' OR nom LIKE '%Moyenne%' THEN 2
        WHEN nom LIKE '%GS%' OR nom LIKE '%Grande%' THEN 3
        WHEN nom LIKE '%CI%' THEN 4
        WHEN nom LIKE '%CP1%' THEN 5
        WHEN nom LIKE '%CP2%' THEN 6
        WHEN nom LIKE '%CP%' THEN 7
        WHEN nom LIKE '%CE1%' THEN 8
        WHEN nom LIKE '%CE2%' THEN 9
        WHEN nom LIKE '%CM1%' THEN 10
        WHEN nom LIKE '%CM2%' THEN 11
        WHEN nom LIKE '%6%' THEN 12
        WHEN nom LIKE '%5%' THEN 13
        WHEN nom LIKE '%4%' THEN 14
        WHEN nom LIKE '%3%' THEN 15
        WHEN nom LIKE '%2%' THEN 16
        WHEN nom LIKE '%1%' THEN 17
        WHEN nom LIKE '%Tle%' OR nom LIKE '%Terminale%' THEN 18
        ELSE 99 END, nom ASC
");
$stmt->execute([$etablissement_id]);
$classes = $stmt->fetchAll(PDO::FETCH_ASSOC);

$recherche = trim($_GET['recherche'] ?? '');
$classe_id  = $_GET['classe_id'] ?? '';

// ── Totaux globaux (fixes, non affectés par les filtres) ──
$stmtTotal = $pdo->prepare("SELECT COUNT(*) FROM eleves el JOIN classes c ON el.classe_id = c.id WHERE c.etablissement_id = ?");
$stmtTotal->execute([$etablissement_id]);
$global_total_eleves = (int)$stmtTotal->fetchColumn();
$global_total_classes = count($classes);

// ── Résultats filtrés ──
$sql = "
    SELECT el.id, el.nom, el.prenom, el.date_naissance, el.tel_parent, el.classe_id,
           c.nom as classe_nom
    FROM eleves el
    JOIN classes c ON el.classe_id = c.id
    WHERE c.etablissement_id = ?
";
$params = [$etablissement_id];

if (!empty($recherche)) {
    $sql .= " AND (el.nom LIKE ? OR el.prenom LIKE ? OR el.tel_parent LIKE ?)";
    $params[] = "%$recherche%"; $params[] = "%$recherche%"; $params[] = "%$recherche%";
}
if (!empty($classe_id)) {
    $sql .= " AND el.classe_id = ?";
    $params[] = $classe_id;
}

$sql .= " ORDER BY c.nom ASC, el.nom ASC, el.prenom ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$eleves = $stmt->fetchAll(PDO::FETCH_ASSOC);
$filtered_count = count($eleves);

// Nom de la classe filtrée (si filtre actif)
$filtered_classe_nom = '';
if (!empty($classe_id)) {
    foreach ($classes as $c) {
        if ($c['id'] == $classe_id) { $filtered_classe_nom = $c['nom']; break; }
    }
}
?>

<?php include 'includes/sidebar.php'; ?>

<style>
/* ═══════════════════════════════════════
   ANNUAIRE — STYLES PROPRES & NATIFS
═══════════════════════════════════════ */

/* Grille native 3 colonnes → 2 → 1 */
.pupil-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 18px;
}
@media (max-width: 1100px) { .pupil-grid { grid-template-columns: repeat(2, 1fr); } }
@media (max-width: 680px)  { .pupil-grid { grid-template-columns: 1fr; } }

/* Carte Élève */
.pupil-card {
    background: #ffffff;
    border: 1px solid var(--border);
    border-radius: 20px;
    padding: 20px;
    box-shadow: var(--shadow-sm);
    display: flex;
    flex-direction: column;
    gap: 14px;
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}
.pupil-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 12px 28px rgba(0,0,0,0.07);
}

/* Avatar initiales */
.pupil-avatar {
    width: 52px; height: 52px;
    border-radius: 15px;
    background: linear-gradient(135deg, #4f46e5 0%, #2563eb 100%);
    color: #fff;
    font-weight: 800;
    font-size: 1.15rem;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    box-shadow: 0 4px 14px rgba(79,70,229,0.22);
}

/* Badge classe inline */
.class-badge {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    background: #eff6ff;
    color: #2563eb;
    font-size: 0.76rem;
    font-weight: 800;
    padding: 3px 10px;
    border-radius: 999px;
    border: 1px solid #bfdbfe;
}

/* Bloc contact */
.contact-box {
    background: #f8fafc;
    border: 1px solid #f1f5f9;
    border-radius: 12px;
    padding: 10px 14px;
    font-size: 0.84rem;
    color: #334155;
}
.contact-label {
    font-size: 0.7rem;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: #94a3b8;
    margin-bottom: 3px;
}

/* Boutons d'action cartes */
.pupil-actions {
    display: flex;
    gap: 8px;
    border-top: 1.5px dashed #f1f5f9;
    padding-top: 14px;
}
.pupil-actions a {
    flex: 1;
    text-align: center;
    font-size: 0.82rem;
    font-weight: 700;
    padding: 8px 4px;
    border-radius: 10px;
    text-decoration: none;
    transition: all 0.2s ease;
}
.btn-ghost {
    background: #f1f5f9;
    color: #475569;
    border: 1px solid #e2e8f0;
}
.btn-ghost:hover { background: #e2e8f0; color: #1e293b; }

/* Toggle vue */
.view-toggle {
    display: inline-flex;
    background: #f1f5f9;
    border-radius: 12px;
    padding: 4px;
    gap: 2px;
    border: 1px solid var(--border);
}
.view-toggle button {
    padding: 6px 14px;
    border: none;
    background: transparent;
    border-radius: 9px;
    font-weight: 700;
    font-size: 0.83rem;
    color: #64748b;
    cursor: pointer;
    transition: all 0.18s ease;
    display: flex;
    align-items: center;
    gap: 5px;
}
.view-toggle button.active {
    background: #fff;
    color: #2563eb;
    box-shadow: 0 2px 8px rgba(0,0,0,0.06);
}

/* Barre de recherche unifiée */
.search-bar-row {
    display: flex;
    gap: 12px;
    align-items: center;
    flex-wrap: wrap;
}
.search-bar-row .input-icon-group { flex: 1; min-width: 200px; }
.search-bar-row select.form-select { width: 220px; flex-shrink: 0; }
</style>

<div class="page-wrapper">

    <!-- En-tête -->
    <div class="page-header-banner mb-4">
        <div class="header-main-info">
            <div class="breadcrumb-trail">
                <a href="dashboard.php?etablissement=<?= $etablissement_id ?>"><i class="fas fa-home me-1"></i> Tableau de bord</a>
                <span class="separator"><i class="fas fa-chevron-right"></i></span>
                <span>Registre des Élèves</span>
            </div>
            <h1 class="page-title"><i class="fas fa-address-book text-primary me-2"></i>Registre Officiel des Élèves</h1>
            <p class="page-desc">Effectif complet de <?= htmlspecialchars($etablissement['nom']) ?></p>
        </div>
        <div class="header-actions-group">
            <a href="ajouter_eleve.php?etablissement=<?= $etablissement_id ?>" class="btn btn-success" style="padding: 0.65rem 1.3rem; font-weight: 700;">
                <i class="fas fa-user-plus me-1"></i> Inscrire un Élève
            </a>
        </div>
    </div>

    <!-- 2 KPI Cards — Totaux GLOBAUX (fixes, non filtrés) -->
    <div class="stats-overview-grid mb-4" style="grid-template-columns: repeat(2, 1fr);">
        <div class="stat-executive-card">
            <div class="stat-icon-glow icon-blue"><i class="fas fa-users"></i></div>
            <div class="stat-content">
                <span class="stat-number text-primary"><?= number_format($global_total_eleves) ?></span>
                <span class="stat-title">Total Élèves Inscrits</span>
            </div>
        </div>
        <div class="stat-executive-card">
            <div class="stat-icon-glow icon-indigo"><i class="fas fa-chalkboard"></i></div>
            <div class="stat-content">
                <span class="stat-number"><?= number_format($global_total_classes) ?></span>
                <span class="stat-title">Classes Ouvertes</span>
            </div>
        </div>
    </div>

    <!-- Barre de recherche compacte & élégante -->
    <div style="background:#fff; border:1px solid var(--border); border-radius:16px; padding:12px 16px; box-shadow:var(--shadow-sm); display:flex; align-items:center; gap:10px; flex-wrap:wrap; margin-bottom:14px;">
        <form method="GET" action="tous_eleves.php" style="display:contents;">
            <input type="hidden" name="etablissement" value="<?= $etablissement_id ?>">

            <!-- Icône + champ de recherche -->
            <div class="input-icon-group" style="flex:1; min-width:200px;">
                <i class="fas fa-search"></i>
                <input type="text" id="liveSearch" name="recherche" class="form-input"
                       placeholder="Rechercher un élève (nom, prénom, téléphone)..."
                       value="<?= htmlspecialchars($recherche) ?>"
                       onkeyup="filterLive()">
            </div>

            <!-- Sélecteur de classe -->
            <div style="position:relative; flex-shrink:0;">
                <select name="classe_id" class="form-select" style="padding-left:36px; min-width:185px;" onchange="this.form.submit()">
                    <option value="">Toutes les classes</option>
                    <?php foreach($classes as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= $classe_id == $c['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($c['nom']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <i class="fas fa-chalkboard" style="position:absolute; left:12px; top:50%; transform:translateY(-50%); color:#64748b; font-size:0.82rem; pointer-events:none;"></i>
            </div>

            <!-- Bouton Effacer si filtre actif -->
            <?php if (!empty($recherche) || !empty($classe_id)): ?>
            <a href="tous_eleves.php?etablissement=<?= $etablissement_id ?>" class="btn btn-outline" style="border-radius:10px; font-weight:700; padding:0.55rem 0.9rem; flex-shrink:0;" title="Réinitialiser les filtres">
                <i class="fas fa-times"></i>
            </a>
            <?php endif; ?>

            <!-- Toggle vue -->
            <div class="view-toggle" style="flex-shrink:0; margin-left:4px;">
                <button type="button" class="active" id="btnGrid" onclick="switchView('grid')" title="Vue Cartes">
                    <i class="fas fa-th-large"></i>
                </button>
                <button type="button" id="btnTable" onclick="switchView('table')" title="Vue Tableau">
                    <i class="fas fa-list"></i>
                </button>
            </div>
        </form>
    </div>

    <!-- Bandeau de résultat dynamique + Bouton Promotion collective -->
    <div style="display:flex; align-items:center; justify-content:space-between; gap:10px; margin-bottom:16px; flex-wrap:wrap;">
        <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
            <span id="resultBadge" style="display:inline-flex; align-items:center; gap:7px; background:#eff6ff; border:1px solid #bfdbfe; color:#1d4ed8; font-size:0.82rem; font-weight:800; padding:5px 14px; border-radius:999px;">
                <i class="fas fa-users" style="font-size:0.78rem;"></i>
                <span id="displayCount"><?= $filtered_count ?></span> élève(s)
                <?php if (!empty($filtered_classe_nom)): ?>
                <span style="font-weight:600; color:#3b82f6;">· <?= htmlspecialchars($filtered_classe_nom) ?></span>
                <?php endif; ?>
            </span>
            <?php if (!empty($recherche) || !empty($classe_id)): ?>
            <span style="font-size:0.78rem; color:#94a3b8; font-weight:600;">Résultats filtrés — <a href="tous_eleves.php?etablissement=<?= $etablissement_id ?>" style="color:#2563eb; font-weight:700;">Voir tout</a></span>
            <?php endif; ?>
        </div>

        <?php if (!empty($classe_id) && $filtered_count > 0): ?>
        <!-- Bouton Promotion Collective (visible seulement si une classe est sélectionnée) -->
        <button type="button" onclick="openPromoModal(<?= $classe_id ?>, '<?= addslashes(htmlspecialchars($filtered_classe_nom)) ?>')" 
                style="display:inline-flex; align-items:center; gap:7px; background:linear-gradient(135deg,#7c3aed,#4f46e5); color:#fff; font-size:0.82rem; font-weight:800; padding:7px 16px; border-radius:999px; border:none; cursor:pointer; box-shadow:0 4px 12px rgba(124,58,237,0.25); transition:all 0.2s;" 
                title="Promouvoir tous les élèves de cette classe">
            <i class="fas fa-arrow-up"></i> Promouvoir la classe
        </button>
        <?php endif; ?>
    </div>

    <!-- ═══ VUE CARTES (3 colonnes) ═══ -->
    <div id="viewGrid" class="pupil-grid">
        <?php if (!empty($eleves)): ?>
            <?php foreach($eleves as $e):
                $initials = strtoupper(substr($e['nom'],0,1) . substr($e['prenom'],0,1));
            ?>
            <div class="pupil-card pupil-item"
                 data-name="<?= strtolower($e['nom'] . ' ' . $e['prenom']) ?>"
                 data-phone="<?= htmlspecialchars($e['tel_parent'] ?? '') ?>">

                <!-- Identité -->
                <div style="display:flex; align-items:center; gap:14px;">
                    <div class="pupil-avatar"><?= $initials ?></div>
                    <div>
                        <div style="font-weight:800; font-size:1.05rem; color:#0f172a; line-height:1.25;">
                            <?= htmlspecialchars($e['nom'] . ' ' . $e['prenom']) ?>
                        </div>
                        <span class="class-badge" style="margin-top:5px;">
                            <i class="fas fa-graduation-cap" style="font-size:0.68rem;"></i>
                            <?= htmlspecialchars($e['classe_nom']) ?>
                        </span>
                    </div>
                </div>

                <!-- Contact parent -->
                <div class="contact-box">
                    <div class="contact-label">Contact Parent / Tuteur</div>
                    <?php if (!empty($e['tel_parent'])): ?>
                        <a href="tel:<?= htmlspecialchars($e['tel_parent']) ?>" style="color:#0f172a; font-weight:700; text-decoration:none;">
                            <i class="fas fa-phone-alt" style="color:#059669; margin-right:6px;"></i><?= htmlspecialchars($e['tel_parent']) ?>
                        </a>
                    <?php else: ?>
                        <span style="color:#94a3b8; font-style:italic;">Non renseigné</span>
                    <?php endif; ?>
                </div>

                <!-- Actions -->
                <div class="pupil-actions">
                    <a href="classe_detail.php?classe_id=<?= $e['classe_id'] ?>&etablissement=<?= $etablissement_id ?>" class="btn-ghost">
                        <i class="fas fa-door-open" style="margin-right:4px; color:#2563eb;"></i> Classe
                    </a>
                    <button type="button" onclick="openTransferModal(<?= $e['id'] ?>, '<?= addslashes(htmlspecialchars($e['nom'].' '.$e['prenom'])) ?>', <?= $e['classe_id'] ?>)" 
                            class="btn-ghost" style="cursor:pointer; border:1px solid #e2e8f0;" title="Changer de classe">
                        <i class="fas fa-exchange-alt" style="color:#7c3aed; margin-right:4px;"></i> Affecter
                    </button>
                    <a href="paiements_eleve.php?eleve_id=<?= $e['id'] ?>&etablissement=<?= $etablissement_id ?>" class="btn btn-primary" style="border-radius:10px; font-size:0.82rem; padding:8px 4px;">
                        <i class="fas fa-id-card" style="margin-right:4px;"></i> Fiche
                    </a>
                </div>
            </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="empty-state-box" style="grid-column: 1/-1;">
                <div class="empty-icon"><i class="fas fa-search"></i></div>
                <h3>Aucun élève trouvé</h3>
                <p>Modifiez votre recherche ou réinitialisez les filtres.</p>
                <a href="tous_eleves.php?etablissement=<?= $etablissement_id ?>" class="btn btn-primary" style="margin-top:14px; font-weight:700;">
                    <i class="fas fa-undo me-1"></i> Réinitialiser
                </a>
            </div>
        <?php endif; ?>
    </div>

    <!-- ═══ VUE TABLEAU ═══ -->
    <div id="viewTable" class="table-container" style="display:none; box-shadow: var(--shadow-sm); border-radius: var(--radius-md);">
        <table class="custom-table responsive-table">
            <thead>
                <tr>
                    <th>N°</th>
                    <th>Nom &amp; Prénoms</th>
                    <th>Classe</th>
                    <th>Contact Parent</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php $i = 1; foreach($eleves as $e): ?>
                <tr class="pupil-item"
                    data-name="<?= strtolower($e['nom'] . ' ' . $e['prenom']) ?>"
                    data-phone="<?= htmlspecialchars($e['tel_parent'] ?? '') ?>">
                    <td class="fw-bold text-muted"><?= $i++ ?></td>
                    <td>
                        <strong style="font-size:0.98rem;"><?= htmlspecialchars($e['nom'] . ' ' . $e['prenom']) ?></strong>
                    </td>
                    <td>
                        <span class="class-badge"><?= htmlspecialchars($e['classe_nom']) ?></span>
                    </td>
                    <td>
                        <?php if (!empty($e['tel_parent'])): ?>
                            <a href="tel:<?= htmlspecialchars($e['tel_parent']) ?>" style="color:#0f172a; font-weight:700; text-decoration:none; font-size:0.88rem;">
                                <i class="fas fa-phone-alt" style="color:#059669; margin-right:5px;"></i><?= htmlspecialchars($e['tel_parent']) ?>
                            </a>
                        <?php else: ?>
                            <span style="color:#94a3b8;">—</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-end">
                        <div class="table-actions">
                            <a href="classe_detail.php?classe_id=<?= $e['classe_id'] ?>&etablissement=<?= $etablissement_id ?>" class="btn-action-icon primary" title="Voir la classe">
                                <i class="fas fa-door-open"></i>
                            </a>
                            <button type="button" class="btn-action-icon" style="background:#f5f3ff; color:#7c3aed; border:1px solid #e9d5ff;" title="Affecter à une autre classe"
                                    onclick="openTransferModal(<?= $e['id'] ?>, '<?= addslashes(htmlspecialchars($e['nom'].' '.$e['prenom'])) ?>', <?= $e['classe_id'] ?>)">
                                <i class="fas fa-exchange-alt"></i>
                            </button>
                            <a href="paiements_eleve.php?eleve_id=<?= $e['id'] ?>&etablissement=<?= $etablissement_id ?>" class="btn-action-icon success" title="Fiche de l'élève">
                                <i class="fas fa-id-card"></i>
                            </a>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

</div>

<!-- ═══════════════════════════════════════════
     MODALE : TRANSFÉRER UN ÉLÈVE
═══════════════════════════════════════════ -->
<div class="dg-modal-overlay" id="transferModal" role="dialog" aria-modal="true">
    <div class="dg-modal-box" style="max-width:460px;">
        <div class="dg-modal-icon-wrapper">
            <div class="dg-modal-icon" style="background:linear-gradient(135deg,#ede9fe,#ddd6fe); color:#7c3aed; box-shadow:0 6px 20px rgba(124,58,237,0.2);">
                <i class="fas fa-exchange-alt" style="font-size:1.8rem;"></i>
            </div>
        </div>
        <div class="dg-modal-body">
            <h3 class="dg-modal-title" style="color:#1e293b; font-size:1.2rem;">Affecter un Élève</h3>
            <p class="dg-modal-message" style="font-size:0.86rem; color:#64748b; margin-bottom:6px;">
                Choisissez la nouvelle classe pour <strong id="transferEleveName"></strong>.
            </p>
            <form method="POST" id="formTransfer">
                <input type="hidden" name="eleve_id" id="transferEleveId">
                <input type="hidden" name="etablissement" value="<?= $etablissement_id ?>">
                <div class="form-group mb-4 text-start">
                    <label class="form-label" style="font-weight:700; font-size:0.82rem;">Nouvelle Classe <span class="text-danger">*</span></label>
                    <div class="input-icon-group">
                        <i class="fas fa-graduation-cap"></i>
                        <select name="nouvelle_classe_id" class="form-input" id="transferClasseSelect" required>
                            <option value="">— Sélectionner une classe —</option>
                            <?php foreach($classes as $c): ?>
                            <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['nom']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div style="display:flex; gap:10px;">
                    <button type="button" onclick="closeTransferModal()" class="btn btn-outline" style="flex:1; border-radius:12px;">Annuler</button>
                    <button type="submit" name="transferer_eleve" class="btn btn-primary" style="flex:1; border-radius:12px; font-weight:700; background:linear-gradient(135deg,#7c3aed,#4f46e5);">
                        <i class="fas fa-check me-1"></i> Confirmer
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ═══════════════════════════════════════════
     MODALE : PROMOUVOIR TOUTE UNE CLASSE
═══════════════════════════════════════════ -->
<div class="dg-modal-overlay" id="promoModal" role="dialog" aria-modal="true">
    <div class="dg-modal-box" style="max-width:480px;">
        <div class="dg-modal-icon-wrapper">
            <div class="dg-modal-icon" style="background:linear-gradient(135deg,#fef9c3,#fde68a); color:#d97706; box-shadow:0 6px 20px rgba(217,119,6,0.2);">
                <i class="fas fa-arrow-up" style="font-size:1.8rem;"></i>
            </div>
        </div>
        <div class="dg-modal-body">
            <h3 class="dg-modal-title" style="color:#1e293b; font-size:1.2rem;">Promotion Collective</h3>
            <p class="dg-modal-message" style="font-size:0.86rem; color:#64748b; margin-bottom:6px;">
                Tous les élèves de <strong id="promoClassName"></strong> seront affectés à la classe sélectionnée.
            </p>
            <form method="POST" id="formPromo">
                <input type="hidden" name="classe_source_id" id="promoSourceId">
                <input type="hidden" name="etablissement" value="<?= $etablissement_id ?>">
                <div class="form-group mb-4 text-start">
                    <label class="form-label" style="font-weight:700; font-size:0.82rem;">Classe de Destination <span class="text-danger">*</span></label>
                    <div class="input-icon-group">
                        <i class="fas fa-graduation-cap"></i>
                        <select name="classe_dest_id" class="form-input" id="promoDestSelect" required>
                            <option value="">— Sélectionner la classe supérieure —</option>
                            <?php foreach($classes as $c): ?>
                            <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['nom']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div style="background:#fff7ed; border:1px solid #fed7aa; border-radius:12px; padding:10px 14px; margin-bottom:16px; font-size:0.8rem; color:#9a3412;">
                    <i class="fas fa-exclamation-triangle me-1"></i> <strong>Attention :</strong> Cette action déplace <strong>tous</strong> les élèves de la classe source. Elle est irréversible.
                </div>
                <div style="display:flex; gap:10px;">
                    <button type="button" onclick="closePromoModal()" class="btn btn-outline" style="flex:1; border-radius:12px;">Annuler</button>
                    <button type="submit" name="promouvoir_classe" class="btn btn-primary" style="flex:1; border-radius:12px; font-weight:700; background:linear-gradient(135deg,#d97706,#f59e0b); border:none;">
                        <i class="fas fa-arrow-up me-1"></i> Promouvoir
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ═══ FLASH SUCCÈS ═══ -->
<?php if ($flash_success): ?>
<div class="dg-modal-overlay is-open" id="flashSuccessModal" role="dialog">
    <div class="dg-modal-box" style="max-width:440px;">
        <div class="dg-modal-icon-wrapper">
            <div class="dg-modal-icon" style="background:linear-gradient(135deg,#dcfce7,#a7f3d0); color:#059669; box-shadow:0 6px 20px rgba(5,150,105,0.2);">
                <i class="fas fa-check-circle" style="font-size:2rem;"></i>
            </div>
        </div>
        <div class="dg-modal-body">
            <h3 class="dg-modal-title" style="color:#059669; font-size:1.2rem;">Opération Réussie !</h3>
            <p class="dg-modal-message" style="font-size:0.9rem; color:#475569; margin-bottom:20px;"><?= $flash_success ?></p>
        </div>
        <button class="btn btn-primary w-100" onclick="document.getElementById('flashSuccessModal').classList.remove('is-open'); document.body.style.overflow='';" style="border-radius:12px; font-weight:700;">
            <i class="fas fa-check me-1"></i> D'accord
        </button>
    </div>
</div>
<?php endif; ?>

<!-- ═══ FLASH ERREUR ═══ -->
<?php if ($flash_error): ?>
<div class="dg-modal-overlay is-open" id="flashErrorModal" role="dialog">
    <div class="dg-modal-box" style="max-width:440px;">
        <div class="dg-modal-icon-wrapper">
            <div class="dg-modal-icon" style="background:linear-gradient(135deg,#fee2e2,#fca5a5); color:#dc2626; box-shadow:0 6px 20px rgba(220,38,38,0.2);">
                <i class="fas fa-times-circle" style="font-size:2rem;"></i>
            </div>
        </div>
        <div class="dg-modal-body">
            <h3 class="dg-modal-title" style="color:#dc2626; font-size:1.2rem;">Erreur</h3>
            <p class="dg-modal-message" style="font-size:0.9rem; color:#475569; margin-bottom:20px;"><?= htmlspecialchars($flash_error) ?></p>
        </div>
        <button class="btn btn-outline w-100" onclick="document.getElementById('flashErrorModal').classList.remove('is-open'); document.body.style.overflow='';" style="border-radius:12px; font-weight:700;">
            Fermer
        </button>
    </div>
</div>
<?php endif; ?>

<script>
// ── Vues ──
function switchView(mode) {
    const grid = document.getElementById('viewGrid');
    const table = document.getElementById('viewTable');
    const bG = document.getElementById('btnGrid');
    const bT = document.getElementById('btnTable');
    if (mode === 'grid') {
        grid.style.display = 'grid'; table.style.display = 'none';
        bG.classList.add('active'); bT.classList.remove('active');
    } else {
        grid.style.display = 'none'; table.style.display = 'block';
        bT.classList.add('active'); bG.classList.remove('active');
    }
}

// ── Filtrage live ──
function filterLive() {
    const q = document.getElementById('liveSearch').value.toLowerCase().trim();
    let count = 0;
    document.querySelectorAll('#viewGrid .pupil-item').forEach(el => {
        const show = (el.dataset.name||'').includes(q) || (el.dataset.phone||'').includes(q);
        el.style.display = show ? '' : 'none';
        if (show) count++;
    });
    document.querySelectorAll('#viewTable .pupil-item').forEach(el => {
        const show = (el.dataset.name||'').includes(q) || (el.dataset.phone||'').includes(q);
        el.style.display = show ? '' : 'none';
    });
    document.getElementById('displayCount').textContent = count;
}

// ── Modale Transfert individuel ──
function openTransferModal(eleveId, eleveName, currentClasseId) {
    document.getElementById('transferEleveId').value = eleveId;
    document.getElementById('transferEleveName').textContent = eleveName;
    // Désactiver la classe actuelle
    const sel = document.getElementById('transferClasseSelect');
    Array.from(sel.options).forEach(o => {
        o.disabled = (parseInt(o.value) === parseInt(currentClasseId));
    });
    sel.value = '';
    document.getElementById('transferModal').classList.add('is-open');
    document.body.style.overflow = 'hidden';
}
function closeTransferModal() {
    document.getElementById('transferModal').classList.remove('is-open');
    document.body.style.overflow = '';
}

// ── Modale Promotion collective ──
function openPromoModal(classeId, classeNom) {
    document.getElementById('promoSourceId').value = classeId;
    document.getElementById('promoClassName').textContent = classeNom;
    const sel = document.getElementById('promoDestSelect');
    Array.from(sel.options).forEach(o => {
        o.disabled = (parseInt(o.value) === parseInt(classeId));
    });
    sel.value = '';
    document.getElementById('promoModal').classList.add('is-open');
    document.body.style.overflow = 'hidden';
}
function closePromoModal() {
    document.getElementById('promoModal').classList.remove('is-open');
    document.body.style.overflow = '';
}

// Auto-ouvrir flash modals
window.addEventListener('DOMContentLoaded', () => {
    ['flashSuccessModal','flashErrorModal'].forEach(id => {
        const m = document.getElementById(id);
        if (m) document.body.style.overflow = 'hidden';
    });
});
</script>

<?php include 'includes/footer.php'; ?>
