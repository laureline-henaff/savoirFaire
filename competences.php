<?php
  include_once("fonctions.php");
  afficherEntete("Compétences", "competences");
?>
      <div class="page-header">
        <div>
          <span class="eyebrow">Référentiel</span>
          <h1 class="page-title">Toutes les compétences</h1>
          <p class="page-subtitle">Les savoir-faire présents dans l'entreprise.</p>
        </div>
      </div>

      <div class="card">
      <?php
        // connexion
        include_once("utils.php");
        $connexion = connect();

        if($connexion){
          // Faire la requête SQL
          $sql = "SELECT codeC, nomC FROM competences;";

          // Interroger la BDD
          $competences = query($connexion, $sql);

          // Afficher le résultat
          if($competences){
            afficherCompetences($competences);
          }
          else{
            afficherVide("Aucune compétence", "La table des compétences est vide pour le moment.");
          }
          // Déconnexion
          disconnect($connexion);
        }
      ?>
      </div>
<?php afficherPied(); ?>
