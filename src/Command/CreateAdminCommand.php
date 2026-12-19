<?php

namespace App\Command;

use App\Entity\User;
use App\Repository\UserRepository;
use App\Security\PasswordPolicy;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * Creates an administrator account from the command line.
 *
 * The password is typed in a hidden prompt, so it is never written
 * in the source code nor in the Git repository.
 *
 * Usage: php bin/console app:create-admin
 */
#[AsCommand(name: 'app:create-admin', description: 'Create an administrator account')]
final class CreateAdminCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly UserRepository $userRepository,
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly ValidatorInterface $validator,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $io->title('Knowledge Learning - administrator creation');

        $email = $io->ask('Email', null, function (?string $value): string {
            $errors = $this->validator->validate($value, [new Assert\NotBlank(), new Assert\Email()]);
            if (count($errors) > 0) {
                throw new \RuntimeException((string) $errors->get(0)->getMessage());
            }
            if (null !== $this->userRepository->findOneByEmail((string) $value)) {
                throw new \RuntimeException('A user already exists with this email.');
            }

            return (string) $value;
        });

        $firstName = $io->ask('First name', 'Admin');
        $lastName = $io->ask('Last name', 'Knowledge');

        $plainPassword = $io->askHidden(
            sprintf('Password (%d+ chars, upper, lower, digit, special)', PasswordPolicy::MIN_LENGTH),
            function (?string $value): string {
                $errors = $this->validator->validate($value, PasswordPolicy::constraints());
                if (count($errors) > 0) {
                    throw new \RuntimeException((string) $errors->get(0)->getMessage());
                }

                return (string) $value;
            }
        );

        $admin = (new User())
            ->setEmail($email)
            ->setFirstName($firstName)
            ->setLastName($lastName)
            ->setRoles([User::ROLE_ADMIN])
            ->setIsVerified(true);
        $admin->setPassword($this->passwordHasher->hashPassword($admin, $plainPassword));

        $this->entityManager->persist($admin);
        $this->entityManager->flush();

        $io->success(sprintf('Administrator "%s" created.', $admin->getEmail()));

        return Command::SUCCESS;
    }
}
