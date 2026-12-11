<?php
declare(strict_types=1);
namespace Denors\Commerce;

final class ValidationException extends \InvalidArgumentException
{
    public function __construct(public readonly array $errors)
    {
        parent::__construct((string)reset($errors));
    }
}
