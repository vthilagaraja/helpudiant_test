<?php
// =====================================================================
// CosmetiqueDAO : accès à la table COSMETIQUE.
// Nouvelle méthode findAllAvecCategorie() (avant : SQL dans magasin.php).
// =====================================================================

class CosmetiqueDAO
{
    // Connexion à la base
    private ?PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo;
    }

    public function getPdo(): ?PDO
    {
        return $this->pdo;
    }

    public function setPdo(PDO $pdo): void
    {
        $this->pdo = $pdo;
    }

    // Un cosmétique, ou null s'il n'existe pas (avant : plantait)
    public function find(?int $id): ?Cosmetique
    {
        $sql = "SELECT * FROM " . PREFIXE_TABLE . "COSMETIQUE WHERE id_cosmetique = :id";
        $pdoStatement = $this->pdo->prepare($sql);
        $pdoStatement->execute([':id' => $id]);
        $pdoStatement->setFetchMode(PDO::FETCH_ASSOC);
        $tableau = $pdoStatement->fetch();
        return $tableau ? $this->hydrate($tableau) : null;
    }

    // Tous les cosmétiques (objets)
    public function findAll(): array
    {
        $sql = "SELECT * FROM " . PREFIXE_TABLE . "COSMETIQUE";
        $pdoStatement = $this->pdo->prepare($sql);
        $pdoStatement->execute();
        $pdoStatement->setFetchMode(PDO::FETCH_ASSOC);
        return $this->hydrateAll($pdoStatement->fetchAll());
    }

    // NOUVEAU : cosmétiques + libellé de leur catégorie (tableaux id, nom, prix, categorie)
    public function findAllAvecCategorie(): array
    {
        $sql = "SELECT c.id_cosmetique   AS id,
                       c.nom_cosmetique  AS nom,
                       c.prix_cosmetique AS prix,
                       cat.libelle       AS categorie
                FROM " . PREFIXE_TABLE . "COSMETIQUE c
                JOIN " . PREFIXE_TABLE . "CATEGORIE cat ON cat.id_categorie = c.categorie";
        return $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    // Ligne SQL -> objet Cosmetique
    public function hydrate($tableauAssoc): ?Cosmetique
    {
        $cosmetique = new Cosmetique();
        $cosmetique->setId($tableauAssoc['id_cosmetique']);
        $cosmetique->setNom($tableauAssoc['nom_cosmetique']);
        $cosmetique->setPrix($tableauAssoc['prix_cosmetique']);
        $cosmetique->setCategorie($tableauAssoc['categorie']);
        return $cosmetique;
    }

    // Plusieurs lignes -> tableau d'objets
    public function hydrateAll($tableau): array
    {
        $cosmetiques = [];
        foreach ($tableau as $tableauAssoc) {
            $cosmetiques[] = $this->hydrate($tableauAssoc);
        }
        return $cosmetiques;
    }
}
