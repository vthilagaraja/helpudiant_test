<?php
// =====================================================================
// ControllerSalon : accueil et salons (vert, jaune, rouge).
// Remplace : accueil.php, salonVert.php, salonRouge.php, salonJaune.php,
//            creerSalonRouge.php, contrlCreerSalonRouge.php, rejoindreSalon.php,
//            contrlQuitterSalon.php, quitterSalon.php
// URL : index.php?controleur=salon&methode=accueil|afficher|creer|rejoindre|quitter|satisfait
// =====================================================================

class ControllerSalon extends Controller
{
    // Couleurs qu'un utilisateur a le droit de créer (le vert est créé par l'établissement)
    private const COULEURS_CREABLES = ['rouge', 'jaune'];

    // Pièces gagnées avec le bouton "Satisfait de la réponse"
    private const PIECES_SATISFAIT = 5;

    public function __construct(\Twig\Environment $twig, \Twig\Loader\FilesystemLoader $loader)
    {
        parent::__construct($twig, $loader);
    }

    // -----------------------------------------------------------------
    // ACCUEIL : liste des salons de l'utilisateur  (ex-accueil.php)
    // -----------------------------------------------------------------
    public function accueil(): void
    {
        // Réservé aux connectés
        exigerConnexion();

        // Salons dont l'utilisateur est membre
        $salonDao = new SalonDAO($this->getPdo());
        $salons = $salonDao->findByUtilisateur((int) $_SESSION['user_id']);

        $template = $this->getTwig()->load('accueil.html.twig');
        echo $template->render([
            'salons' => $salons,
            'menu'   => 'accueil',
        ]);
    }

    // -----------------------------------------------------------------
    // AFFICHER UN SALON (une seule méthode pour les 3 couleurs)
    // (ex-salonVert.php, salonRouge.php, salonJaune.php qui étaient presque identiques)
    // URL : index.php?controleur=salon&methode=afficher&id_salon=3
    // -----------------------------------------------------------------
    public function afficher(): void
    {
        exigerConnexion();

        // (int) : transforme en nombre ("3abc" -> 3, absent -> 0)
        $idSalon = (int) ($_GET['id_salon'] ?? 0);
        $idUser  = (int) $_SESSION['user_id'];

        $salonDao    = new SalonDAO($this->getPdo());
        $utiliserDao = new UtiliserDAO($this->getPdo());
        $messageDao  = new MessageDAO($this->getPdo());

        // Le salon doit exister ET l'utilisateur doit en être membre
        // (avant : n'importe qui pouvait lire n'importe quel salon en changeant l'id dans l'URL)
        $salon = $salonDao->find($idSalon);
        if ($salon === null || !$utiliserDao->estInscrit($idUser, $idSalon)) {
            $this->rediriger('salon', 'accueil');
        }

        $template = $this->getTwig()->load('salon.html.twig');
        echo $template->render([
            'salon'     => $salon,                                     // objet Salon (nom, couleur...)
            'couleur'   => strtolower($salon->getCouleur()),           // "vert", "jaune" ou "rouge"
            'messages'  => $messageDao->findBySalonAvecPseudo($idSalon), // messages + pseudo de l'auteur
            'salons'    => $salonDao->findByUtilisateur($idUser),      // pour la barre latérale
            'id_user'   => $idUser,                                    // pour colorer "mes" messages
            'jetonCsrf' => csrfToken('csrf_salon'),                    // jeton des formulaires du salon
        ]);
    }

    // -----------------------------------------------------------------
    // CRÉER UN SALON ROUGE OU JAUNE  (ex-creerSalonRouge.php + contrlCreerSalonRouge.php)
    // GET  : affiche le formulaire  -> index.php?controleur=salon&methode=creer&couleur=rouge
    // POST : crée le salon puis redirige dedans
    // -----------------------------------------------------------------
    public function creer(): void
    {
        exigerConnexion();

        // Couleur demandée ; si elle n'est pas autorisée -> rouge par défaut
        $couleur = strtolower($_POST['couleur'] ?? $_GET['couleur'] ?? 'rouge');
        if (!in_array($couleur, self::COULEURS_CREABLES, true)) {
            $couleur = 'rouge';
        }

        $erreur   = null;
        $question = '';

        if ($this->estPost()) {
            $question = trim($_POST['question'] ?? '');

            if (!csrfValide('csrf_creer_salon')) {
                $erreur = 'Session expirée, veuillez réessayer.';
            } elseif ($question === '' || mb_strlen($question) > 255) {
                // 255 = à adapter à la taille de la colonne nom_salon
                $erreur = 'La question doit faire entre 1 et 255 caractères.';
            } else {
                $salonDao = new SalonDAO($this->getPdo());
                // L'établissement est en session depuis le login (avant : une requête SQL en plus)
                $idNouveauSalon = $salonDao->creerAvecCreateur(
                    $question,
                    $couleur,
                    (int) $_SESSION['id_etablissement'],
                    (int) $_SESSION['user_id']
                );
                // On va directement dans le nouveau salon
                $this->rediriger('salon', 'afficher', ['id_salon' => $idNouveauSalon]);
            }
        }

        $template = $this->getTwig()->load('formulaire_creation_salon.html.twig');
        echo $template->render([
            'couleur'   => $couleur,
            'question'  => $question,
            'erreur'    => $erreur,
            'jetonCsrf' => csrfToken('csrf_creer_salon'),
        ]);
    }

    // -----------------------------------------------------------------
    // REJOINDRE UN SALON  (ex-rejoindreSalon.php)
    // URL : index.php?controleur=salon&methode=rejoindre&id_salon=5
    // -----------------------------------------------------------------
    public function rejoindre(): void
    {
        exigerConnexion();

        // Accepte l'id en GET (lien) ou en POST (bouton)
        $idSalon = (int) ($_GET['id_salon'] ?? $_POST['id_salon'] ?? 0);
        $idUser  = (int) $_SESSION['user_id'];

        $salonDao = new SalonDAO($this->getPdo());
        $salon = $salonDao->find($idSalon);

        // Refus si : salon inexistant, salon vert (on y est déjà), ou salon d'un autre établissement
        if ($salon === null
            || strtolower($salon->getCouleur()) === 'vert'
            || (int) $salon->getIdEtablissement() !== (int) ($_SESSION['id_etablissement'] ?? 0)) {
            $this->rediriger('salon', 'accueil');
        }

        // Inscription (la méthode ne fait rien si on est déjà membre)
        $utiliserDao = new UtiliserDAO($this->getPdo());
        $utiliserDao->rejoindreSalon($idUser, $idSalon);

        // Redirection vers le salon rejoint
        $this->rediriger('salon', 'afficher', ['id_salon' => $idSalon]);
    }

    // -----------------------------------------------------------------
    // QUITTER UN SALON  (ex-contrlQuitterSalon.php + quitterSalon.php)
    // Formulaire POST : templates/popUpConfirmationQuitterSalon.html.twig
    // -----------------------------------------------------------------
    public function quitter(): void
    {
        exigerConnexion();

        // Uniquement par le formulaire, avec un jeton valide
        if (!$this->estPost() || !csrfValide('csrf_salon')) {
            $this->rediriger('salon', 'accueil');
        }

        $idSalon = (int) ($_POST['id_salon'] ?? 0);
        $idUser  = (int) $_SESSION['user_id'];

        $salonDao    = new SalonDAO($this->getPdo());
        $utiliserDao = new UtiliserDAO($this->getPdo());

        // 1. Le salon doit exister
        $salon = $salonDao->find($idSalon);
        if ($salon === null) {
            $this->rediriger('salon', 'accueil');
        }

        // 2. Interdit de quitter le salon vert
        // (avant : on testait $salon['couleur'] alors que la colonne est couleur_salon -> test jamais vrai)
        if (strtolower($salon->getCouleur()) === 'vert') {
            $this->rediriger('salon', 'afficher', ['id_salon' => $idSalon]);
        }

        // 3. Il faut être membre pour quitter
        if (!$utiliserDao->estInscrit($idUser, $idSalon)) {
            $this->rediriger('salon', 'accueil');
        }

        // Tout est bon : suppression du lien dans UTILISER
        $utiliserDao->quitter($idUser, $idSalon);

        // Retour à l'accueil
        $this->rediriger('salon', 'accueil');
    }

    // -----------------------------------------------------------------
    // "SATISFAIT DE LA RÉPONSE"  (ex-haut de salonVert.php)
    // -----------------------------------------------------------------
    public function satisfait(): void
    {
        exigerConnexion();

        if (!$this->estPost() || !csrfValide('csrf_salon')) {
            $this->rediriger('salon', 'accueil');
        }

        $idSalon = (int) ($_POST['id_salon'] ?? 0);
        $idUser  = (int) $_SESSION['user_id'];

        // Il faut être membre du salon pour valider la réponse
        $utiliserDao = new UtiliserDAO($this->getPdo());
        if (!$utiliserDao->estInscrit($idUser, $idSalon)) {
            $this->rediriger('salon', 'accueil');
        }

        // Comportement de votre code d'origine : +5 pièces pour l'utilisateur qui clique.
        // TODO à discuter en équipe : normalement on récompense celui qui a AIDÉ, pas celui qui clique
        // (sinon on peut cliquer à l'infini pour gagner des pièces).
        $utilisateurDao = new UtilisateurDao($this->getPdo());
        $utilisateurDao->ajouterPieces($idUser, self::PIECES_SATISFAIT);

        // Mise à jour du solde affiché dans l'en-tête
        $_SESSION['solde_pieces'] = $utilisateurDao->getSolde($idUser);

        // Retour au salon vert comme avant (ou à l'accueil s'il n'y en a pas)
        if (!empty($_SESSION['id_salon_vert'])) {
            $this->rediriger('salon', 'afficher', ['id_salon' => $_SESSION['id_salon_vert']]);
        }
        $this->rediriger('salon', 'accueil');
    }
}
