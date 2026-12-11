<?php
// =====================================================================
// MessageDAO : accès à la table MESSAGE.
// Nouvelles méthodes : findBySalonAvecPseudo() et creer()
// (avant : SQL dans salonVert/Rouge/Jaune.php et envoyerUnMessage.php).
// =====================================================================

class MessageDAO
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

    // Ligne SQL -> objet Message
    public function hydrate(array $data): Message
    {
        $message = new Message();
        $message->setId($data['id_message']);
        $message->setContenu($data['contenu']);
        $message->setDate($data['date_publication']);
        $message->setExpediteur($data['utilisateur']);
        $message->setSalon($data['salon']);
        return $message;
    }

    // Plusieurs lignes -> tableau d'objets Message
    public function hydrateAll(array $data): array
    {
        $messages = [];
        foreach ($data as $row) {
            $messages[] = $this->hydrate($row);
        }
        return $messages;
    }

    // Un message par son id, ou null (avant : plantait si l'id n'existait pas)
    public function find(int $id): ?Message
    {
        $sql = "SELECT * FROM " . PREFIXE_TABLE . "MESSAGE WHERE id_message = :id";
        $pdoStatement = $this->pdo->prepare($sql);
        $pdoStatement->execute([':id' => $id]);
        $pdoStatement->setFetchMode(PDO::FETCH_ASSOC);
        $data = $pdoStatement->fetch();
        return $data ? $this->hydrate($data) : null;
    }

    // Tous les messages
    public function findAll(): array
    {
        $sql = "SELECT * FROM " . PREFIXE_TABLE . "MESSAGE";
        $pdoStatement = $this->pdo->prepare($sql);
        $pdoStatement->execute();
        $pdoStatement->setFetchMode(PDO::FETCH_ASSOC);
        return $this->hydrateAll($pdoStatement->fetchAll());
    }

    /**
     * NOUVEAU : messages d'un salon avec le pseudo de l'auteur, du plus ancien au plus récent.
     * Renvoie des tableaux (pas des objets) car on a besoin du pseudo, qui n'est pas dans Message.
     */
    public function findBySalonAvecPseudo(int $idSalon): array
    {
        $sql = "SELECT M.id_message, M.date_publication, M.utilisateur, M.contenu, U.pseudo
                FROM " . PREFIXE_TABLE . "MESSAGE M
                INNER JOIN " . PREFIXE_TABLE . "UTILISATEUR U ON M.utilisateur = U.id_utilisateur
                WHERE M.salon = :salon
                ORDER BY M.date_publication, M.id_message";
        $pdoStatement = $this->pdo->prepare($sql);
        $pdoStatement->execute([':salon' => $idSalon]);
        $pdoStatement->setFetchMode(PDO::FETCH_ASSOC);
        return $pdoStatement->fetchAll();
    }

    /**
     * NOUVEAU : enregistre un message.
     * L'id est calculé avec MAX+1 comme dans votre envoyerUnMessage.php.
     * Si id_message est en AUTO_INCREMENT, supprimez ce calcul et la colonne id_message de l'INSERT.
     */
    public function creer(int $idUtilisateur, int $idSalon, string $contenu): bool
    {
        // Prochain id = plus grand id actuel + 1 (COALESCE gère la table vide)
        $idMessage = (int) $this->pdo->query("SELECT COALESCE(MAX(id_message), 0) + 1 FROM " . PREFIXE_TABLE . "MESSAGE")->fetchColumn();

        $sql = "INSERT INTO " . PREFIXE_TABLE . "MESSAGE (id_message, date_publication, utilisateur, salon, contenu)
                VALUES (:id, :date_publi, :user, :salon, :texte)";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            ':id'         => $idMessage,
            ':date_publi' => date('Y-m-d H:i:s'), // date et heure actuelles
            ':user'       => $idUtilisateur,
            ':salon'      => $idSalon,
            ':texte'      => $contenu,
        ]);
    }
}
