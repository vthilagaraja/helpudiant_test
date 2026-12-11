<?php
// =====================================================================
// ControllerSignalement : signaler un message et modérer.
// Remplace : signaler.php, signalements.php, signalement.php, traiter_signalement.php,
//            config/pdo_signalement.php
// URL : index.php?controleur=signalement&methode=signaler|lister|afficher|traiter
// =====================================================================

class ControllerSignalement extends Controller
{
    // Rôles autorisés à voir et traiter les signalements
    // (avant : on testait $_SESSION['auth'] qui n'était jamais rempli -> pages inaccessibles)
    private const ROLES_MODERATEURS = ['personnel_administratif', 'enseignant', 'administration'];

    public function __construct(\Twig\Environment $twig, \Twig\Loader\FilesystemLoader $loader)
    {
        parent::__construct($twig, $loader);
    }

    // -----------------------------------------------------------------
    // SIGNALER UN MESSAGE  (ex-signaler.php)
    // URL : index.php?controleur=signalement&methode=signaler&id_message=12
    // -----------------------------------------------------------------
    public function signaler(): void
    {
        // N'importe quel utilisateur connecté peut signaler
        // (avant : on testait $_SESSION['id_utilisateur'] au lieu de 'user_id')
        exigerConnexion();

        $idMessage = (int) ($_GET['id_message'] ?? 0);
        $idUser    = (int) $_SESSION['user_id'];

        $messageDao = new MessageDAO($this->getPdo());
        $message = $messageDao->find($idMessage);

        // On doit être membre du salon du message (sinon on pourrait signaler des messages qu'on ne voit pas)
        $utiliserDao = new UtiliserDAO($this->getPdo());
        if ($message === null || !$utiliserDao->estInscrit($idUser, (int) $message->getSalon())) {
            $template = $this->getTwig()->load('signalement/signaler.html.twig');
            echo $template->render(['message' => null, 'erreur' => 'Message introuvable.']);
            return;
        }

        $erreur  = null;
        $contenu = '';

        if ($this->estPost()) {
            // Justification limitée à 255 caractères
            $contenu = mb_substr(trim($_POST['contenu_du_signalement'] ?? ''), 0, 255);

            if (!csrfValide('csrf_signaler')) {
                $erreur = 'Session expirée, veuillez réessayer.';
            } elseif ($contenu === '') {
                $erreur = 'Veuillez justifier votre signalement.';
            } else {
                $signalementDao = new SignalementDAO($this->getPdo());
                $signalementDao->creer($idUser, (int) $message->getExpediteur(), $idMessage, $contenu);
                // Retour dans le salon du message
                $this->rediriger('salon', 'afficher', ['id_salon' => $message->getSalon()]);
            }
        }

        $template = $this->getTwig()->load('signalement/signaler.html.twig');
        echo $template->render([
            'message'   => $message,   // objet Message (id, contenu...)
            'contenu'   => $contenu,
            'erreur'    => $erreur,
            'jetonCsrf' => csrfToken('csrf_signaler'),
        ]);
    }

    // -----------------------------------------------------------------
    // LISTE DES SIGNALEMENTS  (ex-signalements.php)
    // -----------------------------------------------------------------
    public function lister(): void
    {
        // Réservé aux modérateurs
        exigerRole(self::ROLES_MODERATEURS);

        $signalementDao = new SignalementDAO($this->getPdo());

        $template = $this->getTwig()->load('signalement/signalements.html.twig');
        echo $template->render([
            'signalements' => $signalementDao->findAllAvecDetails(),
            'menu'         => 'signalements',
        ]);
    }

    // -----------------------------------------------------------------
    // DÉTAIL D'UN SIGNALEMENT  (ex-signalement.php)
    // -----------------------------------------------------------------
    public function afficher(): void
    {
        exigerRole(self::ROLES_MODERATEURS);

        $signalementDao = new SignalementDAO($this->getPdo());
        $signalement = $signalementDao->findAvecMessage((int) ($_GET['id'] ?? 0));

        $template = $this->getTwig()->load('signalement/signalement.html.twig');
        echo $template->render([
            'signalement' => $signalement,
            'erreur'      => $signalement === null ? 'Signalement introuvable.' : null,
        ]);
    }

    // -----------------------------------------------------------------
    // TRAITER = afficher le contexte puis bannir le message  (ex-traiter_signalement.php)
    // GET  : affiche la conversation autour du message
    // POST : supprime le message et ses signalements
    // -----------------------------------------------------------------
    public function traiter(): void
    {
        exigerRole(self::ROLES_MODERATEURS);

        $signalementDao = new SignalementDAO($this->getPdo());
        $signalement = $signalementDao->findAvecMessage((int) ($_GET['id'] ?? 0));

        if ($signalement === null) {
            $template = $this->getTwig()->load('signalement/traiter_signalement.html.twig');
            echo $template->render(['erreur' => 'Signalement introuvable.']);
            return;
        }

        // Bouton "Bannir le message" (avec jeton CSRF, absent avant)
        if ($this->estPost() && csrfValide('csrf_traiter')) {
            $signalementDao->bannirMessage((int) $signalement['id_message']);
            $this->rediriger('signalement', 'lister');
        }

        $template = $this->getTwig()->load('signalement/traiter_signalement.html.twig');
        echo $template->render([
            'signalement'  => $signalement,
            'conversation' => $signalementDao->conversationAvant((int) $signalement['salon'], (int) $signalement['id_message']),
            'jetonCsrf'    => csrfToken('csrf_traiter'),
        ]);
    }
}
