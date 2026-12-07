<?php

declare(strict_types=1);

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\QueryParameter;
use App\Enum\StatutCommande;
use App\Repository\CommandeRepository;
use App\State\AttribuerCommandeProcessor;
use App\State\CommandesEnCoursProvider;
use App\State\CommandesPeriodeProvider;
use App\State\CreerCommandeProcessor;
use App\State\MarquerPreteProcessor;
use App\State\ModifierBoissonsProcessor;
use App\State\PayerCommandeProcessor;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: CommandeRepository::class)]
#[ORM\Index(name: 'idx_commande_statut', columns: ['statut'])]
#[ORM\Index(name: 'idx_commande_created_at', columns: ['created_at'])]
#[ApiResource(
    operations: [
        new Post(
            security: "is_granted('ROLE_SERVEUR')",
            securityMessage: 'Seul un serveur peut enregistrer une commande.',
            processor: CreerCommandeProcessor::class,
            denormalizationContext: ['groups' => ['commande:create']],
        ),
        new Get(
            requirements: ['id' => '\d+'],
            security: "is_granted('ROLE_SERVEUR') or is_granted('ROLE_BARMAN') or is_granted('ROLE_PATRON')",
            securityMessage: 'Seuls les serveurs, les barmans et le patron peuvent consulter une commande.',
        ),
        new Patch(
            uriTemplate: '/commandes/{id}/boissons',
            requirements: ['id' => '\d+'],
            read: true,
            security: "is_granted('ROLE_SERVEUR')",
            securityMessage: 'Seul un serveur peut modifier les boissons d\'une commande.',
            processor: ModifierBoissonsProcessor::class,
            denormalizationContext: ['groups' => ['commande:boissons']],
        ),
        new Post(
            uriTemplate: '/commandes/{id}/payer',
            requirements: ['id' => '\d+'],
            read: true,
            deserialize: false,
            validate: false,
            input: false,
            status: 200,
            security: "is_granted('ROLE_SERVEUR')",
            securityMessage: 'Seul un serveur peut enregistrer le paiement d\'une commande.',
            processor: PayerCommandeProcessor::class,
        ),
        new GetCollection(
            uriTemplate: '/commandes/en-cours',
            routePriority: 10,
            paginationEnabled: false,
            security: "is_granted('ROLE_BARMAN')",
            securityMessage: 'Seul un barman peut consulter les commandes en cours de préparation.',
            provider: CommandesEnCoursProvider::class,
        ),
        new Post(
            uriTemplate: '/commandes/{id}/attribuer',
            requirements: ['id' => '\d+'],
            read: true,
            deserialize: false,
            validate: false,
            input: false,
            status: 200,
            security: "is_granted('ROLE_BARMAN')",
            securityMessage: 'Seul un barman peut s\'attribuer une commande.',
            processor: AttribuerCommandeProcessor::class,
        ),
        new Post(
            uriTemplate: '/commandes/{id}/prete',
            requirements: ['id' => '\d+'],
            read: true,
            deserialize: false,
            validate: false,
            input: false,
            status: 200,
            security: "is_granted('ROLE_BARMAN')",
            securityMessage: 'Seul un barman peut marquer une commande comme prête.',
            processor: MarquerPreteProcessor::class,
        ),
        new GetCollection(
            uriTemplate: '/commandes/periode',
            routePriority: 10,
            paginationEnabled: false,
            security: "is_granted('ROLE_SERVEUR') or is_granted('ROLE_BARMAN') or is_granted('ROLE_PATRON')",
            securityMessage: 'Seuls les serveurs, les barmans et le patron peuvent consulter les commandes sur une période.',
            provider: CommandesPeriodeProvider::class,
            parameters: [
                'debut' => new QueryParameter(
                    key: 'debut',
                    required: true,
                    description: 'Début de période, au format AAAA-MM-JJ ou ISO 8601.',
                    schema: ['type' => 'string', 'example' => '2026-12-01'],
                ),
                'fin' => new QueryParameter(
                    key: 'fin',
                    required: true,
                    description: 'Fin de période, au format AAAA-MM-JJ ou ISO 8601. Une date seule inclut toute la journée.',
                    schema: ['type' => 'string', 'example' => '2026-12-01'],
                ),
            ],
        ),
    ],
    normalizationContext: ['groups' => ['commande:read']],
)]
class Commande
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['commande:read'])]
    private ?int $id = null;

    #[ORM\Column]
    #[Groups(['commande:read'])]
    private ?\DateTimeImmutable $createdAt = null;

    /**
     * @var Collection<int, Boisson>
     */
    #[ORM\ManyToMany(targetEntity: Boisson::class)]
    #[ORM\JoinTable(name: 'commande_boisson')]
    #[Assert\Count(min: 1, minMessage: 'La commande doit contenir au moins une boisson.')]
    #[Groups(['commande:read', 'commande:create', 'commande:boissons'])]
    private Collection $boissons;

    #[ORM\Column]
    #[Assert\NotNull(message: 'Le numéro de table est obligatoire.')]
    #[Assert\Positive(message: 'Le numéro de table doit être supérieur à 0.')]
    #[Groups(['commande:read', 'commande:create'])]
    private ?int $numeroTable = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['commande:read'])]
    private ?User $serveur = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: true)]
    #[Groups(['commande:read'])]
    private ?User $barman = null;

    #[ORM\Column(enumType: StatutCommande::class, length: 32)]
    #[Groups(['commande:read'])]
    private ?StatutCommande $statut = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['commande:read'])]
    private ?\DateTimeImmutable $datePaiement = null;

    public function __construct()
    {
        $this->boissons = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): void
    {
        $this->createdAt = $createdAt;
    }

    /**
     * @return Collection<int, Boisson>
     */
    public function getBoissons(): Collection
    {
        return $this->boissons;
    }

    /**
     * @param iterable<Boisson> $boissons
     */
    public function setBoissons(iterable $boissons): void
    {
        $this->boissons->clear();
        foreach ($boissons as $boisson) {
            $this->addBoisson($boisson);
        }
    }

    public function addBoisson(Boisson $boisson): void
    {
        if (!$this->boissons->contains($boisson)) {
            $this->boissons->add($boisson);
        }
    }

    public function removeBoisson(Boisson $boisson): void
    {
        $this->boissons->removeElement($boisson);
    }

    public function getNumeroTable(): ?int
    {
        return $this->numeroTable;
    }

    public function setNumeroTable(int $numeroTable): void
    {
        $this->numeroTable = $numeroTable;
    }

    public function getServeur(): ?User
    {
        return $this->serveur;
    }

    public function setServeur(User $serveur): void
    {
        $this->serveur = $serveur;
    }

    public function getBarman(): ?User
    {
        return $this->barman;
    }

    public function setBarman(?User $barman): void
    {
        $this->barman = $barman;
    }

    public function getStatut(): ?StatutCommande
    {
        return $this->statut;
    }

    public function setStatut(StatutCommande $statut): void
    {
        $this->statut = $statut;
    }

    public function getDatePaiement(): ?\DateTimeImmutable
    {
        return $this->datePaiement;
    }

    public function setDatePaiement(?\DateTimeImmutable $datePaiement): void
    {
        $this->datePaiement = $datePaiement;
    }
}
