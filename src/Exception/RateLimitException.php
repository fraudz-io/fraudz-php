<?php

declare(strict_types=1);

namespace Fraudz\Exception;

/** 429: too many requests. Slow down and try again later. */
class RateLimitException extends ApiException
{
}
