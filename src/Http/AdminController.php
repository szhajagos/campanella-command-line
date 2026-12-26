<?php

declare(strict_types=1);

namespace Campanella\Http;

use Campanella\Access\Passwords;
use Campanella\Access\Sessions;
use Campanella\Access\SignIn;
use Campanella\Access\TooManyAttempts;
use Campanella\Access\User;
use Campanella\Command\Actor;
use Campanella\Command\CommandBus;
use Campanella\Command\CommandError;
use Campanella\Command\Execution;
use Campanella\Command\Registry;
use Campanella\Command\Script;
use Campanella\Site\Settings;
use Campanella\View\Templates;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The admin area: signing in, the own password and the web console.
 */
final readonly class AdminController
{
    private const string CONSOLE = '/admin';
    private const string SIGN_IN = '/admin/sign-in';
    private const string SIGN_OUT = '/admin/sign-out';
    private const string PASSWORD = '/admin/password';

    public function __construct(
        private Registry $registry,
        private CommandBus $bus,
        private SignIn $signIn,
        private Passwords $passwords,
        private Sessions $sessions,
        private Settings $settings,
        private Templates $templates,
        private bool $insecureAllowed,
    ) {}

    public function owns(string $address): bool
    {
        return $address === self::CONSOLE || str_starts_with($address, self::CONSOLE . '/');
    }

    /**
     * @return Response|null null if there is no such page
     */
    public function handle(Request $request, string $address): ?Response
    {
        if (!\in_array($address, [self::CONSOLE, self::SIGN_IN, self::SIGN_OUT, self::PASSWORD], true)) {
            return null;
        }
        if (!$request->isSecure() && !$this->insecureAllowed) {
            return $this->problem('The admin area works over HTTPS only. Open this page with https:// at the beginning.', Response::HTTP_FORBIDDEN);
        }
        $isPost = $request->isMethod('POST');
        if (!$isPost && !$request->isMethodSafe()) {
            return $this->problem('Method not allowed.', Response::HTTP_METHOD_NOT_ALLOWED, ['Allow' => 'GET, HEAD, POST']);
        }
        if ($isPost && !self::isFromThisSite($request)) {
            return $this->problem('This request came from another site and was refused.', Response::HTTP_FORBIDDEN);
        }

        $token = $request->cookies->getString(self::cookieName($request));
        $user = $token === '' ? null : $this->sessions->user($token);
        if ($address === self::SIGN_IN) {
            return match (true) {
                $isPost => $this->signIn($request),
                $user !== null => $this->redirect($request, self::CONSOLE),
                default => $this->page('sign-in', ['name' => '', 'error' => '']),
            };
        }
        if ($user === null) {
            return $request->headers->has('X-Console')
                ? $this->page('expired', [], Response::HTTP_UNAUTHORIZED)
                : $this->redirect($request, self::SIGN_IN);
        }

        $shared = ['user' => $user, 'form_token' => Sessions::formToken($token)];
        if ($isPost && !hash_equals($shared['form_token'], $request->request->getString('form_token'))) {
            return $this->problem('This page is out of date. Reload it and try again.', Response::HTTP_FORBIDDEN);
        }

        return match ($address) {
            self::CONSOLE => $isPost ? $this->run($request, $user, $shared) : $this->page('console', [...$shared, 'result' => null, 'input' => '']),
            self::PASSWORD => $isPost ? $this->changePassword($request, $user, $shared) : $this->page('password', [...$shared, 'error' => '']),
            self::SIGN_OUT => $isPost ? $this->signOut($request, $token) : $this->redirect($request, self::CONSOLE),
        };
    }

    private function signIn(Request $request): Response
    {
        $name = $request->request->getString('name');
        try {
            $user = $this->signIn->check($name, $request->request->getString('password'), (string) $request->getClientIp());
        } catch (CommandError $error) {
            return $this->page('sign-in', ['name' => $name, 'error' => $error->getMessage()], self::refusal($error));
        }

        return $this->startSession($request, $user);
    }

    private function signOut(Request $request, string $token): Response
    {
        $this->sessions->end($token);
        $response = $this->redirect($request, self::SIGN_IN);
        $response->headers->clearCookie(self::cookieName($request), '/', null, $request->isSecure(), true, Cookie::SAMESITE_LAX);

        return $response;
    }

    /**
     * @param array<string, mixed> $shared
     */
    private function changePassword(Request $request, User $user, array $shared): Response
    {
        $new = $request->request->getString('new');
        try {
            if ($new !== $request->request->getString('repeated')) {
                throw new CommandError('The two new passwords are different.');
            }
            $this->signIn->check($user->name, $request->request->getString('current'), (string) $request->getClientIp());
            $this->passwords->set($user, $new);
        } catch (CommandError $error) {
            return $this->page('password', [...$shared, 'error' => $error->getMessage()], self::refusal($error));
        }
        $this->sessions->endAll($user);

        return $this->startSession($request, $user);
    }

    private function startSession(Request $request, User $user): Response
    {
        $response = $this->redirect($request, self::CONSOLE);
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

    /**
     * One line is a command, several lines are a script.
     *
     * @param array<string, mixed> $shared
     */
    private function run(Request $request, User $user, array $shared): Response
    {
        $input = trim(str_replace("\r\n", "\n", $request->request->getString('input')));
        $dryRun = $request->request->has('dry-run');
        $actor = $user->actor(Actor::WEB);
        $executions = [];
        $error = '';
        $code = Response::HTTP_OK;

        try {
            $executions = str_contains($input, "\n")
                ? $this->bus->dispatchScript(Script::parse($input, $this->registry), $actor, $dryRun)
                : [$this->bus->dispatch($this->registry->fromText($input), $actor, $dryRun)];
        } catch (CommandError $exception) {
            $error = $exception->getMessage();
            $code = Response::HTTP_UNPROCESSABLE_ENTITY;
        }
        $result = [
            'input' => $input,
            'dry_run' => $dryRun,
            'error' => $error,
            'executions' => array_map(static fn(Execution $execution): array => [
                'message' => ($execution->logId === null || $execution->outcome->message === '' ? '' : "#$execution->logId ") . $execution->outcome->message,
                'rows' => $execution->outcome->rows,
                'changes' => $dryRun ? array_map(static fn($change): string => $change->describe(), $execution->changes) : [],
            ], $executions),
        ];

        // The script of the page adds the result to those above; without it the whole page is sent.
        return $request->headers->has('X-Console')
            ? $this->page('result', ['result' => $result], $code)
            : $this->page('console', [...$shared, 'result' => $result, 'input' => $error === '' ? '' : $input], $code);
    }

    private static function refusal(CommandError $error): int
    {
        return $error instanceof TooManyAttempts ? Response::HTTP_TOO_MANY_REQUESTS : Response::HTTP_UNPROCESSABLE_ENTITY;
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

    /**
     * With this prefix browsers accept the cookie from this very host over HTTPS only.
     */
    private static function cookieName(Request $request): string
    {
        return ($request->isSecure() ? '__Host-' : '') . 'campanella';
    }

    private function redirect(Request $request, string $address): Response
    {
        return $this->protect(new RedirectResponse($request->getBaseUrl() . $address, Response::HTTP_SEE_OTHER));
    }

    /**
     * @param array<string, mixed> $variables
     */
    private function page(string $template, array $variables, int $code = Response::HTTP_OK): Response
    {
        $html = $this->templates->render('admin/' . $template, ['site_name' => $this->settings->all()['site.name'], ...$variables]);

        return $this->protect(new Response($html, $code, ['Content-Type' => 'text/html; charset=UTF-8']));
    }

    /**
     * @param array<string, string> $headers
     */
    private function problem(string $message, int $code, array $headers = []): Response
    {
        return $this->protect(new Response($message, $code, ['Content-Type' => 'text/plain; charset=UTF-8', ...$headers]));
    }

    private function protect(Response $response): Response
    {
        $response->headers->add([
            'Cache-Control' => 'no-store',
            'Content-Security-Policy' => "default-src 'none'; script-src 'self'; style-src 'self'; img-src 'self' data:; connect-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'",
            'Referrer-Policy' => 'same-origin',
            'X-Content-Type-Options' => 'nosniff',
            'X-Robots-Tag' => 'noindex',
        ]);

        return $response;
    }
}
