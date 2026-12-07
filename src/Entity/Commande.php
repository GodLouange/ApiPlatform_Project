<?php

namespace App\Entity;

use ApiPlatform\Doctrine\Orm\Filter\DateFilter;
use ApiPlatform\Doctrine\Orm\Filter\OrderFilter;
use ApiPlatform\Doctrine\Orm\Filter\SearchFilter;
use ApiPlatform\Metadata\ApiFilter;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use App\Repository\CommandeRepository;
use App\State\CommandeCreateProcessor;
use App\State\CommandeStatutProcessor;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Commande passée à une table.
 *
 * Serveur : créer, voir le détail, modifier les boissons (si non payée), enregistrer le paiement.
 * Barman  : liste des commandes en cours, détail, s'attribuer une commande, la passer à "prête".
 * Serveur, barman, patron : liste des commandes sur une période (?dateCreation[after]=...&dateCreation[before]=...).
 */
#[ORM\Entity(repositoryClass: CommandeRepository::class)]
#[ApiResource(
    normalizationContext: ['groups' => ['commande:read']],
    order: ['dateCreation' => 'DESC'],
    operations: [
        // Liste sur une période : serveur, barman et patron
        new GetCollection(
            security: "is_granted('ROLE_SERVEUR') or is_granted('ROLE_BARMAN') or is_granted('ROLE_PATRON')",
            securityMessage: 'Vous n\'avez pas accès à la liste des commandes.',
            description: 'Liste des commandes. Filtrer par période avec dateCreation[after] / dateCreation[before].',
        ),
        // Liste des commandes en cours de préparation : barman
        new GetCollection(
            uriTemplate: '/commandes-en-cours',
            name: 'commandes_en_cours',
            security: "is_granted('ROLE_BARMAN')",
            securityMessage: 'Seul un barman peut voir les commandes en cours.',
            description: 'Commandes au statut "en_preparation" (barman).',
        ),
        // Détail : serveur et barman
        new Get(
            security: "is_granted('ROLE_SERVEUR') or is_granted('ROLE_BARMAN')",
            securityMessage: 'Seuls les serveurs et barmans peuvent voir le détail d\'une commande.',
        ),
        // Création : serveur (date, statut et serveur remplis automatiquement)
        new Post(
            security: "is_granted('ROLE_SERVEUR')",
            securityMessage: 'Seul un serveur peut enregistrer une commande.',
            denormalizationContext: ['groups' => ['commande:write']],
            processor: CommandeCreateProcessor::class,
        ),
        // Mise à jour des boissons : serveur, si la commande n'est pas payée
        new Patch(
            security: "is_granted('ROLE_SERVEUR') and object.getStatut() != 'payee'",
            securityMessage: 'Seul un serveur peut modifier les boissons d\'une commande non payée.',
            denormalizationContext: ['groups' => ['commande:update']],
        ),
        // Paiement : serveur, si la commande n'est pas déjà payée
        new Patch(
            uriTemplate: '/commandes/{id}/payer',
            name: 'commande_payer',
            deserialize: false,
            processor: CommandeStatutProcessor::class,
            security: "is_granted('ROLE_SERVEUR') and object.getStatut() != 'payee'",
            securityMessage: 'Seul un serveur peut enregistrer le paiement d\'une commande non payée.',
            description: 'Enregistre le paiement de la commande (statut -> payee).',
        ),
        // Attribution : le barman connecté s'attribue la commande
        new Patch(
            uriTemplate: '/commandes/{id}/attribuer',
            name: 'commande_attribuer',
            deserialize: false,
            processor: CommandeStatutProcessor::class,
            security: "is_granted('ROLE_BARMAN') and object.getStatut() == 'en_preparation'",
            securityMessage: 'Seul un barman peut s\'attribuer une commande en cours de préparation.',
            description: 'Le barman connecté s\'attribue la commande.',
        ),
        // Passage au statut "prête" : barman
        new Patch(
            uriTemplate: '/commandes/{id}/prete',
            name: 'commande_prete',
            deserialize: false,
            processor: CommandeStatutProcessor::class,
            security: "is_granted('ROLE_BARMAN') and object.getStatut() == 'en_preparation'",
            securityMessage: 'Seul un barman peut passer une commande en préparation au statut prête.',
            description: 'Passe la commande au statut "prete".',
        ),
    ],
)]
#[ApiFilter(DateFilter::class, properties: ['dateCreation'])]
#[ApiFilter(SearchFilter::class, properties: ['statut' => 'exact', 'numeroTable' => 'exact'])]
#[ApiFilter(OrderFilter::class, properties: ['dateCreation', 'numeroTable'])]
class Commande
{
    public const STATUT_EN_PREPARATION = 'en_preparation';
    public const STATUT_PRETE = 'prete';
    public const STATUT_PAYEE = 'payee';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['commande:read'])]
    private ?int $id = null;

    /** Remplie automatiquement à la création (constructeur). */
    #[ORM\Column]
    #[Groups(['commande:read'])]
    private ?\DateTimeImmutable $dateCreation = null;

    /** @var Collection<int, Boisson> */
    #[ORM\ManyToMany(targetEntity: Boisson::class)]
    #[ORM\JoinTable(name: 'commande_boisson')]
    #[ORM\JoinColumn(onDelete: 'CASCADE')]
    #[ORM\InverseJoinColumn(onDelete: 'CASCADE')]
    #[Assert\Count(min: 1, minMessage: 'Une commande doit contenir au moins une boisson.')]
    #[Groups(['commande:read', 'commande:write', 'commande:update'])]
    private Collection $boissons;

    #[ORM\Column]
    #[Assert\NotNull(message: 'Le numéro de table est obligatoire.')]
    #[Assert\Positive(message: 'Le numéro de table doit être positif.')]
    #[Groups(['commande:read', 'commande:write'])]
    private ?int $numeroTable = null;

    /** Attribué automatiquement au serveur connecté lors de la création. */
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    #[Groups(['commande:read'])]
    private ?User $serveur = null;

    /** Barman qui s'est attribué la commande. */
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    #[Groups(['commande:read'])]
    private ?User $barman = null;

    /** en_preparation | prete | payee */
    #[ORM\Column(length: 20)]
    #[Assert\Choice(choices: [self::STATUT_EN_PREPARATION, self::STATUT_PRETE, self::STATUT_PAYEE])]
    #[Groups(['commande:read'])]
    private string $statut = self::STATUT_EN_PREPARATION;

    public function __construct()
    {
        $this->boissons = new ArrayCollection();
        $this->dateCreation = new \DateTimeImmutable();
        $this->statut = self::STATUT_EN_PREPARATION;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDateCreation(): ?\DateTimeImmutable
    {
        return $this->dateCreation;
    }

    /**
     * @return Collection<int, Boisson>
     */
    public function getBoissons(): Collection
    {
        return $this->boissons;
    }

    public function addBoisson(Boisson $boisson): static
    {
        if (!$this->boissons->contains($boisson)) {
            $this->boissons->add($boisson);
        }

        return $this;
    }

    public function removeBoisson(Boisson $boisson): static
    {
        $this->boissons->removeElement($boisson);

        return $this;
    }

    public function getNumeroTable(): ?int
    {
        return $this->numeroTable;
    }

    public function setNumeroTable(int $numeroTable): static
    {
        $this->numeroTable = $numeroTable;

        return $this;
    }

    public function getServeur(): ?User
    {
        return $this->serveur;
    }

    public function setServeur(?User $serveur): static
    {
        $this->serveur = $serveur;

        return $this;
    }

    public function getBarman(): ?User
    {
        return $this->barman;
    }

    public function setBarman(?User $barman): static
    {
        $this->barman = $barman;

        return $this;
    }

    public function getStatut(): string
    {
        return $this->statut;
    }

    public function setStatut(string $statut): static
    {
        $this->statut = $statut;

        return $this;
    }

    /** Montant total de la commande (calculé, non stocké). */
    #[Groups(['commande:read'])]
    public function getTotal(): float
    {
        $total = 0.0;
        foreach ($this->boissons as $boisson) {
            $total += (float) $boisson->getPrix();
        }

        return round($total, 2);
    }
}
