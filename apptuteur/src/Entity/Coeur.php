<?php

namespace App\Entity;

use App\Repository\CoeurRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: CoeurRepository::class)]
class Coeur
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Profil $emmetteur = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Profil $destinataire = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $dateEnvoi = null;

    public function __construct()
    {
        $this->dateEnvoi = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmmetteur(): ?Profil
    {
        return $this->emmetteur;
    }

    public function setEmmetteur(?Profil $emmetteur): static
    {
        $this->emmetteur = $emmetteur;

        return $this;
    }

    public function getDestinataire(): ?Profil
    {
        return $this->destinataire;
    }

    public function setDestinataire(?Profil $destinataire): static
    {
        $this->destinataire = $destinataire;

        return $this;
    }

    public function getDateEnvoi(): ?\DateTimeImmutable
    {
        return $this->dateEnvoi;
    }

    public function setDateEnvoi(\DateTimeImmutable $dateEnvoi): static
    {
        $this->dateEnvoi = $dateEnvoi;

        return $this;
    }
}
