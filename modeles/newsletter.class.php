<?php

class Newsletter
{
    // À mettre à jour (date du jour) à chaque modification significative de la page RGPD
    public const VERSION_POLITIQUE = '2026-11-11';

    public const FONCTIONS = [
        'etudiant'  => 'Étudiant(e)',
        'personnel' => "Personnel d'éducation",
    ];

    private string $email;
    private string $nomPrenom;
    private string $fonction;
    private string $dateConsentement;
    private string $versionPolitique;
    private string $token;

    public function __construct(string $email, string $nomPrenom, string $fonction, ?string $dateConsentement = null, ?string $versionPolitique = null, ?string $token = null)
    {
        $this->email = strtolower(trim($email));
        $this->nomPrenom = trim($nomPrenom);
        $this->fonction = $fonction;
        $this->dateConsentement = $dateConsentement ?? date('c');
        $this->versionPolitique = $versionPolitique ?? self::VERSION_POLITIQUE;
        $this->token = $token ?? bin2hex(random_bytes(32));
    }

    public function getEmail(): string { return $this->email; }
    public function getNomPrenom(): string { return $this->nomPrenom; }
    public function getFonction(): string { return $this->fonction; }
    public function getDateConsentement(): string { return $this->dateConsentement; }
    public function getVersionPolitique(): string { return $this->versionPolitique; }
    public function getToken(): string { return $this->token; }

    public function toArray(): array
    {
        return [
            'email' => $this->email,
            'nomPrenom' => $this->nomPrenom,
            'fonction' => $this->fonction,
            'dateConsentement' => $this->dateConsentement,
            'versionPolitique' => $this->versionPolitique,
            'token' => $this->token,
        ];
    }

    public static function fromArray(array $d): self
    {
        return new self(
            $d['email'],
            $d['nomPrenom'] ?? '',
            $d['fonction'],
            $d['dateConsentement'],
            $d['versionPolitique'],
            $d['token']
        );
    }
}
