<?php

namespace App\DataFixtures;

use App\Entity\Conseil;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class ConseilFixtures extends Fixture
{
    public function load(ObjectManager $om): void
    {
        $conseils = [
            [1, 'Préparer les semis sous abri et vérifier le matériel de jardinage'],
            [2, 'Tailler les fruitiers et semer les poireaux sous abri'],
            [3, 'Planter les tomates en godets et semer les fleurs annuelles'],
            [4, 'Mettre en place les pommes de terre et repiquer les salades'],
            [5, 'Planter les tomates, courgettes et haricots en pleine terre'],
            [6, 'Arroser régulièrement et pailler le potager pour conserver l’humidité'],
            [7, 'Récolter les légumes d’été et tailler les haies'],
            [8, 'Préparer les semis d’automne et bouturer les plantes aromatiques'],
            [9, 'Planter les fraisiers et diviser les vivaces'],
            [10, 'Ramasser les feuilles mortes et planter les bulbes de printemps'],
            [11, 'Protéger les plantes fragiles du gel et tailler les rosiers'],
            [12, 'Composter les déchets verts et planifier les cultures pour l’an prochain'],
        ];

        foreach ($conseils as [$mois, $contenu]) {
            $conseil = (new Conseil())
                ->setContent($contenu)
                ->setMonths([$mois])
                ->setCreatedAt(new \DateTimeImmutable());

            $om->persist($conseil);
        }

        $om->flush();
    }
}
