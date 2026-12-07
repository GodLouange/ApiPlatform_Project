<?php

namespace App\Command;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Le patron ne peut pas être créé via l'API : on le crée avec
 *   php bin/console app:create-patron patron patron123
 */
#[AsCommand(name: 'app:create-patron', description: 'Crée le compte du patron (ROLE_PATRON)')]
final class CreatePatronCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly UserRepository $userRepository,
        private readonly UserPasswordHasherInterface $passwordHasher,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('username', InputArgument::OPTIONAL, 'Identifiant du patron', 'patron')
            ->addArgument('password', InputArgument::OPTIONAL, 'Mot de passe du patron', 'patron123');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $username = (string) $input->getArgument('username');
        $password = (string) $input->getArgument('password');

        if ($this->userRepository->findOneBy(['username' => $username])) {
            $io->warning(\sprintf('L\'utilisateur "%s" existe déjà.', $username));

            return Command::SUCCESS;
        }

        $patron = (new User())
            ->setUsername($username)
            ->setRole(User::ROLE_PATRON);
        $patron->setPassword($this->passwordHasher->hashPassword($patron, $password));

        $this->em->persist($patron);
        $this->em->flush();

        $io->success(\sprintf('Patron "%s" créé.', $username));

        return Command::SUCCESS;
    }
}
