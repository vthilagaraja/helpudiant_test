<?php
// =====================================================================
// Singleton Bd : UNE seule connexion PDO pour toute la requête.
// Changements : constructeur privé (comme yabontiap), utf8mb4, FETCH_ASSOC par défaut.
// =====================================================================

class Bd
{
    // L'unique instance (null tant qu'elle n'a pas été créée)
    private static ?Bd $instance = null;

    // La connexion PDO
    private ?PDO $pdo;

    // Constructeur PRIVÉ : impossible de faire "new Bd()" ailleurs, on passe par getInstance()
    private function __construct()
    {
        try {
            // Connexion MySQL ; utf8mb4 gère tous les caractères (accents, emojis)
            $this->pdo = new PDO(
                'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // erreur SQL = exception PHP
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // résultats en tableaux associatifs
                ]
            );
        } catch (PDOException $e) {
            // Connexion impossible : on arrête tout
            die('Connexion à la base de données échouée : ' . $e->getMessage());
        }
    }

    // Renvoie l'instance unique, en la créant au premier appel
    public static function getInstance(): Bd
    {
        if (self::$instance === null) {
            self::$instance = new Bd();
        }
        return self::$instance;
    }

    // Renvoie l'objet PDO utilisé par les DAO
    public function getConnexion(): PDO
    {
        return $this->pdo;
    }

    // Empêche de cloner l'objet (sinon on aurait 2 instances)
    private function __clone()
    {
    }

    // Empêche de désérialiser l'objet (même raison)
    public function __wakeup()
    {
        throw new Exception("Un singleton ne doit pas être désérialisé");
    }
}
