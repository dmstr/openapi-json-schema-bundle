<!-- file generated with AI assistance: Claude Code - 2026-06-09 19:27:00 UTC -->

# dmstr/openapi-json-schema-bundle

Inject JSON Schemas into OpenAPI documentation for API Platform.

## Features (planned)

- `SchemaRegistry` — merges provider schemas into a discriminated `anyOf`. Without registered providers, the unified schema is the boolean schema `false`, which rejects every input.
- `#[JsonSchema]` attribute — references entity-local JSON Schema files
- `OperationInputSchemaResolver` — entity-local + path-fallback schema lookup
- `InputSchemaValidator` — validates operation input (raw request body or decoded CLI options) against the schema the resolver chain returns. Malformed JSON or a body that is not a JSON object throws `MalformedInputException` (status 400), a schema violation `InputValidationException` (status 422, with `getOperationName()` and `getErrors()`, a map of JSON pointer to messages); both are `\RuntimeException`s, implement `HttpExceptionInterface` and `InputRejectedExceptionInterface`. An operation without a schema throws `NoInputSchemaException` (`\LogicException`)
- OpenAPI decorators: `JsonFieldSchemaDecorator`, `JedisonGridSchemaDecorator`,
  `OperationInputSchemaDecorator`
- `DumpSchemaCommand` — CLI utility

## License

MIT © diemeisterei GmbH
