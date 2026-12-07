<?php

declare(strict_types=1);

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use App\Enum\Role;
use App\Repository\UserRepository;
use App\State\SupprimerPersonnelProcessor;
use App\State\UserProcessor;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: 'app_user')]
#[ORM\UniqueConstraint(name: 'uniq_user_email', columns: ['email'])]
#[UniqueEntity(fields: ['email'], message: 'Cet identifiant est déjà utilisé.')]
#[ApiResource(
    operations: [
        new GetCollection(
            security: "is_granted('ROLE_PATRON')",
            securityMessage: 'Seul le patron peut lister les serveurs et les barmans.',
            order: ['email' => 'ASC'],
        ),
        new Get(
            requirements: ['id' => '\d+'],
            security: "is_granted('ROLE_PATRON')",
            securityMessage: 'Seul le patron peut consulter un serveur ou un barman.',
        ),
        new Post(
            security: "is_granted('ROLE_PATRON')",
            securityMessage: 'Seul le patron peut créer un serveur ou un barman.',
            processor: UserProcessor::class,
            validationContext: ['groups' => ['Default', 'user:create']],
        ),
        new Patch(
            requirements: ['id' => '\d+'],
            security: "is_granted('ROLE_PATRON')",
            securityMessage: 'Seul le patron peut modifier un serveur ou un barman.',
            processor: UserProcessor::class,
            validationContext: ['groups' => ['Default', 'user:update']],
        ),
        new Delete(
            requirements: ['id' => '\d+'],
            security: "is_granted('ROLE_PATRON')",
            securityMessage: 'Seul le patron peut supprimer un serveur ou un barman.',
            processor: SupprimerPersonnelProcessor::class,
        ),
    ],
    normalizationContext: ['groups' => ['user:read']],
    denormalizationContext: ['groups' => ['user:write']],
)]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['user:read', 'commande:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 180)]
    #[Assert\NotBlank(message: "L'identifiant est obligatoire.")]
    #[Assert\Email(message: "L'identifiant doit être une adresse email valide.")]
    #[Groups(['user:read', 'user:write', 'commande:read'])]
    private string $email = '';

    #[ORM\Column(length: 255)]
    private string $password = '';

    #[Assert\NotBlank(message: 'Le mot de passe est obligatoire.', groups: ['user:create'])]
    #[Assert\Length(
        min: 8,
        minMessage: 'Le mot de passe doit contenir au moins {{ limit }} caractères.',
        groups: ['user:create', 'user:update'],
    )]
    #[Groups(['user:write'])]
    private ?string $plainPassword = null;

    #[ORM\Column(length: 32)]
    #[Assert\NotBlank(message: 'Le rôle est obligatoire.')]
    #[Assert\Choice(choices: Role::GERES_PAR_LE_PATRON, message: 'Le rôle doit être ROLE_SERVEUR ou ROLE_BARMAN.')]
    #[Groups(['user:read', 'user:write', 'commande:read'])]
    private string $role = '';

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function setEmail(string $email): void
    {
        $this->email = strtolower(trim($email));
    }

    public function getUserIdentifier(): string
    {
        return $this->email;
    }

    public function getPassword(): string
    {
        return $this->password;
    }

    public function setPassword(string $password): void
    {
        $this->password = $password;
    }

    public function getPlainPassword(): ?string
    {
        return $this->plainPassword;
    }

    public function setPlainPassword(?string $plainPassword): void
    {
        $this->plainPassword = $plainPassword;
    }

    public function getRole(): string
    {
        return $this->role;
    }

    public function setRole(string $role): void
    {
        $this->role = $role;
    }

    public function getRoles(): array
    {
        return [$this->role];
    }

    public function eraseCredentials(): void
    {
        $this->plainPassword = null;
    }
}
