# savoirFaire
Gestion des employés et de leurs compétences

Petite application web en PHP / MySQL qui permet de consulter la liste des employés, la liste des compétences, et les compétences de chaque employé.

## Fonctionnalités

- **Accueil** (`index.php`) : deux cartes qui mènent aux pages Employés et Compétences.
- **Employés** (`employes.php`) : tableau de tous les employés (initiales, prénom et nom, matricule), avec un bouton « Compétences » par ligne.
- **Compétences d'un employé** (`employe.php`) : affiche les compétences de l'employé choisi (son matricule est envoyé en `POST` depuis la page Employés).
- **Compétences** (`competences.php`) : tableau de toutes les compétences (code, nom).

## Structure du projet

| Fichier | Rôle |
| --- | --- |
| `index.php` | Page d'accueil / menu |
| `employes.php` | Liste des employés |
| `employe.php` | Compétences d'un employé |
| `competences.php` | Liste des compétences |
| `utils.php` | Accès à la base : `connect()`, `disconnect()`, `query()` (PDO) |
| `fonctions.php` | Affichage : haut et bas de page communs (`afficherEntete()`, `afficherPied()`), tableaux et listes (`afficherEmployes()`, `afficherEmploye()`, `afficherCompetences()`), message de liste vide. Les valeurs venant de la base sont échappées avec `htmlspecialchars` |
| `style.css` | Mise en forme : barre de navigation, cartes, tableaux, boutons, adaptation aux petits écrans |
| `SimpleHandmade.otf` / `.ttf` | Police manuscrite des titres et du logo |

## Base de données

L'application se connecte à une base MySQL nommée `coursphp`. D'après les requêtes du code, elle utilise trois tables :

- `employes` (`matricule`, `nom`, `prenom`)
- `competences` (`codeC`, `nomC`)
- `avoir` (`matricule`, `codeC`) : table de liaison entre un employé et ses compétences

Le dépôt ne contient pas de script SQL. Voici un exemple de schéma compatible (les types sont à adapter) :

```sql
CREATE DATABASE coursphp CHARACTER SET utf8mb4;
USE coursphp;

CREATE TABLE employes (
  matricule VARCHAR(10) PRIMARY KEY,
  nom       VARCHAR(50) NOT NULL,
  prenom    VARCHAR(50) NOT NULL
);

CREATE TABLE competences (
  codeC VARCHAR(10) PRIMARY KEY,
  nomC  VARCHAR(100) NOT NULL
);

CREATE TABLE avoir (
  matricule VARCHAR(10),
  codeC     VARCHAR(10),
  PRIMARY KEY (matricule, codeC),
  FOREIGN KEY (matricule) REFERENCES employes(matricule),
  FOREIGN KEY (codeC) REFERENCES competences(codeC)
);
```

## Installation

1. Prérequis : PHP avec l'extension PDO MySQL, et un serveur MySQL/MariaDB (par exemple avec XAMPP, WAMP ou MAMP).
2. Créer la base `coursphp` et ses tables (voir ci-dessus), puis y ajouter des données.
3. Si besoin, modifier les paramètres de connexion dans `utils.php` (par défaut : serveur `localhost`, utilisateur `root`, mot de passe `root`).
4. Lancer l'application, par exemple avec le serveur intégré de PHP :

   ```bash
   php -S localhost:8000
   ```

5. Ouvrir <http://localhost:8000/index.php> dans un navigateur.

## Pistes d'amélioration

- Dans `employe.php`, le matricule est inséré directement dans la requête SQL : il faudrait utiliser un paramètre lié (`?` ou `:matricule`) pour se protéger réellement des injections SQL.
- La fonction `execute()` de `utils.php` n'est pas utilisée et ne reçoit pas `$connexion` ni `$sql` en paramètres.
- Les identifiants de connexion sont écrits en dur dans `utils.php`.

_Laureline_
