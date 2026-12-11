<?php
// =====================================================================
// SignalementDAO : accès à la table SIGNALEMENT.
// Nouvelles méthodes = le SQL qui était dans signalement(s).php, signaler.php et traiter_signalement.php.
// =====================================================================

class SignalementDAO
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

    // Ligne SQL -> objet Signalement
    public function hydrate(array $data): Signalement
    {
        $signalement = new Signalement();
        $signalement->setId($data['id_signalement']);
        $signalement->setSignaleur($data['id_signaleur']);
        $signalement->setSignale($data['id_signale']);
        $signalement->setMessage($data['id_message']);
        $signalement->setContenuDuSignalement($data['contenu_du_signalement']);
        return $signalement;
    }

    // Plusieurs lignes -> tableau d'objets
    public function hydrateAll(array $data): array
    {
        $signalements = [];
        foreach ($data as $row) {
            $signalements[] = $this->hydrate($row);
        }
        return $signalements;
    }

    // Un signalement, ou null
    public function find(int $id): ?Signalement
    {
        $sql = "SELECT * FROM " . PREFIXE_TABLE . "SIGNALEMENT WHERE id_signalement = :id";
        $pdoStatement = $this->pdo->prepare($sql);
        $pdoStatement->execute([':id' => $id]);
        $pdoStatement->setFetchMode(PDO::FETCH_ASSOC);
        $data = $pdoStatement->fetch();
        return $data ? $this->hydrate($data) : null;
    }

    // Tous les signalements (objets)
    public function findAll(): array
    {
        $sql = "SELECT * FROM " . PREFIXE_TABLE . "SIGNALEMENT";
        $pdoStatement = $this->pdo->prepare($sql);
        $pdoStatement->execute();
        $pdoStatement->setFetchMode(PDO::FETCH_ASSOC);
        return $this->hydrateAll($pdoStatement->fetchAll());
    }

    // NOUVEAU (ex-signalements.php) : liste détaillée pour les modérateurs
    public function findAllAvecDetails(): array
    {
        $sql = "SELECT S.id_signalement, M.contenu, M.date_publication, U.pseudo AS signale, R.pseudo AS signaleur
                FROM " . PREFIXE_TABLE . "SIGNALEMENT S
                INNER JOIN " . PREFIXE_TABLE . "MESSAGE M ON S.id_message = M.id_message
                INNER JOIN " . PREFIXE_TABLE . "UTILISATEUR U ON M.utilisateur = U.id_utilisateur
                INNER JOIN " . PREFIXE_TABLE . "UTILISATEUR R ON S.id_signaleur = R.id_utilisateur
                ORDER BY S.id_signalement DESC";
        return $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    // NOUVEAU (ex-signalement.php et traiter_signalement.php) : un signalement + son message
    public function findAvecMessage(int $idSignalement): ?array
    {
        $sql = "SELECT S.id_signalement, S.contenu_du_signalement, M.id_message, M.salon, M.contenu
                FROM " . PREFIXE_TABLE . "SIGNALEMENT S
                INNER JOIN " . PREFIXE_TABLE . "MESSAGE M ON S.id_message = M.id_message
                WHERE S.id_signalement = :id";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $idSignalement]);
        $data = $stmt->fetch(PDO::FETCH_ASSOC);
        return $data ?: null;
    }

    // NOUVEAU (ex-signaler.php) : enregistre un signalement
    public function creer(int $idSignaleur, int $idSignale, int $idMessage, string $contenu): bool
    {
        $sql = "INSERT INTO " . PREFIXE_TABLE . "SIGNALEMENT (id_signaleur, id_signale, id_message, contenu_du_signalement)
                VALUES (:id_signaleur, :id_signale, :id_message, :contenu)";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            ':id_signaleur' => $idSignaleur,
            ':id_signale'   => $idSignale,
            ':id_message'   => $idMessage,
            ':contenu'      => $contenu,
        ]);
    }

    // NOUVEAU (ex-traiter_signalement.php) : les 5 derniers messages jusqu'au message signalé (contexte)
    public function conversationAvant(int $idSalon, int $idMessage): array
    {
        $sql = "SELECT M.contenu, U.pseudo
                FROM " . PREFIXE_TABLE . "MESSAGE M
                INNER JOIN " . PREFIXE_TABLE . "UTILISATEUR U ON M.utilisateur = U.id_utilisateur
                WHERE M.salon = :salon AND M.id_message <= :id_message
                ORDER BY M.id_message DESC
                LIMIT 5";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':salon' => $idSalon, ':id_message' => $idMessage]);
        // On remet dans l'ordre chronologique (du plus ancien au plus récent)
        return array_reverse($stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    // NOUVEAU (ex-traiter_signalement.php) : supprime le message et tous ses signalements
    public function bannirMessage(int $idMessage): void
    {
        // Transaction : les 2 suppressions ensemble ou rien
        $this->pdo->beginTransaction();
        try {
            // D'abord les signalements (ils référencent le message par clé étrangère)
            $stmt = $this->pdo->prepare("DELETE FROM " . PREFIXE_TABLE . "SIGNALEMENT WHERE id_message = :id");
            $stmt->execute([':id' => $idMessage]);
            // Puis le message lui-même
            $stmt = $this->pdo->prepare("DELETE FROM " . PREFIXE_TABLE . "MESSAGE WHERE id_message = :id");
            $stmt->execute([':id' => $idMessage]);
            $this->pdo->commit();
        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }
}
