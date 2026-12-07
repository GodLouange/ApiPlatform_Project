<?php

namespace App\Entity;

use ApiPlatform\Doctrine\Orm\Filter\SearchFilter;
use ApiPlatform\Metadata\ApiFilter;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use App\Repository\UserRepository;
use App\State\UserPasswordHasherProcessor;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Personnel du bar : patron, barmans et serveurs.
 *
 * Toutes les routes /api/users sont réservées au patron.
 * Le patron ne peut créer que des serveurs et des barmans (le patron est créé en ligne de commande).
 * Les comptes patron n'apparaissent jamais dans /api/users (voir App\Doctrine\UserSansPatronExtension).
 */
#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: 'utilisateur')]
#[UniqueEntity(fields: ['username'], message: 'Cet identifiant est déjà utilisé.')]
#[ApiResource(
    normalizationContext: ['groups' => ['user:read']],
    denormalizationContext: ['groups' => ['user:write']],
    operations: [
        new GetCollection(
            security: "is_granted('ROLE_PATRON')",
            securityMessage: 'Seul le patron peut lister le personnel.',
        ),
        new Get(
            security: "is_granted('ROLE_PATRON')",
            securityMessage: 'Seul le patron peut voir le détail d\'un membre du personnel.',
        ),
        new Post(
            security: "is_granted('ROLE_PATRON')",
            securityMessage: 'Seul le patron peut créer des serveurs et des barmans.',
            processor: UserPasswordHasherProcessor::class,
            validationContext: ['groups' => ['Default', 'user:create']],
        ),
        new Patch(
            security: "is_granted('ROLE_PATRON')",
            securityMessage: 'Seul le patron peut modifier un membre du personnel.',
            processor: UserPasswordHasherProcessor::class,
        ),
        new Delete(
            security: "is_granted('ROLE_PATRON')",
            securityMessage: 'Seul le patron peut supprimer un membre du personnel.',
        ),
    ],
)]
#[ApiFilter(SearchFilter::class, properties: ['role' => 'exact', 'username' => 'partial'])]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    public const ROLE_PATRON = 'ROLE_PATRON';
    public const ROLE_BARMAN = 'ROLE_BARMAN';
    public const ROLE_SERVEUR = 'ROLE_SERVEUR';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['user:read', 'commande:read'])]
    private ?int $id = null;

    /** Identifiant unique de connexion. */
    #[ORM\Column(length: 180, unique: true)]
    #[Assert\NotBlank(message: 'L\'identifiant est obligatoire.')]
    #[Assert\Length(min: 3, max: 180)]
    #[Groups(['user:read', 'user:write', 'commande:read'])]
    private ?string $username = null;

    /** Rôle unique : ROLE_SERVEUR ou ROLE_BARMAN (ROLE_PATRON uniquement via la commande app:create-patron). */
    #[ORM\Column(length: 30)]
    #[Assert\NotBlank(message: 'Le rôle est obligatoire.')]
    #[Assert\Choice(choices: [self::ROLE_SERVEUR, self::ROLE_BARMAN], message: 'Le rôle doit être ROLE_SERVEUR ou ROLE_BARMAN.')]
    #[Groups(['user:read', 'user:write'])]
    private ?string $role = null;

    /** Mot de passe hashé. */
    #[ORM\Column]
    private ?string $password = null;

    /** Mot de passe en clair reçu par l'API (jamais enregistré). */
    #[Assert\NotBlank(message: 'Le mot de passe est obligatoire.', groups: ['user:create'])]
    #[Assert\Length(min: 6, minMessage: 'Le mot de passe doit faire au moins 6 caractères.')]
    #[Groups(['user:write'])]
    private ?string $plainPassword = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUsername(): ?string
    {
        return $this->username;
    }

    public function setUsername(string $username): static
    {
        $this->username = $username;

        return $this;
    }

    public function getUserIdentifier(): string
    {
        return (string) $this->username;
    }

    public function getRole(): ?string
    {
        return $this->role;
    }

    public function setRole(string $role): static
    {
        $this->role = $role;

        return $this;
    }

    /**
     * @return list<string>
     */
    public function getRoles(): array
    {
        return $this->role ? [$this->role] : [];
    }

    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function setPassword(string $password): static
    {
        $this->password = $password;

        return $this;
    }

    public function getPlainPassword(): ?string
    {
        return $this->plainPassword;
    }

    public function setPlainPassword(?string $plainPassword): static
    {
        $this->plainPassword = $plainPassword;

        return $this;
    }

    public function eraseCredentials(): void
    {
        $this->plainPassword = null;
    }
}
