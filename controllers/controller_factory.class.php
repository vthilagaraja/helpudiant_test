<?php
// =====================================================================
// Fabrique : transforme le texte de l'URL ("salon") en objet (new ControllerSalon).
// Identique à yabontiap, avec 2 vérifications de sécurité en plus.
// =====================================================================

class ControllerFactory
{
    public static function getController(string $controleur, \Twig\Loader\FilesystemLoader $loader, \Twig\Environment $twig): Controller
    {
        // N'accepte que des lettres (empêche d'injecter n'importe quoi dans un nom de classe)
        if (!preg_match('/^[a-zA-Z]+$/', $controleur)) {
            throw new Exception("Nom de contrôleur invalide");
        }
        // "salon" -> "Salon" -> "ControllerSalon"
        $controllerName = 'Controller' . ucfirst(strtolower($controleur));
        // La classe doit exister ET hériter de Controller
        if (!class_exists($controllerName) || !is_subclass_of($controllerName, 'Controller')) {
            throw new Exception("Le contrôleur $controllerName n'existe pas");
        }
        // Instanciation dynamique : new ControllerSalon($twig, $loader)
        return new $controllerName($twig, $loader);
    }
}
