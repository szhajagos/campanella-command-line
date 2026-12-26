<?php

declare(strict_types=1);

namespace Campanella\Http;

use Campanella\Access\User;
use Campanella\Access\Users;
use Campanella\Command\Actor;
use Campanella\OAuth\Client;
use Campanella\OAuth\Clients;
use Campanella\OAuth\Grants;
use Campanella\OAuth\OAuthError;
use Campanella\OAuth\RedirectUri;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets a person connect an AI assistant to an AI user: a small OAuth 2.1 authorization server.
 */
final readonly class OAuthController implements Area
{
    public const string AUTHORIZE = '/oauth/authorize';

    private const string TOKEN = '/oauth/token';
    private const string REGISTER = '/oauth/register';
    private const string SERVER = '/.well-known/oauth-authorization-server';
    private const string RESOURCE = '/.well-known/oauth-protected-resource';
    /** The form for a resource with a path (RFC 9728, 3.1). */
    private const string MCP_RESOURCE = self::RESOURCE . McpController::ADDRESS;

    private const int MAXIMUM_REGISTRATION_BYTES = 65536;

    public function __construct(
        private PrivatePages $pages,
        private Clients $clients,
        private Grants $grants,
        private Users $users,
    ) {}

    /**
     * The document that tells an app without a token where to get one.
     */
    public static function resourceMetadata(Request $request): string
    {
        return self::site($request) . self::MCP_RESOURCE;
    }

    public function owns(string $address): bool
    {
        return \in_array($address, [self::AUTHORIZE, self::TOKEN, self::REGISTER, self::SERVER, self::RESOURCE, self::MCP_RESOURCE], true);
    }

    public function handle(Request $request, string $address): Response
    {
        if ($address === self::AUTHORIZE) {
            return $this->pages->refuse($request) ?? $this->authorize($request);
        }
        $isForApps = $address === self::TOKEN || $address === self::REGISTER;
        if ($isForApps ? !$request->isMethod('POST') : !$request->isMethodSafe()) {
            return $this->pages->problem('Method not allowed.', Response::HTTP_METHOD_NOT_ALLOWED, ['Allow' => $isForApps ? 'POST' : 'GET, HEAD']);
        }

        try {
            return match ($address) {
                self::TOKEN => $this->json($this->token($request)),
                self::REGISTER => $this->json($this->register($request), Response::HTTP_CREATED),
                self::SERVER => $this->json(self::serverMetadata($request)),
                default => $this->json([
                    'resource' => self::site($request) . McpController::ADDRESS,
                    'authorization_servers' => [self::site($request)],
                    'bearer_methods_supported' => ['header'],
                ]),
            };
        } catch (OAuthError $error) {
            return $this->json(['error' => $error->error, 'error_description' => $error->getMessage()], Response::HTTP_BAD_REQUEST);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private static function serverMetadata(Request $request): array
    {
        $site = self::site($request);

        return [
            'issuer' => $site,
            'authorization_endpoint' => $site . self::AUTHORIZE,
            'token_endpoint' => $site . self::TOKEN,
            'registration_endpoint' => $site . self::REGISTER,
            'response_types_supported' => ['code'],
            'response_modes_supported' => ['query'],
            'grant_types_supported' => ['authorization_code', 'refresh_token'],
            'token_endpoint_auth_methods_supported' => ['none'],
            'code_challenge_methods_supported' => ['S256'],
            'client_id_metadata_document_supported' => true,
            'authorization_response_iss_parameter_supported' => true,
        ];
    }

    private function authorize(Request $request): Response
    {
        $person = $this->pages->user($request);
        if ($person === null) {
            return $this->pages->redirect($request, AdminController::SIGN_IN . '?' . http_build_query(['continue' => self::AUTHORIZE . '?' . $request->server->getString('QUERY_STRING')]));
        }
        $actor = $person->actor(Actor::WEB);
        if (!$actor->can(Grants::PERMISSION)) {
            return $this->pages->problem(\sprintf('You need the "%s" permission to connect an app.', Grants::PERMISSION), Response::HTTP_FORBIDDEN);
        }

        // Mistakes are shown here instead of being sent back, so that nobody can use this page to lead people elsewhere.
        try {
            [$client, $redirectUri] = $this->checkAuthorization($request);
        } catch (OAuthError $error) {
            return $this->pages->page('connect-problem', ['error' => $error->getMessage()], Response::HTTP_BAD_REQUEST);
        }
        $refusal = $this->pages->refuseForm($request);
        if ($refusal !== null) {
            return $refusal;
        }

        $users = array_filter($this->users->ai(), static fn(User $user): bool => !$user->blocked && self::mayUse($actor, $user));
        if (!$request->isMethod('POST')) {
            return $this->pages->page('connect', [
                'client' => $client,
                'redirect_uri' => $redirectUri,
                'users' => $users,
                'person' => $person,
                'form_token' => $this->pages->formToken($request),
                'action' => self::AUTHORIZE . '?' . $request->server->getString('QUERY_STRING'),
            ], formTarget: $redirectUri->origin);
        }

        $answer = ['error' => 'access_denied', 'error_description' => 'The person did not allow it.'];
        if ($request->request->has('allow')) {
            $name = $request->request->getString('user');
            $user = array_find($users, static fn(User $user): bool => $user->name === $name);
            if ($user === null) {
                return $this->pages->problem('This AI user is not available. Reload the page and try again.', Response::HTTP_UNPROCESSABLE_ENTITY);
            }
            $answer = ['code' => $this->grants->approve($user, $person, $client, $redirectUri, $request->query->getString('code_challenge'))];
        }
        if ($request->query->has('state')) {
            $answer['state'] = $request->query->getString('state');
        }

        return $this->pages->leave($redirectUri->with([...$answer, 'iss' => self::site($request)]));
    }

    /**
     * Whoever connects an app gets everything the AI user may do, so it must not be more than they may do.
     */
    private static function mayUse(Actor $person, User $user): bool
    {
        return array_all($user->permissions ?? ['all'], $person->can(...));
    }

    /**
     * @return array{Client, RedirectUri}
     */
    private function checkAuthorization(Request $request): array
    {
        $query = $request->query;
        $client = $this->clients->get($query->getString('client_id'));
        $redirectUri = new RedirectUri($query->getString('redirect_uri'));
        if (!$client->allows($redirectUri)) {
            throw new OAuthError(OAuthError::INVALID_REDIRECT_URI, 'The app asks for an answer to an address that does not belong to it.');
        }
        if ($query->getString('response_type') !== 'code') {
            throw new OAuthError(OAuthError::INVALID_REQUEST, 'The app must ask for response_type=code.');
        }
        if ($query->getString('code_challenge_method') !== 'S256' || preg_match('/^[A-Za-z0-9_-]{43}$/D', $query->getString('code_challenge')) !== 1) {
            throw new OAuthError(OAuthError::INVALID_REQUEST, 'The app must send a code_challenge with the method S256.');
        }
        self::checkResource($request, $query->getString('resource'));

        return [$client, $redirectUri];
    }

    /**
     * @return array<string, string|int>
     */
    private function token(Request $request): array
    {
        $form = $request->request;
        self::checkResource($request, $form->getString('resource'));
        $clientId = $form->getString('client_id');
        $tokens = match ($form->getString('grant_type')) {
            'authorization_code' => $this->grants->exchangeCode(
                $form->getString('code'),
                $clientId,
                $form->has('redirect_uri') ? $form->getString('redirect_uri') : null,
                $form->getString('code_verifier'),
            ),
            'refresh_token' => $this->grants->refresh($form->getString('refresh_token'), $clientId),
            default => throw new OAuthError(OAuthError::UNSUPPORTED_GRANT_TYPE, 'The grant_type is authorization_code or refresh_token.'),
        };

        return [
            'access_token' => $tokens['access'],
            'token_type' => 'Bearer',
            'expires_in' => Grants::ACCESS_SECONDS,
            'refresh_token' => $tokens['refresh'],
        ];
    }

    /**
     * @return array<mixed>
     */
    private function register(Request $request): array
    {
        $body = $request->getContent();
        $metadata = \strlen($body) <= self::MAXIMUM_REGISTRATION_BYTES ? json_decode($body, true) : null;
        if (!\is_array($metadata)) {
            throw new OAuthError(OAuthError::INVALID_CLIENT_METADATA, 'The registration is a JSON object.');
        }
        $id = $this->clients->register($metadata);

        return [
            'client_id' => $id,
            'client_id_issued_at' => time(),
            'client_name' => $metadata['client_name'] ?? '',
            'redirect_uris' => $metadata['redirect_uris'],
            'grant_types' => ['authorization_code', 'refresh_token'],
            'response_types' => ['code'],
            'token_endpoint_auth_method' => 'none',
        ];
    }

    /**
     * Tokens are for our MCP endpoint only (RFC 8707). Older clients do not name it.
     */
    private static function checkResource(Request $request, string $resource): void
    {
        if ($resource !== '' && rtrim($resource, '/') !== self::site($request) . McpController::ADDRESS) {
            throw new OAuthError(OAuthError::INVALID_TARGET, \sprintf('The resource must be %s.', self::site($request) . McpController::ADDRESS));
        }
    }

    private static function site(Request $request): string
    {
        return $request->getSchemeAndHttpHost() . $request->getBaseUrl();
    }

    /**
     * @param array<mixed> $data
     */
    private function json(array $data, int $code = Response::HTTP_OK): JsonResponse
    {
        $response = new JsonResponse($data, $code, ['Cache-Control' => 'no-store', 'X-Content-Type-Options' => 'nosniff']);
        $response->setEncodingOptions(\JSON_UNESCAPED_SLASHES);

        return $response;
    }
}
