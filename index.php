<?php
// =====================================================================
// index.php : POINT D'ENTRÉE UNIQUE du site (comme dans yabontiap).
// Toutes les pages passent par ici, par exemple :
//   index.php?controleur=salon&methode=afficher&id_salon=3
//   -> new ControllerSalon(...) puis ->afficher()
// =====================================================================

// Charge tout le code commun : Composer, constantes, Twig, BDD, session, modèles, contrôleurs
require_once 'include.php';

try {
    // Nom du contrôleur demandé dans l'URL (ex : "salon"), ou chaîne vide s'il n'y en a pas
    $controllerName = $_GET['controleur'] ?? '';

    // Nom de la méthode demandée dans l'URL (ex : "afficher"), ou chaîne vide
    $methode = $_GET['methode'] ?? '';

    // Aucun des deux n'est fourni (ex : on tape juste "index.php") : page par défaut
    if ($controllerName === '' && $methode === '') {
        // Connecté -> accueil des salons ; pas connecté -> page de connexion
        $controllerName = estConnecte() ? 'salon' : 'utilisateur';
        $methode        = estConnecte() ? 'accueil' : 'login';
    }

    // Un contrôleur sans méthode (ou l'inverse) = URL incomplète -> erreur
    if ($controllerName === '') {
        throw new Exception("Le contrôleur n'est pas défini");
    }
    if ($methode === '') {
        throw new Exception("La méthode n'est pas définie");
    }

    // La fabrique transforme "salon" en objet ControllerSalon
    $controller = ControllerFactory::getController($controllerName, $loader, $twig);

    // On exécute la méthode demandée sur ce contrôleur (ex : afficher())
    $controller->call($methode);
} catch (Exception $e) {
    // Toute erreur non gérée arrive ici ; htmlspecialchars évite d'injecter du HTML dans le message
    die('Erreur : ' . htmlspecialchars($e->getMessage()));
}
