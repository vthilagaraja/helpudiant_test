<?php
// =====================================================================
// UtiliserDAO : table d'association UTILISER (utilisateur <-> salon).
// Nouvelles méthodes estInscrit() et quitter() : elles remplacent quitterSalon.php
// (où les noms de paramètres SQL ne correspondaient pas -> erreur PDO).
// =====================================================================

class UtiliserDAO
{
    // Connexion à la base
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function setPDO(PDO $pdo): void
    {
        $this->pdo = $pdo;
    }

    public function getPDO(): PDO
    {
        return $this->pdo;
    }

    // NOUVEAU : vrai si l'utilisateur est membre du salon
    public function estInscrit(int $idUtilisateur, int $idSalon): bool
    {
        $sql = "SELECT COUNT(*) FROM UTILISER WHERE id_utilisateur = :user AND id_salon = :salon";
        $stmt = $this->pdo->prepare($sql);
        // Les clés (:user, :salon) correspondent EXACTEMENT aux marqueurs de la requête
        $stmt->execute([':user' => $idUtilisateur, ':salon' => $idSalon]);
        // COUNT(*) > 0 -> inscrit
        return (int) $stmt->fetchColumn() > 0;
    }

    // Ajoute l'utilisateur au salon s'il n'y est pas déjà
    public function rejoindreSalon(int $idUtilisateur, int $idSalon): void
    {
        // Déjà inscrit : on ne fait rien (évite un doublon de clé primaire)
        if ($this->estInscrit($idUtilisateur, $idSalon)) {
            return;
        }
        $sql = "INSERT INTO UTILISER (id_utilisateur, id_salon) VALUES (:user, :salon)";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':user' => $idUtilisateur, ':salon' => $idSalon]);
    }

    // NOUVEAU : retire l'utilisateur du salon ("quitter salon")
    public function quitter(int $idUtilisateur, int $idSalon): bool
    {
        $sql = "DELETE FROM UTILISER WHERE id_utilisateur = :user AND id_salon = :salon";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([':user' => $idUtilisateur, ':salon' => $idSalon]);
        // TODO (déjà noté dans votre code) : supprimer les salons qui n'ont plus aucun membre
        // (trigger SQL ou code ici).
    }
}
