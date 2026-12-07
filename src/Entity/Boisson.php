<?php

namespace App\Entity;

use ApiPlatform\Doctrine\Orm\Filter\OrderFilter;
use ApiPlatform\Doctrine\Orm\Filter\SearchFilter;
use ApiPlatform\Metadata\ApiFilter;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use App\Repository\BoissonRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Boisson de la carte du bar.
 *
 * Gestion (création, modification, suppression) : barman uniquement.
 * Lecture : tout le personnel (le serveur en a besoin pour passer les commandes).
 */
#[ORM\Entity(repositoryClass: BoissonRepository::class)]
#[ApiResource(
    normalizationContext: ['groups' => ['boisson:read']],
    denormalizationContext: ['groups' => ['boisson:write']],
    forceEager: false,
    operations: [
        new GetCollection(
            security: "is_granted('ROLE_BARMAN') or is_granted('ROLE_SERVEUR') or is_granted('ROLE_PATRON')",
            securityMessage: 'Vous devez être connecté pour voir les boissons.',
        ),
        new Get(
            security: "is_granted('ROLE_BARMAN') or is_granted('ROLE_SERVEUR') or is_granted('ROLE_PATRON')",
            securityMessage: 'Vous devez être connecté pour voir cette boisson.',
        ),
        new Post(
            security: "is_granted('ROLE_BARMAN')",
            securityMessage: 'Seul un barman peut créer une boisson.',
        ),
        new Patch(
            security: "is_granted('ROLE_BARMAN')",
            securityMessage: 'Seul un barman peut modifier une boisson.',
        ),
        new Delete(
            security: "is_granted('ROLE_BARMAN')",
            securityMessage: 'Seul un barman peut supprimer une boisson.',
        ),
    ],
)]
#[ApiFilter(SearchFilter::class, properties: ['nom' => 'partial'])]
#[ApiFilter(OrderFilter::class, properties: ['nom', 'prix'])]
class Boisson
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['boisson:read', 'commande:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank(message: 'Le nom est obligatoire.')]
    #[Assert\Length(max: 100)]
    #[Groups(['boisson:read', 'boisson:write', 'commande:read'])]
    private ?string $nom = null;

    #[ORM\Column]
    #[Assert\NotNull(message: 'Le prix est obligatoire.')]
    #[Assert\Positive(message: 'Le prix doit être positif.')]
    #[Groups(['boisson:read', 'boisson:write', 'commande:read'])]
    private ?float $prix = null;

    /** Photo de la boisson : on envoie l'IRI du média, ex : "/api/medias/1". */
    #[ORM\OneToOne(cascade: ['persist', 'remove'])]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    #[Groups(['boisson:read', 'boisson:write'])]
    private ?Media $photo = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNom(): ?string
    {
        return $this->nom;
    }

    public function setNom(string $nom): static
    {
        $this->nom = $nom;

        return $this;
    }

    public function getPrix(): ?float
    {
        return $this->prix;
    }

    public function setPrix(float $prix): static
    {
        $this->prix = $prix;

        return $this;
    }

    public function getPhoto(): ?Media
    {
        return $this->photo;
    }

    public function setPhoto(?Media $photo): static
    {
        $this->photo = $photo;

        return $this;
    }
}
