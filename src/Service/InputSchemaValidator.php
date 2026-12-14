<?php
// file generated with AI assistance: Claude Code - 2026-11-23 22:48:31 UTC

declare(strict_types=1);

namespace Dmstr\OpenApiJsonSchema\Service;

use Dmstr\OpenApiJsonSchema\Exception\InputRejectedExceptionInterface;
use Dmstr\OpenApiJsonSchema\Exception\InputValidationException;
use Dmstr\OpenApiJsonSchema\Exception\MalformedInputException;
use Dmstr\OpenApiJsonSchema\Exception\NoInputSchemaException;
use Dmstr\OpenApiJsonSchema\Interface\InputSchemaResolverInterface;
use Opis\JsonSchema\Errors\ErrorFormatter;
use Opis\JsonSchema\Validator;

/**
 * Validates the input of an operation against the JSON-Schema the
 * {@see InputSchemaResolverInterface} chain resolves for it.
 *
 * The same schema documents the OpenAPI request body
 * ({@see \Dmstr\OpenApiJsonSchema\OpenApi\OperationInputSchemaDecorator}), so a
 * REST processor and its CLI mirror that both call this service enforce the
 * input contract the API publishes. Defaults declared in the schema are not
 * applied; callers fall back to their own defaults.
 *
 * The optional $context is handed to the resolver chain unchanged, so input
 * can be validated against the schema a resolver computes per resource
 * instance (e.g. the form of one task, keyed by `id`), not only against the
 * static schema of the operation.
 *
 * Rejected input throws an {@see InputRejectedExceptionInterface}: a
 * {@see MalformedInputException} (malformed JSON or a body that is not a JSON
 * object, status 400) or an {@see InputValidationException} (schema violation,
 * status 422, with the operation name and the error list as data). Both are
 * `\RuntimeException`s and implement `HttpExceptionInterface`, so API Platform
 * turns them into problem responses with that status; a console command catches
 * the marker interface or `\RuntimeException` and reports the message. An
 * operation without a schema throws a {@see NoInputSchemaException}
 * (`\LogicException`).
 *
 * Not covered by either catch style: `validate()` encodes its input to JSON
 * and lets a `\JsonException` escape when that fails (e.g. invalid UTF-8 or
 * `NAN`); it is neither a `\RuntimeException` nor an
 * {@see InputRejectedExceptionInterface}.
 */
final class InputSchemaValidator
{
    public function __construct(
        private readonly InputSchemaResolverInterface $resolver,
    ) {
    }

    /**
     * Decode a raw JSON request body and validate it. An empty body counts as
     * an empty object.
     *
     * @param array<string,mixed> $context resolution context for the resolver
     *                                      chain, e.g. a resource id
     * @return array<string,mixed> the decoded, valid input
     *
     * @throws MalformedInputException  malformed JSON or not a JSON object (400)
     * @throws InputValidationException the input violates the schema (422)
     * @throws NoInputSchemaException   the operation has no input schema
     */
    public function validateRaw(string $operationName, string $rawJson, array $context = []): array
    {
        $rawJson = trim($rawJson);
        if ($rawJson === '') {
            $rawJson = '{}';
        }

        try {
            $payload = json_decode($rawJson, false, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new MalformedInputException('Invalid JSON: '.$e->getMessage(), $e);
        }
        if (!$payload instanceof \stdClass) {
            throw new MalformedInputException('The request body must be a JSON object.');
        }

        $this->validatePayload($operationName, $payload, $context);

        return json_decode($rawJson, true);
    }

    /**
     * Validate already decoded input, e.g. the options of a console command.
     *
     * @param array<string,mixed> $data
     * @param array<string,mixed> $context resolution context for the resolver
     *                                      chain, e.g. a resource id
     *
     * @throws \JsonException          the input cannot be JSON-encoded (e.g. invalid UTF-8, `NAN`)
     * @throws InputValidationException the input violates the schema (422)
     * @throws NoInputSchemaException   the operation has no input schema
     */
    public function validate(string $operationName, array $data, array $context = []): void
    {
        // json_encode([]) is a JSON list; the input of an operation is an object
        $payload = $data === []
            ? new \stdClass()
            : json_decode(json_encode($data, JSON_THROW_ON_ERROR), false, 512, JSON_THROW_ON_ERROR);

        $this->validatePayload($operationName, $payload, $context);
    }

    /**
     * @param array<string,mixed> $context
     */
    private function validatePayload(string $operationName, mixed $payload, array $context): void
    {
        $schema = $this->resolver->resolve($operationName, $context);
        if ($schema === null) {
            throw new NoInputSchemaException($operationName);
        }

        $result = (new Validator())->validate(
            $payload,
            json_decode(json_encode($schema, JSON_THROW_ON_ERROR), false, 512, JSON_THROW_ON_ERROR)
        );
        if (!$result->isValid()) {
            /** @var array<string,list<string>> $errors */
            $errors = (new ErrorFormatter())->format($result->error());
            throw new InputValidationException($operationName, $errors);
        }
    }
}
