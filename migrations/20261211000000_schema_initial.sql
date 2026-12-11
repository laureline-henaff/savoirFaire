-- Migration : schéma initial de savoirFaire
--
-- Tables utilisées par l'application : employes, competences et avoir
-- (liaison employé ↔ compétence).
-- « IF NOT EXISTS » permet d'adopter les migrations sur une base `coursphp`
-- qui existe déjà : les tables présentes sont conservées telles quelles,
-- la migration est simplement enregistrée comme appliquée.
-- Le jeu de caractères n'est pas imposé : les tables héritent de celui de la
-- base (utf8mb4 quand c'est migrate.php qui la crée), ce qui évite les
-- conflits de clés étrangères avec des tables existantes.

CREATE TABLE IF NOT EXISTS employes (
  matricule VARCHAR(10) NOT NULL,
  nom       VARCHAR(50) NOT NULL,
  prenom    VARCHAR(50) NOT NULL,
  PRIMARY KEY (matricule)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS competences (
  codeC VARCHAR(10)  NOT NULL,
  nomC  VARCHAR(100) NOT NULL,
  PRIMARY KEY (codeC)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS avoir (
  matricule VARCHAR(10) NOT NULL,
  codeC     VARCHAR(10) NOT NULL,
  PRIMARY KEY (matricule, codeC),
  CONSTRAINT fk_avoir_employe    FOREIGN KEY (matricule) REFERENCES employes (matricule),
  CONSTRAINT fk_avoir_competence FOREIGN KEY (codeC)     REFERENCES competences (codeC)
) ENGINE=InnoDB;
