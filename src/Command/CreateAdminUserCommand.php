<?php

namespace App\Command;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(
    name: 'app:create-admin',
    description: 'Crée un utilisateur administrateur',
)]
class CreateAdminUserCommand extends Command
{
    public function __construct(
        private EntityManagerInterface $em,
        private UserPasswordHasherInterface $hasher,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('email',    InputArgument::OPTIONAL, 'Email de l\'admin')
            ->addArgument('password', InputArgument::OPTIONAL, 'Mot de passe')
            ->addArgument('name',     InputArgument::OPTIONAL, 'Nom complet');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $io->title('Création d\'un administrateur FlowDesk');

        $email    = $input->getArgument('email')    ?? $io->ask('Email', 'admin@flowdesk.local');
        $password = $input->getArgument('password') ?? $io->askHidden('Mot de passe');
        $name     = $input->getArgument('name')     ?? $io->ask('Nom complet', 'Administrateur');

        // Vérifier si l'email existe déjà
        $existing = $this->em->getRepository(User::class)->findOneBy(['email' => $email]);
        if ($existing) {
            $io->error("Un utilisateur avec l'email $email existe déjà.");
            return Command::FAILURE;
        }

        $user = new User();
        $user->setEmail($email);
        $user->setFullName($name);
        $user->setRoles(['ROLE_ADMIN']);
        $user->setPassword($this->hasher->hashPassword($user, $password));

        $this->em->persist($user);
        $this->em->flush();

        $io->success("Administrateur créé avec succès !");
        $io->table(['Champ', 'Valeur'], [
            ['Email',    $email],
            ['Nom',      $name],
            ['Rôle',     'ROLE_ADMIN'],
        ]);

        return Command::SUCCESS;
    }
}