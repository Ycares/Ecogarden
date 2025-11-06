<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class AuthController extends AbstractController
{
    #[Route('/auth', name: 'auth_login', methods: ['POST'])]
    public function login(): Response
    {
        return new Response('', Response::HTTP_METHOD_NOT_ALLOWED);
    }
}
