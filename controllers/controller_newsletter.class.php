<?php
// =====================================================================
// ControllerNewsletter : abonnement newsletter + politique de confidentialité.
// Remplace : newsletter.php, politique_cu.php
// URL : index.php?controleur=newsletter&methode=gerer | politique
// =====================================================================

class ControllerNewsletter extends Controller
{
    public function __construct(\Twig\Environment $twig, \Twig\Loader\FilesystemLoader $loader)
    {
        parent::__construct($twig, $loader);
    }

    // Gérer son abonnement  (ex-newsletter.php)
    public function gerer(): void
    {
        exigerConnexion();

        $utilisateurDao = new UtilisateurDao($this->getPdo());
        $idUtilisateur  = (int) $_SESSION['user_id'];
        $utilisateur    = $utilisateurDao->trouverParId($idUtilisateur);

        // Compte supprimé entre-temps : on renvoie à la connexion
        if (!$utilisateur) {
            $this->rediriger('utilisateur', 'login');
        }

        $messageSucces = null;
        $erreurs       = [];

        if ($this->estPost()) {
            if (!csrfValide('csrf_newsletter')) {
                $erreurs[] = 'Session expirée, veuillez réessayer.';
            } elseif (($_POST['action'] ?? '') === 'desinscrire') {
                // Bouton "Me désinscrire" : retrait du consentement
                $utilisateurDao->majNewsletter($idUtilisateur, false);
                $messageSucces = 'Vous êtes désinscrit(e) de la newsletter et votre consentement a été supprimé.';
            } elseif (empty($_POST['consentement'])) {
                // Inscription sans cocher la case : refusée (le RGPD exige un consentement actif)
                $erreurs[] = 'Vous devez cocher la case pour recevoir la newsletter.';
            } else {
                $utilisateurDao->majNewsletter($idUtilisateur, true);
                $messageSucces = 'Inscription enregistrée. Merci !';
            }
            // On relit le compte pour afficher l'état à jour
            $utilisateur = $utilisateurDao->trouverParId($idUtilisateur);
        }

        $template = $this->getTwig()->load('newsletter.html.twig');
        echo $template->render([
            'adresseMailUtilisateur' => $utilisateur['mail'],
            'estInscrit'             => !empty($utilisateur['newsletter']),
            'dateInscription'        => $utilisateur['date_newsletter'] ?? null,
            'jetonCsrf'              => csrfToken('csrf_newsletter'),
            'messageSucces'          => $messageSucces,
            'erreurs'                => $erreurs,
        ]);
    }

    // Politique de confidentialité  (ex-politique_cu.php) : accessible sans connexion
    public function politique(): void
    {
        $template = $this->getTwig()->load('politique_cu.html.twig');
        echo $template->render([
            'version' => Newsletter::VERSION_POLITIQUE, // date de la dernière mise à jour
        ]);
    }
}
