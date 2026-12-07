<?php
  include_once("fonctions.php");
  afficherEntete("Accueil");
?>
      <section class="hero">
        <span class="eyebrow">Bienvenue</span>
        <h1 class="page-title">Qui sait faire quoi ?</h1>
        <p class="page-subtitle">Retrouvez les employés de l'entreprise et les compétences de chacun.</p>
      </section>

      <div class="tiles">
        <a class="tile" href="employes.php">
          <span class="tile-icon"><?php echo icone('employes'); ?></span>
          <span class="tile-title">Employés</span>
          <span class="tile-text">La liste de tous les employés, et pour chacun ses compétences.</span>
          <span class="tile-link">Voir les employés →</span>
        </a>
        <a class="tile" href="competences.php">
          <span class="tile-icon"><?php echo icone('competences'); ?></span>
          <span class="tile-title">Compétences</span>
          <span class="tile-text">Toutes les compétences connues dans l'entreprise, avec leur code.</span>
          <span class="tile-link">Voir les compétences →</span>
        </a>
      </div>
<?php afficherPied(); ?>
