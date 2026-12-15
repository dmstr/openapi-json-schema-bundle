<!-- file generated with AI assistance: Claude Code - 2026-11-23 22:49:19 UTC -->

# Changelog

All notable changes to this bundle are documented here. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.0.0/), and the bundle uses [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [0.7.0] - 2026-12-14

### Added
- `InputSchemaValidator::validateRaw()` and `validate()` take an optional third argument `$context` and hand it to the `InputSchemaResolverInterface` chain, so input is validated against a schema a resolver computes per resource instance (e.g. the form of one task, keyed by `id`), not only against the static schema of the operation. Without the argument the behaviour is unchanged.
- `LICENSE` file (MIT, as declared in `composer.json`).

### Changed
- `InputSchemaValidator` throws its own exceptions in `Dmstr\OpenApiJsonSchema\Exception` instead of Symfony HTTP exceptions: `InputValidationException` (schema violation, 422) carries the operation name and the error list (`getOperationName()`, `getErrors()`, a map of JSON pointer to messages); `MalformedInputException` (malformed JSON or a body that is not a JSON object, 400); `NoInputSchemaException` (`\LogicException`, no schema for the operation) carries the operation name. The first two extend `\RuntimeException` and implement `HttpExceptionInterface` and the marker `InputRejectedExceptionInterface`. Code that catches `UnprocessableEntityHttpException`, `BadRequestHttpException` or their base class `HttpException` around the validator no longer matches; catching `HttpExceptionInterface` or `\RuntimeException` still does. The same holds for configuration keyed by class: entries naming `HttpException` or the two leaf classes in `framework.exceptions` (status, log level; the log level of these errors falls back to the default) or in API Platform's `exception_to_status` no longer apply. Status codes and message texts are unchanged, so REST responses are the same.
- README restructured into Introduction, Installation, Configuration, Usage and Features; the details moved to `docs/` (configuration, JSON field schemas, schema registry, operation input schemas, input validation, Jedison grid, console commands, upgrading, development). The README no longer calls the features planned and documents which services the application registers itself.
- The package description names the input validation.
- Docblocks state that the bundle registers no member of the resolver chain and that its `_instanceof` rule does not tag providers of the application; examples in docblocks and tests use neutral names. The description of `app:schema:dump` no longer mentions API configurations.

### Fixed
- `symfony/yaml` is a runtime requirement: the extension loads `config/services.yaml`, and without the package the bundle failed to boot.
- `app:schema:dump` is registered as a console command; before, `DumpSchemaCommand` had no service definition. `symfony/console` is required for it.

## [0.6.1] - 2026-12-07

### Fixed
- `JsonFieldSchemaDecorator` keeps the vendor extensions (`x-*`) at the root of a field schema, e.g. the Jedison options `x-deactivateNonRequired` and `x-enablePropertiesToggle`, for object and anyOf-only schemas. Before, only `type`, `description`, `properties`, `required`, `additionalProperties` and `anyOf` reached the OpenAPI document; extensions inside `properties` were kept already. Keys of the field schema win over an extension of the same name.

## [0.6.0] - 2026-11-25

### Changed
- `SchemaRegistry::getUnifiedSchema()` returns `array|bool` instead of `array`. Callers typed against `array` must handle `false`.
- Without registered schema providers, the unified schema is the boolean JSON schema `false`, which rejects all input (fail closed). It replaces the schema with an empty `anyOf`, which is invalid JSON Schema and made opis throw an `InvalidKeywordException` (#3).
- The upgrade does not invalidate the unified schema cache: without providers, a warm cache keeps serving the old schema with the empty `anyOf` until its TTL expires (`cache_ttl`, default 3600 s). Clear the cache after upgrading.
- `JsonFieldSchemaDecorator` resolves the `#[JsonSchema]` attribute lookup at most once per class and property per decorator instance, negative results included; the output is unchanged (dmstr/api-platform-utils-bundle#14).

## [0.5.0] - 2026-11-23

### Added
- `InputSchemaValidator` service: validates the input of an operation, a raw JSON request body (`validateRaw()`) or decoded input such as console options (`validate()`), against the JSON-Schema the `InputSchemaResolverInterface` chain resolves for it. Malformed JSON is a 400, a schema violation a 422 (`symfony/http-kernel` exceptions), an operation without a schema a `LogicException`. A REST processor and its CLI mirror thus enforce the request body the OpenAPI document publishes.
- `opis/json-schema` ^2.6 and `symfony/http-kernel` ^7.0 are required (`opis/json-schema` was a suggestion before).

[Unreleased]: https://github.com/dmstr/openapi-json-schema-bundle/compare/0.6.1...HEAD
[0.6.1]: https://github.com/dmstr/openapi-json-schema-bundle/compare/0.6.0...0.6.1
[0.6.0]: https://github.com/dmstr/openapi-json-schema-bundle/compare/0.5.0...0.6.0
[0.5.0]: https://github.com/dmstr/openapi-json-schema-bundle/compare/0.4.0...0.5.0
