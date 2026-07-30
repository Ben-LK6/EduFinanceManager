USE systeme_gestion_scolaire;

CREATE TABLE IF NOT EXISTS etablissements (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nom VARCHAR(100) NOT NULL,
    type ENUM('complexe', 'college') NOT NULL,
    couleur VARCHAR(20) DEFAULT 'primary',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS classes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    etablissement_id INT NOT NULL,
    nom VARCHAR(50) NOT NULL,
    niveau ENUM('primaire', 'college') DEFAULT 'primaire',
    frais_scolaires DECIMAL(10,2) NOT NULL DEFAULT 0,
    couleur_classe VARCHAR(20) DEFAULT 'primary',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (etablissement_id) REFERENCES etablissements(id)
);

CREATE TABLE IF NOT EXISTS eleves (
    id INT PRIMARY KEY AUTO_INCREMENT,
    classe_id INT NOT NULL,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    date_naissance DATE,
    tel_parent VARCHAR(20),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (classe_id) REFERENCES classes(id)
);

CREATE TABLE IF NOT EXISTS paiements (
    id INT PRIMARY KEY AUTO_INCREMENT,
    eleve_id INT NOT NULL,
    montant_paye DECIMAL(10,2) NOT NULL,
    date_paiement DATE NOT NULL,
    mois_couvert VARCHAR(50),
    mode_paiement VARCHAR(30) DEFAULT 'espèces',
    numero_quittance VARCHAR(30) UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (eleve_id) REFERENCES eleves(id)
);

-- Données de base : les 2 établissements AKWAABA
INSERT INTO etablissements (nom, type, couleur) VALUES
('Complexe Scolaire AKWAABA', 'complexe', 'primary'),
('Collège Privé AKWAABA', 'college', 'success');

-- Classes du Complexe Scolaire (primaire)
INSERT INTO classes (etablissement_id, nom, niveau, frais_scolaires, couleur_classe) VALUES
(1, 'CI', 'primaire', 85000, 'primary'),
(1, 'CP', 'primaire', 85000, 'primary'),
(1, 'CE1', 'primaire', 90000, 'info'),
(1, 'CE2', 'primaire', 90000, 'info'),
(1, 'CM1', 'primaire', 95000, 'warning'),
(1, 'CM2', 'primaire', 95000, 'warning');

-- Classes du Collège
INSERT INTO classes (etablissement_id, nom, niveau, frais_scolaires, couleur_classe) VALUES
(2, '6ème', 'college', 120000, 'primary'),
(2, '5ème', 'college', 120000, 'info'),
(2, '4ème', 'college', 130000, 'warning'),
(2, '3ème', 'college', 130000, 'success');
