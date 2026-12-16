<?php

declare(strict_types=1);

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

class LanguageController extends AbstractController
{
    #[Route('/change-language/{locale}', name: 'change_language')]
    public function changeLanguage(string $locale, Request $request): RedirectResponse
    {
        if (in_array($locale, ['en', 'fr', 'ar'])) {
            $request->getSession()->set('_locale', $locale);
        }

        return new RedirectResponse($this->safeReferer($request));
    }

    /**
     * Only bounce back to this host. A raw Referer is an open redirect.
     */
    private function safeReferer(Request $request): string
    {
        $fallback = $this->generateUrl('home');
        $referer = $request->headers->get('referer');
        if (!is_string($referer) || $referer === '') {
            return $fallback;
        }

        $parts = parse_url($referer);
        if (!is_array($parts)) {
            return $fallback;
        }

        $host = strtolower((string) ($parts['host'] ?? ''));
        if ($host === '' || $host !== strtolower($request->getHost())) {
            return $fallback;
        }

        $path = (string) ($parts['path'] ?? '/');
        if ($path === '' || str_starts_with($path, '//') || str_contains($path, '\\') || str_contains($path, "\n")) {
            return $fallback;
        }
        if ($path[0] !== '/') {
            $path = '/' . $path;
        }

        $query = isset($parts['query']) ? '?' . $parts['query'] : '';

        return $path . $query;
    }
}
