<?php
// =====================================================================
// include.php : code commun, inclus UNE seule fois par index.php.
// Avant : chaque page .php l'incluait et recréait parfois son propre PDO.
// Maintenant : un seul endroit, dans le bon ordre.
// =====================================================================

// Autoload de Composer : rend disponibles Twig, l'extension Intl, Symfony Yaml...
require_once 'vendor/autoload.php';

// Constantes du site : DB_HOST, DB_NAME, DB_USER, DB_PASS, PREFIXE_TABLE, WEBSITE_TITLE...
require_once 'config/constantes.php';

// Initialisation de Twig : crée les variables $loader et $twig (avant c'était inclus 3 fois)
require_once 'config/twig.php';

// Singleton de connexion à la BDD (remplace tous les "new PDO(...)" dispersés dans les pages)
require_once 'modeles/bd.class.php';

// Session + fonctions estConnecte(), exigerConnexion(), exigerRole(), csrfToken(), csrfValide()
// (le session_start() est fait UNIQUEMENT ici, plus dans chaque page)
require_once 'auth.php';

// ---------------------------------------------------------------------
// MODÈLES : classes métier (.class.php) et accès à la BDD (.dao.php)
// ---------------------------------------------------------------------
require_once 'modeles/profil.class.php';           // classe Profil
require_once 'modeles/profil.dao.php';             // ProfilDAO
require_once 'modeles/utilisateur.dao.php';        // UtilisateurDao (connexion, inscription, newsletter...)
require_once 'modeles/message.class.php';          // classe Message
require_once 'modeles/message.dao.php';            // MessageDAO
require_once 'modeles/etablissement.class.php';    // classe Etablissement
require_once 'modeles/etablissement.dao.php';      // EtablissementDAO
require_once 'modeles/categorie.class.php';        // classe Categorie (catégorie de cosmétique)
require_once 'modeles/categorie.dao.php';          // CategorieDao
require_once 'modeles/salon.class.php';            // classe Salon
require_once 'modeles/salon.dao.php';              // SalonDAO
require_once 'modeles/utiliser.class.php';         // classe Utiliser (lien utilisateur <-> salon)
require_once 'modeles/utiliser.dao.php';           // UtiliserDAO
require_once 'modeles/cosmetique.class.php';       // classe Cosmetique
require_once 'modeles/cosmetique.dao.php';         // CosmetiqueDAO
require_once 'modeles/signalement.class.php';      // classe Signalement
require_once 'modeles/signalement.dao.php';        // SignalementDAO
require_once 'modeles/newsletter.class.php';       // classe Newsletter (constante VERSION_POLITIQUE)

// ---------------------------------------------------------------------
// CONTRÔLEURS (même principe que yabontiap)
// ---------------------------------------------------------------------
require_once 'controllers/controller.class.php';                // classe mère Controller
require_once 'controllers/controller_factory.class.php';        // fabrique de contrôleurs
require_once 'controllers/controller_utilisateur.class.php';    // connexion, inscription, profil...
require_once 'controllers/controller_salon.class.php';          // accueil, salons, créer/rejoindre/quitter
require_once 'controllers/controller_message.class.php';        // envoi de messages
require_once 'controllers/controller_signalement.class.php';    // signaler / modérer
require_once 'controllers/controller_magasin.class.php';        // magasin de cosmétiques
require_once 'controllers/controller_newsletter.class.php';     // newsletter + politique de confidentialité

// ---------------------------------------------------------------------
// VARIABLES GLOBALES TWIG : utilisables dans TOUS les templates
// ---------------------------------------------------------------------
$twig->addGlobal('app_connecte', estConnecte());                 // vrai/faux : l'utilisateur est-il connecté ?
$twig->addGlobal('app_prenom', $_SESSION['prenom'] ?? '');       // prénom de l'utilisateur connecté
$twig->addGlobal('session', $_SESSION);                          // copie de la session (pseudo, solde...)
// Jeton CSRF du bouton "Se déconnecter" (base_template et profil)
$twig->addGlobal('csrf_logout', estConnecte() ? csrfToken('csrf_logout') : '');
