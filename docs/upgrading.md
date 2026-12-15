<!-- file generated with AI assistance: Claude Code - 2026-12-14 22:39:15 UTC -->

# Upgrading

[Documentation index](README.md) · [Package README](../README.md)

Steps for the releases that need action. All other changes are listed in the [CHANGELOG](../CHANGELOG.md).

## 0.6.x to the next release

`InputSchemaValidator` throws its own exceptions instead of Symfony's HTTP exceptions, see [input-validation.md](input-validation.md). Status codes and messages are unchanged, so REST responses stay the same.

1. Replace `catch` blocks around the validator that name `UnprocessableEntityHttpException`, `BadRequestHttpException` or `HttpException` by `InputRejectedExceptionInterface`, or by the single classes `InputValidationException` and `MalformedInputException`. Catching `HttpExceptionInterface` or `\RuntimeException` still works.
2. Check configuration keyed by exception class, `framework.exceptions` and API Platform's `exception_to_status`: entries for the old classes no longer apply to these errors.

## 0.5.x to 0.6.0

1. `SchemaRegistry::getUnifiedSchema()` returns `array|bool`. Code typed against `array` handles `false`, the schema without providers.
2. Clear the cache after deploying (`bin/console cache:pool:clear cache.app`): without providers a warm cache keeps the old schema with an empty `anyOf` until `cache_ttl` expires.

See also: [input-validation.md](input-validation.md), [schema-registry.md](schema-registry.md)
