<?php

declare(strict_types=1);

namespace Campanella\Http;

use Campanella\Access\Passwords;
use Campanella\Access\Sessions;
use Campanella\Access\SignIn;
use Campanella\Access\TooManyAttempts;
use Campanella\Access\User;
use Campanella\Ai\Proposals;
use Campanella\Command\Actor;
use Campanella\Command\CommandError;
use Campanella\Command\Execution;
use Campanella\Command\Runner;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The admin area: signing in, the own password, the overview of the site, the web console and the proposals of the AI users.
 */
final readonly class AdminController implements Area
{
    public const string SIGN_IN = '/admin/sign-in';
    public const string PROPOSALS = '/admin/proposals';

    private const string OVERVIEW = '/admin';
    private const string CONSOLE = '/admin/console';
    private const string SIGN_OUT = '/admin/sign-out';
    private const string PASSWORD = '/admin/password';

    public function __construct(
        private PrivatePages $pages,
        private Runner $runner,
        private SignIn $signIn,
        private Passwords $passwords,
        private Sessions $sessions,
        private Proposals $proposals,
        private Overview $overview,
    ) {}

    public function owns(string $address): bool
    {
        return $address === self::OVERVIEW || str_starts_with($address, self::OVERVIEW . '/');
    }

    public function handle(Request $request, string $address): ?Response
    {
        if (!\in_array($address, [self::OVERVIEW, self::CONSOLE, self::SIGN_IN, self::SIGN_OUT, self::PASSWORD, self::PROPOSALS], true)) {
            return null;
        }
        $refusal = $this->pages->refuse($request);
        if ($refusal !== null) {
            return $refusal;
        }

        $isPost = $request->isMethod('POST');
        $user = $this->pages->user($request);
        if ($address === self::SIGN_IN) {
            return match (true) {
                $isPost => $this->signIn($request),
                $user !== null => $this->pages->redirect($request, self::destination($request->query->getString('continue'))),
                default => $this->pages->page('sign-in', ['name' => '', 'error' => '', 'continue' => $request->query->getString('continue')]),
            };
        }
        if ($user === null) {
            return $request->headers->has('X-Console')
                ? $this->pages->page('expired', [], Response::HTTP_UNAUTHORIZED)
                : $this->pages->redirect($request, self::SIGN_IN);
        }
        $refusal = $this->pages->refuseForm($request);
        if ($refusal !== null) {
            return $refusal;
        }

        return match ($address) {
            self::OVERVIEW => $isPost
                ? $this->pages->problem('Method not allowed.', Response::HTTP_METHOD_NOT_ALLOWED, ['Allow' => 'GET, HEAD'])
                : $this->page($request, $user, 'overview', $this->overview->for($user->actor(Actor::WEB))),
            self::CONSOLE => $isPost ? $this->run($request, $user) : $this->page($request, $user, 'console', ['result' => null, 'input' => '']),
            self::PASSWORD => $isPost ? $this->changePassword($request, $user) : $this->page($request, $user, 'password', ['error' => '']),
            self::PROPOSALS => $this->proposals($request, $user),
            self::SIGN_OUT => $isPost ? $this->pages->endSession($request, self::SIGN_IN) : $this->pages->redirect($request, self::OVERVIEW),
        };
    }

    private function signIn(Request $request): Response
    {
        $name = $request->request->getString('name');
        $continue = $request->request->getString('continue');
        try {
            $user = $this->signIn->check($name, $request->request->getString('password'), (string) $request->getClientIp());
        } catch (CommandError $error) {
            return $this->pages->page('sign-in', ['name' => $name, 'error' => $error->getMessage(), 'continue' => $continue], self::refusal($error));
        }

        return $this->pages->startSession($request, $user, self::destination($continue));
    }

    private function changePassword(Request $request, User $user): Response
    {
        $new = $request->request->getString('new');
        try {
            if ($new !== $request->request->getString('repeated')) {
                throw new CommandError('The two new passwords are different.');
            }
            $this->signIn->check($user->name, $request->request->getString('current'), (string) $request->getClientIp());
            $this->passwords->set($user, $new);
        } catch (CommandError $error) {
            return $this->page($request, $user, 'password', ['error' => $error->getMessage()], self::refusal($error));
        }
        $this->sessions->endAll($user);

        return $this->pages->startSession($request, $user, self::OVERVIEW);
    }

    private function run(Request $request, User $user): Response
    {
        $input = Runner::clean($request->request->getString('input'));
        $dryRun = $request->request->has('dry-run');
        $executions = [];
        $error = '';
        $code = Response::HTTP_OK;

        try {
            $executions = $this->runner->run($input, $user->actor(Actor::WEB), $dryRun);
        } catch (CommandError $exception) {
            $error = $exception->getMessage();
            $code = Response::HTTP_UNPROCESSABLE_ENTITY;
        }
        $result = [
            'input' => $input,
            'dry_run' => $dryRun,
            'error' => $error,
            'executions' => array_map(static fn(Execution $execution): array => [
                'message' => $execution->message(),
                'rows' => $execution->outcome->rows,
                'changes' => $dryRun ? array_map(static fn($change): string => $change->describe(), $execution->changes) : [],
            ], $executions),
        ];

        // The script of the page adds the result to those above; without it the whole page is sent.
        return $request->headers->has('X-Console')
            ? $this->pages->page('result', ['result' => $result], $code)
            : $this->page($request, $user, 'console', ['result' => $result, 'input' => $error === '' ? '' : $input], $code);
    }

    /**
     * Lists what waits for a decision. The buttons run the same commands that the console knows.
     */
    private function proposals(Request $request, User $user): Response
    {
        $actor = $user->actor(Actor::WEB);
        if (!$actor->can('proposal.decide')) {
            return $this->pages->problem('This needs the "proposal.decide" permission.', Response::HTTP_FORBIDDEN);
        }
        $message = $error = '';
        if ($request->isMethod('POST')) {
            $id = $request->request->getInt('id');
            try {
                $executions = $this->runner->run(
                    \sprintf($request->request->has('approve') ? 'proposal approve %d' : 'proposal reject %d', $id),
                    $actor,
                );
                $message = $executions[0]->outcome->message;
            } catch (CommandError $exception) {
                $error = \sprintf('Proposal %d: %s', $id, $exception->getMessage());
            }
        }

        return $this->page($request, $user, 'proposals', [
            'proposals' => $this->proposals->pending(),
            'message' => $message,
            'error' => $error,
        ], $error === '' ? Response::HTTP_OK : Response::HTTP_UNPROCESSABLE_ENTITY);
    }

    /**
     * A page with the header of the admin area.
     *
     * @param array<string, mixed> $variables
     */
    private function page(Request $request, User $user, string $template, array $variables, int $code = Response::HTTP_OK): Response
    {
        return $this->pages->page($template, [
            'user' => $user,
            'form_token' => $this->pages->formToken($request),
            'waiting' => $user->actor(Actor::WEB)->can('proposal.decide') ? $this->proposals->countPending() : null,
            ...$variables,
        ], $code);
    }

    /**
     * Where to go after signing in: only our own page for connecting an app can ask for it.
     */
    private static function destination(string $continue): string
    {
        return preg_match('~^' . OAuthController::AUTHORIZE . '\?[!-\~]*$~D', $continue) === 1 ? $continue : self::OVERVIEW;
    }

    private static function refusal(CommandError $error): int
    {
        return $error instanceof TooManyAttempts ? Response::HTTP_TOO_MANY_REQUESTS : Response::HTTP_UNPROCESSABLE_ENTITY;
    }
}
