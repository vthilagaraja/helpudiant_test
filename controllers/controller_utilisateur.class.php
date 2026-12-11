<?php
// =====================================================================
// ControllerUtilisateur : tout ce qui concerne le compte.
// Remplace : login.php, inscription.php, logout.php, profil.php,
//            recuperation.php, reinitialiser_mdp.php
// URL : index.php?controleur=utilisateur&methode=login (ou inscription, logout, profil, recuperation, reinitialiser)
// =====================================================================

class ControllerUtilisateur extends Controller
{
    // Clé secrète qui signe les liens de réinitialisation
    // (avant : un define() recopié dans 2 fichiers ; maintenant un seul endroit)
    private const CLE_SECRETE_RESET = 'HELPudiant_D04_Secret_2026!#';

    // Texte affiché sur le profil pour chaque valeur de la colonne "role"
    private const LIBELLES_ROLES = [
        'etudiant'                => 'Étudiant(e)',
        'personnel_administratif' => 'Personnel administratif',
        'enseignant'              => 'Enseignant(e)',
        'administration'          => 'Administration',
    ];

    public function __construct(\Twig\Environment $twig, \Twig\Loader\FilesystemLoader $loader)
    {
        // Appelle le constructeur de Controller (PDO, Twig, GET, POST)
        parent::__construct($twig, $loader);
    }

    // -----------------------------------------------------------------
    // CONNEXION  (ex-login.php)
    // -----------------------------------------------------------------
    public function login(): void
    {
        // Déjà connecté : pas besoin du formulaire
        if (estConnecte()) {
            $this->rediriger('salon', 'accueil');
        }

        // Les DAO dont on a besoin, tous avec la même connexion
        $utilisateurDao = new UtilisateurDao($this->getPdo());
        $salonDao       = new SalonDAO($this->getPdo());
        $utiliserDao    = new UtiliserDAO($this->getPdo());

        // Liste des erreurs à afficher
        $erreurs = [];
        // Message "flash" laissé par une autre page (ex : "Inscription réussie")
        $messageSucces = $_SESSION['flash'] ?? null;
        // Un message flash ne s'affiche qu'une fois
        unset($_SESSION['flash']);

        // Le formulaire a été envoyé
        if ($this->estPost()) {
            // Compteur d'essais ratés et date de fin de blocage (anti force brute)
            $_SESSION['tentatives']     = $_SESSION['tentatives'] ?? 0;
            $_SESSION['blocage_jusqua'] = $_SESSION['blocage_jusqua'] ?? 0;

            if (time() < $_SESSION['blocage_jusqua']) {
                // Toujours bloqué
                $erreurs[] = 'Trop de tentatives. Réessayez dans quelques minutes.';
            } elseif (!csrfValide('csrf_login')) {
                // Jeton CSRF absent ou faux
                $erreurs[] = 'Session expirée, veuillez réessayer.';
            } else {
                // Lecture des champs (trim enlève les espaces autour)
                $identifiant = trim($_POST['identifiant'] ?? '');
                $motDePasse  = $_POST['password'] ?? '';

                // Champs obligatoires
                if ($identifiant === '') {
                    $erreurs[] = 'Veuillez saisir votre pseudo.';
                }
                if ($motDePasse === '') {
                    $erreurs[] = 'Veuillez saisir votre mot de passe.';
                }

                if (empty($erreurs)) {
                    // On cherche le compte par pseudo
                    $utilisateur = $utilisateurDao->trouverParPseudo($identifiant);

                    // Compte trouvé ET mot de passe correct (comparé au hash en base)
                    if ($utilisateur && password_verify($motDePasse, $utilisateur['mdp'])) {
                        $idUtilisateur   = (int) $utilisateur['id_utilisateur'];
                        $idEtablissement = (int) $utilisateur['etablissement'];

                        // Salon vert de son établissement : il y est inscrit automatiquement
                        $idSalonVert = $salonDao->trouverSalonVertParEtablissement($idEtablissement);
                        if ($idSalonVert !== null) {
                            $utiliserDao->rejoindreSalon($idUtilisateur, $idSalonVert);
                        }

                        // Page par défaut après connexion : le salon vert (ou l'accueil s'il n'existe pas)
                        $destination = $idSalonVert !== null
                            ? 'index.php?controleur=salon&methode=afficher&id_salon=' . $idSalonVert
                            : 'index.php?controleur=salon&methode=accueil';

                        // Page demandée avant la connexion (mémorisée par exigerConnexion())
                        $pageDemandee = $_SESSION['apres_login'] ?? '';
                        // On n'accepte que des caractères simples : empêche de rediriger vers un autre site
                        if ($pageDemandee !== '' && preg_match('/^[a-zA-Z0-9_=&-]+$/', $pageDemandee)) {
                            $destination = 'index.php?' . $pageDemandee;
                        }

                        // Nouvel identifiant de session (protège contre la fixation de session)
                        session_regenerate_id(true);

                        // On remplace toute la session par les infos de l'utilisateur
                        $_SESSION = [
                            'user_id'          => $idUtilisateur,
                            'pseudo'           => $utilisateur['pseudo'],
                            'prenom'           => $utilisateur['prenom'],
                            'nom'              => $utilisateur['nom'],
                            'email'            => $utilisateur['mail'],
                            'role'             => $utilisateur['role'],
                            'id_etablissement' => $idEtablissement,
                            'solde_pieces'     => (int) ($utilisateur['solde_pieces'] ?? 0),
                            'id_salon_vert'    => $idSalonVert,
                        ];

                        // Redirection puis arrêt
                        header('Location: ' . $destination);
                        exit;
                    }

                    // Échec : +1 tentative ; à 5, blocage 5 minutes (300 s)
                    $_SESSION['tentatives']++;
                    if ($_SESSION['tentatives'] >= 5) {
                        $_SESSION['blocage_jusqua'] = time() + 300;
                        $_SESSION['tentatives']     = 0;
                    }
                    // Message volontairement vague (on ne dit pas si c'est le pseudo ou le mdp)
                    $erreurs[] = 'Pseudo ou mot de passe incorrect.';
                }
            }
        }

        // Affichage du formulaire (comme yabontiap : load puis render)
        $template = $this->getTwig()->load('login.html.twig');
        echo $template->render([
            'erreurs'       => $erreurs,
            'messageSucces' => $messageSucces,
            'jetonCsrf'     => csrfToken('csrf_login'),
            'identifiant'   => $_POST['identifiant'] ?? '', // on réaffiche le pseudo tapé
        ]);
    }

    // -----------------------------------------------------------------
    // INSCRIPTION  (ex-inscription.php)
    // -----------------------------------------------------------------
    public function inscription(): void
    {
        // Déjà connecté : inutile de créer un compte
        if (estConnecte()) {
            $this->rediriger('salon', 'accueil');
        }

        $dao = new UtilisateurDao($this->getPdo());
        $erreurs = [];
        // Valeurs réaffichées dans le formulaire en cas d'erreur
        $donneesFormulaire = ['mail' => '', 'nom' => '', 'prenom' => '', 'pseudo' => '', 'role' => ''];
        $inscriptionNewsletter = false;

        if ($this->estPost()) {
            // Lecture et nettoyage des champs
            $donneesFormulaire['mail']   = strtolower(trim($_POST['mail'] ?? ''));
            $donneesFormulaire['nom']    = trim($_POST['nom'] ?? '');
            $donneesFormulaire['prenom'] = trim($_POST['prenom'] ?? '');
            $donneesFormulaire['pseudo'] = trim($_POST['pseudo'] ?? '');
            $donneesFormulaire['role']   = $_POST['role'] ?? '';
            $inscriptionNewsletter       = !empty($_POST['newsletter']);
            $mdp  = $_POST['password'] ?? '';
            $mdp2 = $_POST['password2'] ?? '';

            if (!csrfValide('csrf_inscription')) {
                $erreurs[] = 'Session expirée, veuillez réessayer.';
            } else {
                // E-mail : format valide, pas déjà utilisé, domaine universitaire connu
                $etab = null;
                if (!filter_var($donneesFormulaire['mail'], FILTER_VALIDATE_EMAIL)) {
                    $erreurs[] = 'Veuillez saisir une adresse e-mail valide.';
                } elseif ($dao->mailExiste($donneesFormulaire['mail'])) {
                    $erreurs[] = 'Un compte existe déjà avec cette adresse e-mail.';
                } else {
                    $etab = $dao->trouverEtablissementParMail($donneesFormulaire['mail']);
                    if ($etab === null) {
                        $erreurs[] = 'Veuillez utiliser une adresse e-mail universitaire reconnue.';
                    }
                }

                // Nom et prénom : non vides, 100 caractères max
                if ($donneesFormulaire['nom'] === '' || mb_strlen($donneesFormulaire['nom']) > 100) {
                    $erreurs[] = 'Veuillez saisir un nom valide (100 caractères maximum).';
                }
                if ($donneesFormulaire['prenom'] === '' || mb_strlen($donneesFormulaire['prenom']) > 100) {
                    $erreurs[] = 'Veuillez saisir un prénom valide (100 caractères maximum).';
                }

                // Pseudo : 3 à 20 caractères parmi lettres, chiffres, - et _ ; pas déjà pris
                if (!preg_match('/^[a-zA-Z0-9_-]{3,20}$/', $donneesFormulaire['pseudo'])) {
                    $erreurs[] = 'Le pseudo doit contenir entre 3 et 20 caractères (lettres, chiffres, - ou _).';
                } elseif ($dao->pseudoExiste($donneesFormulaire['pseudo'])) {
                    $erreurs[] = 'Ce pseudo est déjà utilisé.';
                }

                // Fonction : seulement les 2 valeurs proposées dans la liste
                if (!in_array($donneesFormulaire['role'], ['etudiant', 'personnel_administratif'], true)) {
                    $erreurs[] = 'Veuillez sélectionner une fonction valide.';
                }

                // Mot de passe : règles communes avec la réinitialisation
                $erreurMdp = $this->validerMotDePasse($mdp, $mdp2);
                if ($erreurMdp !== null) {
                    $erreurs[] = $erreurMdp;
                }

                // Aucune erreur : création du compte
                if (empty($erreurs)) {
                    $ok = $dao->creer([
                        'prenom'        => $donneesFormulaire['prenom'],
                        'nom'           => $donneesFormulaire['nom'],
                        'pseudo'        => $donneesFormulaire['pseudo'],
                        'mail'          => $donneesFormulaire['mail'],
                        'role'          => $donneesFormulaire['role'],
                        'etablissement' => $etab['id_etablissement'],
                        'newsletter'    => $inscriptionNewsletter,
                    ], $mdp);

                    if ($ok) {
                        // Message affiché sur la page de connexion
                        $_SESSION['flash'] = 'Inscription réussie ! Vous pouvez maintenant vous connecter.';
                        $this->rediriger('utilisateur', 'login');
                    }
                    $erreurs[] = 'Une erreur est survenue lors de la création du compte.';
                }
            }
        }

        $template = $this->getTwig()->load('inscription.html.twig');
        echo $template->render([
            'erreurs'               => $erreurs,
            'donneesFormulaire'     => $donneesFormulaire,
            'inscriptionNewsletter' => $inscriptionNewsletter,
            'jetonCsrf'             => csrfToken('csrf_inscription'),
        ]);
    }

    // -----------------------------------------------------------------
    // DÉCONNEXION  (ex-logout.php)
    // -----------------------------------------------------------------
    public function logout(): void
    {
        // Uniquement en POST avec le bon jeton (un simple lien ne doit pas déconnecter)
        if (!$this->estPost() || !csrfValide('csrf_logout')) {
            if (estConnecte()) {
                $this->rediriger('utilisateur', 'profil');
            }
            $this->rediriger('utilisateur', 'login');
        }

        // Vide la session
        $_SESSION = [];
        // Supprime aussi le cookie de session dans le navigateur (date dans le passé)
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        // Détruit la session côté serveur
        session_destroy();
        $this->rediriger('utilisateur', 'login');
    }

    // -----------------------------------------------------------------
    // PROFIL  (ex-profil.php)
    // -----------------------------------------------------------------
    public function profil(): void
    {
        // Page réservée aux connectés
        exigerConnexion();

        $role = $_SESSION['role'] ?? '';

        $template = $this->getTwig()->load('profil.html.twig');
        echo $template->render([
            'profil' => [
                'pseudo' => $_SESSION['pseudo'] ?? '',
                'prenom' => $_SESSION['prenom'] ?? '',
                'nom'    => $_SESSION['nom'] ?? '',
                'email'  => $_SESSION['email'] ?? '',
                // Libellé lisible, ou la valeur brute si le rôle est inconnu
                'role'   => self::LIBELLES_ROLES[$role] ?? $role,
            ],
        ]);
    }

    // -----------------------------------------------------------------
    // MOT DE PASSE OUBLIÉ  (ex-recuperation.php)
    // -----------------------------------------------------------------
    public function recuperation(): void
    {
        $utilisateurDao = new UtilisateurDao($this->getPdo());
        $erreurs = [];
        $messageSucces = null;

        if ($this->estPost()) {
            if (!csrfValide('csrf_recup')) {
                $erreurs[] = 'Session expirée, veuillez réessayer.';
            } else {
                $adresseMail = strtolower(trim($_POST['mail'] ?? ''));

                // Vérification du format
                if ($adresseMail === '') {
                    $erreurs[] = 'Veuillez saisir votre adresse e-mail.';
                } elseif (!filter_var($adresseMail, FILTER_VALIDATE_EMAIL)) {
                    $erreurs[] = 'Veuillez entrer une adresse e-mail valide.';
                }

                if (empty($erreurs)) {
                    $utilisateur = $utilisateurDao->trouverParEmail($adresseMail);

                    // On n'envoie un mail que si le compte existe
                    if ($utilisateur) {
                        $idUtilisateur  = (int) $utilisateur['id_utilisateur'];
                        $dateExpiration = time() + 3600; // lien valable 1 heure

                        // Signature = HMAC(id | expiration | hash du mdp actuel)
                        // -> le lien devient invalide dès que le mot de passe change
                        $donneesASigner = $idUtilisateur . '|' . $dateExpiration . '|' . $utilisateur['mdp'];
                        $signature      = hash_hmac('sha256', $donneesASigner, self::CLE_SECRETE_RESET);

                        // Construction de l'URL complète (http/https + domaine + dossier du site)
                        $protocole = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
                        $dossier   = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
                        $lienReinitialisation = "$protocole://{$_SERVER['HTTP_HOST']}$dossier/index.php?"
                            . http_build_query([
                                'controleur' => 'utilisateur',
                                'methode'    => 'reinitialiser',
                                'id'         => $idUtilisateur,
                                'exp'        => $dateExpiration,
                                'sig'        => $signature,
                            ]);

                        // Contenu du mail
                        $sujet = 'HELPudiant - Récupération de vos identifiants';
                        $corps = "Bonjour {$utilisateur['prenom']},\n\n"
                               . "Vous avez demandé la récupération de vos accès sur HELPudiant.\n\n"
                               . "Votre pseudo de connexion est : {$utilisateur['pseudo']}\n\n"
                               . "Si vous avez oublié votre mot de passe, cliquez sur le lien ci-dessous pour en choisir un nouveau (valable 1 heure) :\n"
                               . "$lienReinitialisation\n\n"
                               . "Si vous n'êtes pas à l'origine de cette demande, ignorez simplement cet e-mail.";
                        $entetesMail = "From: test-HELPudiant@iutbayonne.univ-pau.fr\r\n"
                                     . "Content-Type: text/plain; charset=UTF-8\r\n";

                        // Envoi (le @ masque l'avertissement si le serveur n'a pas de mail configuré)
                        @mail($utilisateur['mail'], $sujet, $corps, $entetesMail);
                    }
                    // Même message dans tous les cas : on ne révèle pas si l'e-mail existe
                    $messageSucces = 'Si un compte est associé à cette adresse e-mail, vous allez recevoir votre pseudo ainsi qu\'un lien pour réinitialiser votre mot de passe.';
                }
            }
        }

        $template = $this->getTwig()->load('recuperation.html.twig');
        echo $template->render([
            'erreurs'       => $erreurs,
            'messageSucces' => $messageSucces,
            'jetonCsrf'     => csrfToken('csrf_recup'),
            'adresseMail'   => $_POST['mail'] ?? '',
        ]);
    }

    // -----------------------------------------------------------------
    // NOUVEAU MOT DE PASSE  (ex-reinitialiser_mdp.php)
    // -----------------------------------------------------------------
    public function reinitialiser(): void
    {
        $dao = new UtilisateurDao($this->getPdo());
        $erreur = null;
        $lienValide = false;

        // Paramètres du lien (GET au premier affichage, POST à l'envoi du formulaire)
        $id  = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
        $exp = (int) ($_GET['exp'] ?? $_POST['exp'] ?? 0);
        $sig = (string) ($_GET['sig'] ?? $_POST['sig'] ?? '');

        // Compte concerné
        $u = ($id > 0) ? $dao->trouverParId($id) : null;

        // Lien valide = compte trouvé + pas expiré + signature identique à celle qu'on recalcule
        if ($u && $exp >= time()) {
            $sigAttendue = hash_hmac('sha256', $id . '|' . $exp . '|' . $u['mdp'], self::CLE_SECRETE_RESET);
            if (hash_equals($sigAttendue, $sig)) {
                $lienValide = true;
            }
        }

        if (!$lienValide) {
            $erreur = 'Ce lien de réinitialisation est invalide ou a expiré.';
        } elseif ($this->estPost()) {
            if (!csrfValide('csrf_reset')) {
                $erreur = 'Session expirée, veuillez réessayer.';
            } else {
                // Mêmes règles qu'à l'inscription (avant : 10 caractères ici, 14 à l'inscription)
                $erreur = $this->validerMotDePasse($_POST['password'] ?? '', $_POST['password2'] ?? '');
                if ($erreur === null) {
                    if ($dao->modifierMotDePasse($id, $_POST['password'])) {
                        $_SESSION['flash'] = 'Votre mot de passe a bien été modifié. Vous pouvez vous connecter.';
                        $this->rediriger('utilisateur', 'login');
                    }
                    $erreur = 'Une erreur est survenue lors de la modification du mot de passe.';
                }
            }
        }

        $template = $this->getTwig()->load('reinitialiser_mdp.html.twig');
        echo $template->render([
            'lienValide' => $lienValide,
            'erreur'     => $erreur,
            'id'         => $id,
            'exp'        => $exp,
            'sig'        => $sig,
            'csrf'       => csrfToken('csrf_reset'),
        ]);
    }

    // -----------------------------------------------------------------
    // Outil interne (private : NON appelable depuis une URL)
    // Renvoie un message d'erreur, ou null si le mot de passe est correct.
    // -----------------------------------------------------------------
    private function validerMotDePasse(string $mdp, string $mdp2): ?string
    {
        if (
            mb_strlen($mdp) < 14 ||               // au moins 14 caractères
            mb_strlen($mdp) > 20 ||               // au plus 20
            preg_match('/\s/', $mdp) ||           // pas d'espace
            !preg_match('/[A-Z]/', $mdp) ||       // une majuscule
            !preg_match('/[a-z]/', $mdp) ||       // une minuscule
            !preg_match('/[0-9]/', $mdp) ||       // un chiffre
            !preg_match('/[^a-zA-Z0-9\s]/', $mdp) // un caractère spécial
        ) {
            return 'Le mot de passe doit contenir entre 14 et 20 caractères, avec au moins une majuscule, une minuscule, un chiffre et un caractère spécial (sans espace).';
        }
        // Confirmation identique
        if ($mdp !== $mdp2) {
            return 'Les deux mots de passe ne correspondent pas.';
        }
        return null;
    }
}
