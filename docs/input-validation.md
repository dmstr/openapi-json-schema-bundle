<!-- file generated with AI assistance: Claude Code - 2026-12-14 22:39:15 UTC -->

# Input validation

[Documentation index](README.md) · [Package README](../README.md)

`Service\InputSchemaValidator` validates the input of an operation against the schema the [resolver chain](operation-input-schemas.md) returns for it, with `opis/json-schema`. A REST processor and its CLI mirror that both call it enforce the input the OpenAPI document publishes. The service is public and autowirable.

## Methods

```php
// REST: the raw request body. An empty body counts as {}.
$input = $validator->validateRaw('book_edition_publish', $request->getContent());

// CLI or other callers: already decoded input. [] counts as {}.
$validator->validate('book_edition_publish', ['edition' => 2, 'dryRun' => true]);
```

`validateRaw()` returns the decoded body as an associative array. Defaults declared in the schema are not applied; the caller falls back to its own defaults.

Both methods take an optional third argument `$context` and hand it unchanged to the resolver chain, for resolvers that compute a schema per resource instance:

```php
$input = $validator->validateRaw('task_complete', $request->getContent(), ['id' => $taskId]);
```

Without it every resolver is asked with an empty context; the file resolver ignores the context either way.

## Exceptions

| Exception | When | Status |
|---|---|---|
| `Exception\MalformedInputException` | `validateRaw()`: the body is no valid JSON, or not a JSON object | 400 |
| `Exception\InputValidationException` | the input violates the schema | 422 |
| `Exception\NoInputSchemaException` | no member of the chain has a schema for the operation | none, `\LogicException` |
| `\JsonException` | `validate()`: the array cannot be encoded as JSON (invalid UTF-8, `NAN`) | none |

The first two extend `\RuntimeException` and implement Symfony's `HttpExceptionInterface`, so API Platform turns them into problem responses with that status, and the marker `Exception\InputRejectedExceptionInterface`, which a console command catches to report the message. `NoInputSchemaException` is a configuration error, not a problem of the input, and is not part of the marker. `\JsonException` is caught by neither.

`InputValidationException` carries `getOperationName()` and `getErrors()`, a map of data location to a list of messages. The keys are the strings of the validator library, not strict RFC 6901 pointers: the root is `/`, non-ASCII segments are percent-encoded, and a missing required property or an additional property is reported on `/`. The validator reports one error by default, so the map normally has one entry. `NoInputSchemaException` also carries `getOperationName()`.

A console command typically maps the marker to an exit code:

```php
try {
    $this->validator->validate('book_edition_publish', $options);
} catch (InputRejectedExceptionInterface $e) {
    $io->error($e->getMessage());

    return Command::INVALID;
}
```

See also: [operation-input-schemas.md](operation-input-schemas.md), [upgrading.md](upgrading.md)
