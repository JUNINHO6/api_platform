<?php

declare(strict_types=1);

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use App\Repository\BoissonRepository;
use App\State\SupprimerBoissonProcessor;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: BoissonRepository::class)]
#[ApiResource(
    operations: [
        new GetCollection(
            uriTemplate: '/carte',
            security: "not is_granted('IS_AUTHENTICATED_FULLY')",
            securityMessage: 'La carte est réservée aux clients non authentifiés.',
            order: ['nom' => 'ASC'],
        ),
        new Get(
            uriTemplate: '/carte/{id}',
            requirements: ['id' => '\d+'],
            security: "not is_granted('IS_AUTHENTICATED_FULLY')",
            securityMessage: 'La carte est réservée aux clients non authentifiés.',
        ),
        new GetCollection(
            security: "is_granted('ROLE_BARMAN')",
            securityMessage: 'Seul un barman peut lister les boissons.',
            order: ['nom' => 'ASC'],
        ),
        new Get(
            requirements: ['id' => '\d+'],
            security: "is_granted('ROLE_BARMAN')",
            securityMessage: 'Seul un barman peut consulter une boisson.',
        ),
        new Post(
            security: "is_granted('ROLE_BARMAN')",
            securityMessage: 'Seul un barman peut créer une boisson.',
        ),
        new Patch(
            requirements: ['id' => '\d+'],
            security: "is_granted('ROLE_BARMAN')",
            securityMessage: 'Seul un barman peut modifier une boisson.',
        ),
        new Delete(
            requirements: ['id' => '\d+'],
            security: "is_granted('ROLE_BARMAN')",
            securityMessage: 'Seul un barman peut supprimer une boisson.',
            processor: SupprimerBoissonProcessor::class,
        ),
    ],
    normalizationContext: ['groups' => ['boisson:read']],
    denormalizationContext: ['groups' => ['boisson:write']],
)]
class Boisson
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['boisson:read', 'commande:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 120, unique: true)]
    #[Assert\NotBlank(message: 'Le nom est obligatoire.')]
    #[Assert\Length(max: 120)]
    #[Groups(['boisson:read', 'boisson:write', 'commande:read'])]
    private string $nom = '';

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    #[Assert\NotBlank(message: 'Le prix est obligatoire.')]
    #[Assert\Positive(message: 'Le prix doit être supérieur à 0.')]
    #[Assert\Regex(pattern: '/^\d+(\.\d{1,2})?$/', message: 'Le prix doit être un nombre positif avec au plus 2 décimales.')]
    #[Groups(['boisson:read', 'boisson:write', 'commande:read'])]
    private string $prix = '';

    #[ORM\OneToOne(cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(message: 'La photo est obligatoire.')]
    #[Assert\Valid]
    #[Groups(['boisson:read', 'boisson:write', 'commande:read'])]
    private ?Media $photo = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNom(): string
    {
        return $this->nom;
    }

    public function setNom(string $nom): void
    {
        $this->nom = trim($nom);
    }

    public function getPrix(): string
    {
        if ('' === $this->prix) {
            return $this->prix;
        }

        return number_format((float) $this->prix, 2, '.', '');
    }

    public function setPrix(string|int|float $prix): void
    {
        if (\is_int($prix) || \is_float($prix)) {
            $prix = number_format($prix, 2, '.', '');
        }

        $this->prix = trim($prix);
    }

    public function getPhoto(): ?Media
    {
        return $this->photo;
    }

    public function setPhoto(?Media $photo): void
    {
        $this->photo = $photo;
    }
}
