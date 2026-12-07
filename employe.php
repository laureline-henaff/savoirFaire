<?php
  include_once("fonctions.php");
  afficherEntete("Employé", "employes");
?>
      <p><a class="btn btn-ghost btn-sm" href="employes.php"><?php echo icone('retour'); ?> Retour aux employés</a></p>
      <?php
        if(isset($_POST['matricule'])){
          $matricule = $_POST['matricule'];

          echo '<div class="page-header"><div>';
          echo '<span class="eyebrow">Employé <span class="code">'.e($matricule).'</span></span>';
          echo '<h1 class="page-title">Ses compétences</h1>';
          echo '</div></div>';

          // Connexion
          include_once("utils.php");
          $connexion = connect();

          if($connexion){
            // Faire la requête SQL
            $sql = 'SELECT competences.codeC, nomC FROM avoir, competences
            WHERE avoir.matricule = "'.$matricule.'" AND avoir.codeC = competences.codeC;';

            // Executer la requête
            $emp = query($connexion, $sql);

            // Afficher le résultat
            echo '<div class="card"><div class="card-header">';
            echo '<h2 class="card-title">Compétences de l\'employé</h2>';
            echo '<span class="count">'.count($emp ? $emp : array()).'</span>';
            echo '</div>';
            if($emp){
              echo '<div class="card-body">';
              afficherEmploye($emp);
              echo '</div>';
            }
            else{
              afficherVide("Aucune compétence", "Cet employé n'a pas encore de compétence enregistrée.");
            }
            echo '</div>';

            // Déconnexion
            disconnect($connexion);
          }
        }
        else{
          afficherVide("Aucun employé choisi", "Choisissez un employé dans la liste pour voir ses compétences.");
        }
      ?>
<?php afficherPied(); ?>
