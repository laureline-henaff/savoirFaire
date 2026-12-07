<?php
  include_once("fonctions.php");
  afficherEntete("Employés", "employes");
?>
      <div class="page-header">
        <div>
          <span class="eyebrow">Annuaire</span>
          <h1 class="page-title">Les employés</h1>
          <p class="page-subtitle">Choisissez un employé pour voir ses compétences.</p>
        </div>
      </div>

      <div class="card">
      <?php
        // connexion
        include_once("utils.php");
        $connexion = connect();

        if($connexion){
          // Faire la requête SQL
          $sql = "select matricule, nom, prenom FROM employes;";

          // Interroger la BDD
          $employes = query($connexion, $sql);

          // Afficher le résultat
          if($employes){
            afficherEmployes($employes);
          }
          else{
            afficherVide("Aucun employé", "La table des employés est vide pour le moment.");
          }
        }
        // Déconnexion
        disconnect($connexion);
      ?>
      </div>
<?php afficherPied(); ?>
