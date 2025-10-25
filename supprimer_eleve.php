<?php
include 'includes/config.php';

// Vérifier les paramètres
$eleve_id = $_GET['eleve_id'] ?? null;
$etablissement_id = $_GET['etablissement'] ?? null;

if (!$eleve_id || !$etablissement_id) {
    header('Location: index.php');
    exit;
}

// Récupérer les infos de l'élève pour redirection
$stmt = $pdo->prepare("
    SELECT el.classe_id 
    FROM eleves el
    JOIN classes c ON el.classe_id = c.id
    WHERE el.id = ? AND c.etablissement_id = ?
");
$stmt->execute([$eleve_id, $etablissement_id]);
$eleve = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$eleve) {
    header('Location: index.php');
    exit;
}

// Vérifier s'il y a des paiements associés
$stmt = $pdo->prepare("SELECT COUNT(*) as nb_paiements FROM paiements WHERE eleve_id = ?");
$stmt->execute([$eleve_id]);
$has_paiements = $stmt->fetch(PDO::FETCH_ASSOC)['nb_paiements'] > 0;

if ($has_paiements) {
    // Si l'élève a des paiements, on ne peut pas le supprimer directement
    header('Location: classe_detail.php?classe_id=' . $eleve['classe_id'] . '&etablissement=' . $etablissement_id . '&error=Impossible de supprimer un élève avec des paiements associés');
    exit;
}

// Supprimer l'élève
try {
    $stmt = $pdo->prepare("DELETE FROM eleves WHERE id = ?");
    $stmt->execute([$eleve_id]);
    
    header('Location: classe_detail.php?classe_id=' . $eleve['classe_id'] . '&etablissement=' . $etablissement_id . '&success=Élève supprimé avec succès');
    exit;
    
} catch (Exception $e) {
    header('Location: classe_detail.php?classe_id=' . $eleve['classe_id'] . '&etablissement=' . $etablissement_id . '&error=Erreur lors de la suppression');
    exit;
}