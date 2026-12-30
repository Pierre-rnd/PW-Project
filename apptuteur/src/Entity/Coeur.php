<?php

namespace App\Entity;

use App\Repository\CoeurRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * Un coeur envoyé par un profil (émetteur) à un autre (destinataire).
 * Si l'un des deux profils est supprimé, le coeur l'est aussi (CASCADE).
 */
#[ORM\Entity(repositoryClass: CoeurRepository::class)]
class Coeur
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Profil $emetteur = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Profil $destinataire = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $dateEnvoi = null;

    /**
     * La date d'envoi est celle de la création du coeur.
     */
    public function __construct()
    {
        $this->dateEnvoi = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmetteur(): ?Profil
    {
        return $this->emetteur;
    }

    public function setEmetteur(?Profil $emetteur): static
    {
        $this->emetteur = $emetteur;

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
