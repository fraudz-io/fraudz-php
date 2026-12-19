<?php

declare(strict_types=1);

namespace Fraudz\Exception;

/** Fraudz couldn't be reached (network error or timeout), after any retries. */
class ApiConnectionException extends FraudzException
{
}
