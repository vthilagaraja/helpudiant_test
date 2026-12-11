<?php
// =====================================================================
// Classe mère de TOUS les contrôleurs (même structure que yabontiap).
// Chaque ControllerXxx hérite de : la connexion PDO, Twig, $_GET et $_POST.
// =====================================================================

class Controller
{
    // Connexion à la base, récupérée depuis le singleton Bd
    private PDO $pdo;
    // Chargeur de templates Twig (le dossier templates/)
    private \Twig\Loader\FilesystemLoader $loader;
    // Environnement Twig qui sert à afficher (render) les templates
    private \Twig\Environment $twig;
    // Copie de $_GET (null si l'URL n'a pas de paramètres)
    private ?array $get = null;
    // Copie de $_POST (null si aucun formulaire n'a été envoyé)
    private ?array $post = null;

    public function __construct(\Twig\Environment $twig, \Twig\Loader\FilesystemLoader $loader)
    {
        // Récupère l'unique instance de Bd, puis sa connexion PDO
        $this->pdo = Bd::getInstance()->getConnexion();
        // Mémorise le loader Twig
        $this->loader = $loader;
        // Mémorise l'environnement Twig
        $this->twig = $twig;
        // Mémorise les paramètres d'URL s'il y en a
        if (!empty($_GET)) {
            $this->get = $_GET;
        }
        // Mémorise les données de formulaire s'il y en a
        if (!empty($_POST)) {
            $this->post = $_POST;
        }
    }

    /**
     * Appelle la méthode dont le nom est dans l'URL (?methode=...).
     * Ajout par rapport à yabontiap : on refuse d'appeler les méthodes de la classe mère
     * (getPdo, setTwig, call...) pour qu'on ne puisse pas les déclencher depuis une URL.
     */
    public function call(string $methode): mixed
    {
        // La méthode doit exister dans l'objet
        if (!method_exists($this, $methode)) {
            throw new Exception("La méthode $methode n'existe pas dans le contrôleur " . static::class);
        }
        // Reflection = permet d'inspecter la méthode (publique ? déclarée où ?)
        $reflexion = new ReflectionMethod($this, $methode);
        // Elle doit être publique et écrite dans le contrôleur enfant (pas dans Controller)
        if (!$reflexion->isPublic()
            || $reflexion->getDeclaringClass()->getName() === Controller::class
            || $reflexion->isConstructor()) {
            throw new Exception("La méthode $methode n'est pas accessible");
        }
        // Appel dynamique : $this->afficher() si $methode vaut "afficher"
        return $this->$methode();
    }

    /**
     * Redirige vers index.php?controleur=...&methode=...&param=... puis arrête le script.
     * "never" = cette fonction ne revient jamais (elle fait exit).
     */
    protected function rediriger(string $controleur, string $methode, array $params = []): never
    {
        // http_build_query fabrique "controleur=salon&methode=afficher&id_salon=3" (et encode les valeurs)
        $url = 'index.php?' . http_build_query(['controleur' => $controleur, 'methode' => $methode] + $params);
        // En-tête HTTP de redirection
        header('Location: ' . $url);
        // Fin du script
        exit;
    }

    /** Vrai si la page a été appelée par un formulaire en POST. */
    protected function estPost(): bool
    {
        return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
    }

    // ----------------- Getters / setters (comme yabontiap) -----------------

    public function getPdo(): PDO
    {
        return $this->pdo;
    }

    public function setPdo(PDO $pdo): void
    {
        $this->pdo = $pdo;
    }

    public function getLoader(): \Twig\Loader\FilesystemLoader
    {
        return $this->loader;
    }

    public function setLoader(\Twig\Loader\FilesystemLoader $loader): void
    {
        $this->loader = $loader;
    }

    public function getTwig(): \Twig\Environment
    {
        return $this->twig;
    }

    public function setTwig(\Twig\Environment $twig): void
    {
        $this->twig = $twig;
    }

    public function getGet(): ?array
    {
        return $this->get;
    }

    public function setGet(?array $get): void
    {
        $this->get = $get;
    }

    public function getPost(): ?array
    {
        return $this->post;
    }

    public function setPost(?array $post): void
    {
        $this->post = $post;
    }
}
