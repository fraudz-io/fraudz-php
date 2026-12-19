<?php

declare(strict_types=1);

namespace Fraudz\Exception;

/** 422: the request was rejected, for example a lead check without email or phone. */
class ValidationException extends ApiException
{
}
