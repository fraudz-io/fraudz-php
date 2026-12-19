<?php

declare(strict_types=1);

namespace Fraudz\Http;

/** The request couldn't be sent or completed (DNS, connection, TLS, timeout). Retried by the client. */
class TransportException extends \RuntimeException
{
}
