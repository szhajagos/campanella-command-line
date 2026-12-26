<?php

declare(strict_types=1);

namespace Campanella\OAuth;

/**
 * An error in the form that OAuth clients understand (RFC 6749, 5.2).
 */
final class OAuthError extends \RuntimeException
{
    public const string INVALID_REQUEST = 'invalid_request';
    public const string INVALID_CLIENT = 'invalid_client';
    /** The client has to ask the person again. */
    public const string INVALID_GRANT = 'invalid_grant';
    public const string INVALID_TARGET = 'invalid_target';
    public const string INVALID_CLIENT_METADATA = 'invalid_client_metadata';
    public const string INVALID_REDIRECT_URI = 'invalid_redirect_uri';
    public const string UNSUPPORTED_GRANT_TYPE = 'unsupported_grant_type';

    public function __construct(public readonly string $error, string $description, ?\Throwable $previous = null)
    {
        parent::__construct($description, previous: $previous);
    }
}
