<?php

declare(strict_types=1);

namespace Dmstr\OpenApiJsonSchema\Exception;

use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

/**
 * The input violates the JSON-Schema of the operation. Answers with
 * HTTP 422 when it reaches the HTTP kernel.
 */
final class InputValidationException extends \RuntimeException implements HttpExceptionInterface, InputRejectedExceptionInterface
{
    /**
     * @param array<string,list<string>> $errors JSON pointer to the list of messages
     */
    public function __construct(
        private readonly string $operationName,
        private readonly array $errors,
        ?\Throwable $previous = null,
    ) {
        parent::__construct(sprintf(
            'Input validation failed for operation "%s": %s',
            $operationName,
            json_encode($errors, JSON_UNESCAPED_SLASHES)
        ), 0, $previous);
    }

    public function getOperationName(): string
    {
        return $this->operationName;
    }

    /**
     * @return array<string,list<string>> JSON pointer to the list of messages
     */
    public function getErrors(): array
    {
        return $this->errors;
    }

    public function getStatusCode(): int
    {
        return 422;
    }

    public function getHeaders(): array
    {
        return [];
    }
}
