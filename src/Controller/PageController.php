<?php

declare(strict_types=1);

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class PageController extends AbstractController
{
    #[Route('/about', name: 'page_about', methods: ['GET'])]
    public function about(): Response
    {
        return $this->render('pages/prose.html.twig', ['page' => 'about']);
    }

    #[Route('/privacy', name: 'page_privacy', methods: ['GET'])]
    public function privacy(): Response
    {
        return $this->render('pages/prose.html.twig', ['page' => 'privacy']);
    }

    #[Route('/terms', name: 'page_terms', methods: ['GET'])]
    public function terms(): Response
    {
        return $this->render('pages/prose.html.twig', ['page' => 'terms']);
    }

    #[Route('/cookies', name: 'page_cookies', methods: ['GET'])]
    public function cookies(): Response
    {
        return $this->render('pages/prose.html.twig', ['page' => 'cookies']);
    }
}
