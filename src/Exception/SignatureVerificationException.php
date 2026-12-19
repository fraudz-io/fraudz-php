<?php

declare(strict_types=1);

namespace Fraudz\Exception;

/** A webhook's Fraudz-Signature header is missing, malformed, too old or doesn't match. */
class SignatureVerificationException extends FraudzException
{
}
