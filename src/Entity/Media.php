<?php

declare(strict_types=1);

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use App\Repository\MediaRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: MediaRepository::class)]
#[ApiResource(
    operations: [
        new GetCollection(
            security: "is_granted('ROLE_BARMAN')",
            securityMessage: 'Seul un barman peut lister les médias.',
        ),
        new Get(
            security: "is_granted('ROLE_BARMAN')",
            securityMessage: 'Seul un barman peut consulter un média.',
        ),
        new Post(
            security: "is_granted('ROLE_BARMAN')",
            securityMessage: 'Seul un barman peut créer un média.',
        ),
    ],
    normalizationContext: ['groups' => ['media:read']],
    denormalizationContext: ['groups' => ['media:write']],
)]
class Media
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['media:read', 'boisson:read', 'commande:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'Le chemin du média est obligatoire.')]
    #[Assert\Length(max: 255, maxMessage: 'Le chemin ne peut pas dépasser {{ limit }} caractères.')]
    #[Groups(['media:read', 'media:write', 'boisson:read', 'boisson:write', 'commande:read'])]
    private string $chemin = '';

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getChemin(): string
    {
        return $this->chemin;
    }

    public function setChemin(string $chemin): void
    {
        $this->chemin = trim($chemin);
    }
}
