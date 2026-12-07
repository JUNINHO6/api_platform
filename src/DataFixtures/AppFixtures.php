<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Entity\Boisson;
use App\Entity\Commande;
use App\Entity\Media;
use App\Entity\User;
use App\Enum\Role;
use App\Enum\StatutCommande;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    public function __construct(private readonly UserPasswordHasherInterface $passwordHasher)
    {
    }

    public function load(ObjectManager $manager): void
    {
        $patron = $this->utilisateur('patron@bar.test', 'Patron1234', Role::PATRON);
        $barman = $this->utilisateur('barman@bar.test', 'Barman1234', Role::BARMAN);
        $serveur = $this->utilisateur('serveur@bar.test', 'Serveur1234', Role::SERVEUR);
        $manager->persist($patron);
        $manager->persist($barman);
        $manager->persist($serveur);

        $biere = $this->boisson('Bière pression', '4.50', 'images/biere.svg');
        $cafe = $this->boisson('Café', '2.00', 'images/cafe.svg');
        $vin = $this->boisson('Vin rouge', '5.00', 'images/vin.svg');
        $manager->persist($biere);
        $manager->persist($cafe);
        $manager->persist($vin);

        $enCours = new Commande();
        $enCours->setCreatedAt(new \DateTimeImmutable('-1 hour'));
        $enCours->setNumeroTable(7);
        $enCours->setServeur($serveur);
        $enCours->setStatut(StatutCommande::EnCoursDePreparation);
        $enCours->addBoisson($biere);
        $enCours->addBoisson($cafe);
        $manager->persist($enCours);

        $payee = new Commande();
        $payee->setCreatedAt(new \DateTimeImmutable('-10 days'));
        $payee->setNumeroTable(2);
        $payee->setServeur($serveur);
        $payee->setBarman($barman);
        $payee->setStatut(StatutCommande::Payee);
        $payee->setDatePaiement(new \DateTimeImmutable('-10 days'));
        $payee->addBoisson($vin);
        $manager->persist($payee);

        $manager->flush();
    }

    private function utilisateur(string $email, string $password, string $role): User
    {
        $user = new User();
        $user->setEmail($email);
        $user->setRole($role);
        $user->setPassword($this->passwordHasher->hashPassword($user, $password));

        return $user;
    }

    private function boisson(string $nom, string $prix, string $chemin): Boisson
    {
        $media = new Media();
        $media->setChemin($chemin);

        $boisson = new Boisson();
        $boisson->setNom($nom);
        $boisson->setPrix($prix);
        $boisson->setPhoto($media);

        return $boisson;
    }
}
