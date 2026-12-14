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
     * @param array<string,list<string>> $errors data location to the list of messages, see {@see getErrors()}
     */
    public function __construct(
        private readonly string $operationName,
        private readonly array $errors,
    ) {
        parent::__construct(sprintf(
            'Input validation failed for operation "%s": %s',
            $operationName,
            json_encode($errors, JSON_UNESCAPED_SLASHES)
        ));
    }

    public function getOperationName(): string
    {
        return $this->operationName;
    }

    /**
     * The keys are the strings of the validator library, not strict RFC 6901
     * JSON pointers: the root is `"/"`, non-ASCII segments are percent-encoded,
     * and errors such as a missing required property or an additional property
     * are reported on `"/"`. The validator reports one error by default, so the
     * map normally has one entry.
     *
     * @return array<string,list<string>> data location to the list of messages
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
