<?php

namespace App\DataFixtures;

use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class AppFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        // Root user (full rights)
        $root = new User();
        $root->setLogin('root1');
        $root->setPhone('12345678');
        $root->setPass('rootpass');
        $root->setRoles(['ROLE_ROOT']);
        $manager->persist($root);

        // Regular user (standard rights)
        $john = new User();
        $john->setLogin('john1');
        $john->setPhone('22223333');
        $john->setPass('johnpass');
        $manager->persist($john);

        $manager->flush();
    }
}
