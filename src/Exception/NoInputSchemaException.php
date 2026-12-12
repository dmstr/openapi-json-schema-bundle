<?php

declare(strict_types=1);

namespace Dmstr\OpenApiJsonSchema\Exception;

/**
 * No resolver of the chain knows an input schema for the operation. This is a
 * configuration error of the caller, not a problem of the input.
 */
final class NoInputSchemaException extends \LogicException
{
    public function __construct(private readonly string $operationName)
    {
        parent::__construct(sprintf('No input schema for operation "%s"', $operationName));
    }

    public function getOperationName(): string
    {
        return $this->operationName;
    }
}
