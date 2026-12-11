<?php
// =====================================================================
// ControllerMagasin : boutique de cosmétiques.
// Remplace : magasin.php, article.php
// URL : index.php?controleur=magasin&methode=lister | afficher&id=3
// =====================================================================

class ControllerMagasin extends Controller
{
    public function __construct(\Twig\Environment $twig, \Twig\Loader\FilesystemLoader $loader)
    {
        parent::__construct($twig, $loader);
    }

    // Liste des articles  (ex-magasin.php, qui recréait son propre PDO)
    public function lister(): void
    {
        exigerConnexion();

        $cosmetiqueDao = new CosmetiqueDAO($this->getPdo());

        $template = $this->getTwig()->load('magasin.html.twig');
        echo $template->render([
            'articles' => $cosmetiqueDao->findAllAvecCategorie(), // id, nom, prix, categorie
            'menu'     => 'magasin',
        ]);
    }

    // Fiche d'un article  (ex-article.php, qui n'envoyait aucune donnée au template)
    public function afficher(): void
    {
        exigerConnexion();

        $cosmetiqueDao = new CosmetiqueDAO($this->getPdo());
        // Article demandé, ou null s'il n'existe pas
        $article = $cosmetiqueDao->find((int) ($_GET['id'] ?? 0));

        // Article inexistant : retour au magasin
        if ($article === null) {
            $this->rediriger('magasin', 'lister');
        }

        $template = $this->getTwig()->load('article.html.twig');
        echo $template->render([
            'article' => $article, // objet Cosmetique
            'menu'    => 'magasin',
        ]);
    }
}
