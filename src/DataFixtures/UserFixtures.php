<?php

namespace App\DataFixtures;

use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class UserFixtures extends Fixture
{
    public function __construct(private UserPasswordHasherInterface $hasher) {}

    public function load(ObjectManager $om): void
    {
        $admin = (new User())
            ->setUsername('admin@eco.test')
            ->setCity('Paris')
            ->setRoles(['ROLE_ADMIN']);
        $admin->setPassword($this->hasher->hashPassword($admin, 'AdminPass123!'));
        $om->persist($admin);


        $u = (new User())
            ->setUsername('user@eco.test')
            ->setCity('Lyon');
        $u->setPassword($this->hasher->hashPassword($u, 'UserPass123!'));
        $om->persist($u);

        $om->flush();
    }
}
