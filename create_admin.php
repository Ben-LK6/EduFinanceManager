<?php
// Script pour créer la table admin et le premier utilisateur
// À exécuter UNE SEULE FOIS puis supprimer ce fichier

include 'includes/config.php';

try {
    // Créer la table admins
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS admins (
            id INT PRIMARY KEY AUTO_INCREMENT,
            username VARCHAR(50) UNIQUE NOT NULL,
            password VARCHAR(255) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");
    
    // Créer le premier admin (admin/admin123)
    $username = 'admin';
    $password = password_hash('admin123', PASSWORD_DEFAULT);
    
    $stmt = $pdo->prepare("INSERT IGNORE INTO admins (username, password) VALUES (?, ?)");
    $stmt->execute([$username, $password]);
    
    echo "✅ Table 'admins' créée avec succès !<br>";
    echo "✅ Utilisateur admin créé :<br>";
    echo "👤 Nom d'utilisateur : <strong>admin</strong><br>";
    echo "🔑 Mot de passe : <strong>admin123</strong><br><br>";
    echo "⚠️ <strong>IMPORTANT :</strong> Supprimez ce fichier après utilisation !<br>";
    echo "<a href='login.php'>🔐 Aller à la page de connexion</a>";
    
} catch (Exception $e) {
    echo "❌ Erreur : " . $e->getMessage();
}
?>