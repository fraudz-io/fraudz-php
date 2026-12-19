<?php

declare(strict_types=1);

namespace Fraudz\Exception;

/** 402: the plan's monthly visits are used up. Upgrade under Billing in the dashboard. */
class PlanLimitException extends ApiException
{
}
