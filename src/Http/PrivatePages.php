<?php

declare(strict_types=1);

namespace Campanella\Http;

use Campanella\Access\Sessions;
use Campanella\Access\User;
use Campanella\Site\Settings;
use Campanella\View\Templates;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * What the pages for signed-in people have in common: the session and the protection.
 */
final readonly class PrivatePages
{
    public function __construct(
        private Sessions $sessions,
        private Settings $settings,
        private Templates $templates,
        private bool $insecureAllowed,
    ) {}

    /**
     * @return Response|null the answer to a request that must not go any further
     */
    public function refuse(Request $request): ?Response
    {
        if (!$request->isSecure() && !$this->insecureAllowed) {
            return $this->problem('This page works over HTTPS only. Open it with https:// at the beginning.', Response::HTTP_FORBIDDEN);
        }
        $isPost = $request->isMethod('POST');
        if (!$isPost && !$request->isMethodSafe()) {
            return $this->problem('Method not allowed.', Response::HTTP_METHOD_NOT_ALLOWED, ['Allow' => 'GET, HEAD, POST']);
        }

        return $isPost && !self::isFromThisSite($request)
            ? $this->problem('This request came from another site and was refused.', Response::HTTP_FORBIDDEN)
            : null;
    }

    public function user(Request $request): ?User
    {
        $token = self::token($request);

        return $token === '' ? null : $this->sessions->user($token);
    }

    public function formToken(Request $request): string
    {
        return Sessions::formToken(self::token($request));
    }

    public function refuseForm(Request $request): ?Response
    {
        return $request->isMethod('POST') && !hash_equals($this->formToken($request), $request->request->getString('form_token'))
            ? $this->problem('This page is out of date. Reload it and try again.', Response::HTTP_FORBIDDEN)
            : null;
    }

    /**
     * Signs the user in and sends them on.
     */
    public function startSession(Request $request, User $user, string $address): Response
    {
        $response = $this->redirect($request, $address);
        // No end date, so the browser forgets it when it closes; the server has its own limits.
        $response->headers->setCookie(Cookie::create(
            self::cookieName($request),
            $this->sessions->start($user),
            secure: $request->isSecure(),
            httpOnly: true,
            sameSite: Cookie::SAMESITE_LAX,
        ));

        return $response;
    }

    public function endSession(Request $request, string $address): Response
    {
        $this->sessions->end(self::token($request));
        $response = $this->redirect($request, $address);
        $response->headers->clearCookie(self::cookieName($request), '/', null, $request->isSecure(), true, Cookie::SAMESITE_LAX);

        return $response;
    }

    public function redirect(Request $request, string $address): Response
    {
        return self::protect(new RedirectResponse($request->getBaseUrl() . $address, Response::HTTP_SEE_OTHER));
    }

    /**
     * Sends the browser to another site.
     */
    public function leave(string $address): Response
    {
        return self::protect(new RedirectResponse($address, Response::HTTP_SEE_OTHER));
    }

    /**
     * @param array<string, mixed> $variables
     * @param string               $formTarget another site that the answer to the form leads to; browsers check that, too
     */
    public function page(string $template, array $variables, int $code = Response::HTTP_OK, string $formTarget = ''): Response
    {
        $html = $this->templates->render('admin/' . $template, ['site_name' => $this->settings->all()['site.name'], ...$variables]);

        return self::protect(new Response($html, $code, ['Content-Type' => 'text/html; charset=UTF-8']), $formTarget);
    }

    /**
     * @param array<string, string> $headers
     */
    public function problem(string $message, int $code, array $headers = []): Response
    {
        return self::protect(new Response($message, $code, ['Content-Type' => 'text/plain; charset=UTF-8', ...$headers]));
    }

    /**
     * Browsers say where a form was sent from. Other clients send neither header, and they carry nobody's cookies.
     */
    private static function isFromThisSite(Request $request): bool
    {
        $site = $request->headers->get('Sec-Fetch-Site');
        $origin = $request->headers->get('Origin');

        return $site !== null
            ? \in_array($site, ['same-origin', 'none'], true)
            : $origin === null || $origin === $request->getSchemeAndHttpHost();
    }

    private static function token(Request $request): string
    {
        return $request->cookies->getString(self::cookieName($request));
    }

    /**
     * With this prefix browsers accept the cookie from this very host over HTTPS only.
     */
    private static function cookieName(Request $request): string
    {
        return ($request->isSecure() ? '__Host-' : '') . 'campanella';
    }

    private static function protect(Response $response, string $formTarget = ''): Response
    {
        $response->headers->add([
            'Cache-Control' => 'no-store',
            'Content-Security-Policy' => "default-src 'none'; script-src 'self'; style-src 'self'; img-src 'self' data:; connect-src 'self'; form-action " . rtrim("'self' $formTarget") . "; base-uri 'none'; frame-ancestors 'none'",
            'Referrer-Policy' => 'same-origin',
            'X-Content-Type-Options' => 'nosniff',
            'X-Robots-Tag' => 'noindex',
        ]);

        return $response;
    }
}
