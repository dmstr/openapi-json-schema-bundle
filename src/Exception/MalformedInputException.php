<?php

declare(strict_types=1);

namespace Dmstr\OpenApiJsonSchema\Exception;

use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

/**
 * The raw request body is not valid JSON, or not a JSON object. Answers with
 * HTTP 400 when it reaches the HTTP kernel.
 */
final class MalformedInputException extends \RuntimeException implements HttpExceptionInterface, InputRejectedExceptionInterface
{
    public function __construct(string $message, ?\Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
    }

    public function getStatusCode(): int
    {
        return 400;
    }

    public function getHeaders(): array
    {
        return [];
    }
}
