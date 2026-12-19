<?php

declare(strict_types=1);

namespace Fraudz\Exception;

/** 401: the secret API key is missing, malformed or revoked. */
class AuthenticationException extends ApiException
{
}
