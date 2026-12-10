<?php

declare(strict_types=1);

namespace App\Modules\Payments\Exceptions;

use App\Shared\DomainException;

final class GatewayUnavailableException extends DomainException {}
