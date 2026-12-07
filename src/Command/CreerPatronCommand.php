<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\User;
use App\Enum\Role;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(
    name: 'app:creer-patron',
    description: 'Crée un compte patron. Ce rôle ne peut pas être créé par l\'API.',
)]
final class CreerPatronCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly UserRepository $users,
        private readonly UserPasswordHasherInterface $passwordHasher,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('email', InputArgument::REQUIRED, 'Identifiant (email) du patron')
            ->addArgument('password', InputArgument::REQUIRED, 'Mot de passe (8 caractères minimum)');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $email = strtolower(trim((string) $input->getArgument('email')));
        $password = (string) $input->getArgument('password');

        if (!filter_var($email, \FILTER_VALIDATE_EMAIL)) {
            $io->error('L\'identifiant doit être une adresse email valide.');

            return Command::FAILURE;
        }

        if (strlen($password) < 8) {
            $io->error('Le mot de passe doit contenir au moins 8 caractères.');

            return Command::FAILURE;
        }

        if (null !== $this->users->findOneBy(['email' => $email])) {
            $io->error('Cet identifiant est déjà utilisé.');

            return Command::FAILURE;
        }

        $patron = new User();
        $patron->setEmail($email);
        $patron->setRole(Role::PATRON);
        $patron->setPassword($this->passwordHasher->hashPassword($patron, $password));
        $this->entityManager->persist($patron);
        $this->entityManager->flush();

        $io->success(sprintf('Patron %s créé.', $email));

        return Command::SUCCESS;
    }
}
