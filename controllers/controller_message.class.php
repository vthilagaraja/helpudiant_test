<?php
// =====================================================================
// ControllerMessage : envoi d'un message dans un salon.
// Remplace : envoyerUnMessage.php
// URL (formulaire POST) : index.php?controleur=message&methode=envoyer
// =====================================================================

class ControllerMessage extends Controller
{
    // Longueur maximale d'un message (à adapter à la colonne "contenu")
    private const LONGUEUR_MAX = 1000;

    public function __construct(\Twig\Environment $twig, \Twig\Loader\FilesystemLoader $loader)
    {
        parent::__construct($twig, $loader);
    }

    public function envoyer(): void
    {
        exigerConnexion();

        // Uniquement en POST avec le jeton CSRF du salon
        if (!$this->estPost() || !csrfValide('csrf_salon')) {
            $this->rediriger('salon', 'accueil');
        }

        // Le salon vient du formulaire (champ caché) et plus de $_SESSION['id_salon']
        // -> plus de mélange quand on a plusieurs onglets ouverts sur des salons différents
        $idSalon = (int) ($_POST['id_salon'] ?? 0);
        $idUser  = (int) $_SESSION['user_id'];
        $contenu = trim($_POST['contenuMessage'] ?? '');

        // On ne peut écrire que dans un salon dont on est membre
        $utiliserDao = new UtiliserDAO($this->getPdo());
        if (!$utiliserDao->estInscrit($idUser, $idSalon)) {
            $this->rediriger('salon', 'accueil');
        }

        // Message non vide et pas trop long : on l'enregistre
        if ($contenu !== '' && mb_strlen($contenu) <= self::LONGUEUR_MAX) {
            $messageDao = new MessageDAO($this->getPdo());
            $messageDao->creer($idUser, $idSalon, $contenu);
        }

        // Retour dans le salon (une seule redirection au lieu des 3 if Rouge/Jaune/Vert)
        $this->rediriger('salon', 'afficher', ['id_salon' => $idSalon]);
    }
}
