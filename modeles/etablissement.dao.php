<?php

class EtablissementDAO{
    private ?PDO $pdo;    

    public function __construct(?PDO $pdo=null){
        $this->pdo = $pdo;
    }

    private function getPdo(): PDO{

        return $this->pdo;

    }

    private function setPdo(PDO $pdo): void{

        $this->pdo = $pdo;

    }

    private function hydrate(array $tableau): Etablissement{
        $etablissement = new Etablissement();
        $etablissement->setId($tableau['id_etablissement']);
        $etablissement->setNom($tableau['nom_etablissement']);
        return $etablissement;
    }

    private function hydrateAll(array $tableau): array{
        $etablissements = [];
        foreach($tableau as $ligne){
            $etablissement = $this->hydrate($ligne);
            $etablissements[] = $etablissement;
        }
        return $etablissements;
    }

    public function findAll(): array{
        //requete
        $sql = "SELECT * FROM " . PREFIXE_TABLE ."ETABLISSEMENT";
        $pdoStatement = $this->pdo->prepare($sql);
        $pdoStatement->execute();
        $pdoStatement->setFetchMode(PDO::FETCH_ASSOC);
        $tableau = $pdoStatement->fetchAll();
        $etablissements = $this->hydrateAll($tableau);
        return $etablissements;
    }

    public function find(int $id): ?Etablissement{
        //requete
        $sql = "SELECT * FROM " . PREFIXE_TABLE ."ETABLISSEMENT WHERE id_etablissement = :id";
        $pdoStatement = $this->pdo->prepare($sql);
        $pdoStatement->execute(array(':id' => $id));
        $pdoStatement->setFetchMode(PDO::FETCH_ASSOC);
        $tableau = $pdoStatement->fetch();
        $etablissement = $this->hydrate($tableau);
        return $etablissement;
    }

}