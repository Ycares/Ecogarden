<?php

namespace App\Controller;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

class UserController extends AbstractController
{
    #[Route('/user', name: 'user_register', methods: ['POST'])]
    public function register(
        Request $request,
        EntityManagerInterface $em,
        UserPasswordHasherInterface $passwordHasher
    ): JsonResponse {
        $data = json_decode($request->getContent(), true) ?? [];
        $username = (string)($data['username'] ?? '');
        $password = (string)($data['password'] ?? '');
        $city = (string)($data['city'] ?? '');
        $country = (string)($data['country'] ?? 'FR');

        if ($username === '' || $password === '' || $city === '') {
            return $this->json([
                'error' => 'username, password et city sont requis'
            ], Response::HTTP_BAD_REQUEST);
        }

        $existing = $em->getRepository(User::class)->findOneBy(['username' => $username]);
        if ($existing) {
            return $this->json(['error' => 'username déjà utilisé'], Response::HTTP_BAD_REQUEST);
        }

        $user = (new User())
            ->setUsername($username)
            ->setCity($city)
            ->setCountryCOde(strtoupper(substr($country, 0, 2)));

        $hashed = $passwordHasher->hashPassword($user, $password);
        $user->setPassword($hashed);

        $em->persist($user);
        $em->flush();

        return $this->json([
            'id' => $user->getId(),
            'username' => $user->getUsername(),
            'city' => $user->getCity(),
            'country' => $user->getCountryCOde(),
        ], Response::HTTP_CREATED);
    }
}
