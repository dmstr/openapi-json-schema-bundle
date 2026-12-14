<!-- file generated with AI assistance: Claude Code - 2026-12-14 22:39:15 UTC -->

# Schema registry

[Documentation index](README.md) · [Package README](../README.md)

Several independent components can each contribute one JSON Schema; `Service\SchemaRegistry` merges them into one schema whose `anyOf` accepts input that matches any of them. The typical case is a configuration field whose shape depends on a type, where every adapter or extension describes its own shape.

## Providers

A provider implements `Interface\SchemaProviderInterface` and is tagged `dmstr_openapi_json_schema.provider`:

```php
use Dmstr\OpenApiJsonSchema\Interface\SchemaProviderInterface;

final class GitHubExtension implements SchemaProviderInterface
{
    public function getName(): string
    {
        return 'github';                       // unique per registry
    }

    public function getSchemaPath(): string
    {
        return __DIR__.'/../schema.json';      // absolute path of a JSON Schema file
    }
}
```

The bundle tags no provider on its own; see [configuration.md](configuration.md) for the `_instanceof` rule. A second provider with the same name replaces the first and logs a `warning`. Providers can also be added at runtime with `register()`.

## The merged schema

`getUnifiedSchema()` returns:

```json
{
    "$schema": "https://json-schema.org/draft-07/schema#",
    "description": "Unified schema from 2 provider(s). Must match one of the available schemas.",
    "anyOf": [ { "...": "schema of github" }, { "...": "schema of gitlab" } ]
}
```

The branches are the decoded provider files, in registration order. There is no discriminator: a branch that should be chosen by a property value has to say so itself, for example with a `const`. Each branch's `title` is what form generators usually show as the label of the choice.

Without any provider the result is the boolean schema `false`, which rejects every input, because an empty `anyOf` is not a valid JSON Schema; the registry logs a `warning`. The return type is therefore `array|bool`.

A provider whose file does not exist, cannot be read or holds invalid JSON makes `getUnifiedSchema()` throw a `\RuntimeException` naming the provider and the path.

`getProvider($name)` and `getProviders()` return the registered providers.

## Caching

The merged schema is stored in the `cache.app` pool under the key `dmstr_openapi_json_schema_unified` for `cache_ttl` seconds (default 3600). `invalidateCache()` removes it, and `bin/console cache:pool:clear cache.app` clears the whole pool.

Every `register()` call removes the cached schema, and the container calls it for each tagged provider when it creates the registry. With providers, each new instance of the registry therefore starts with a fresh merge: in a PHP-FPM application the cache saves the work within one request, and `cache_ttl` takes effect in long-running processes such as Messenger workers. Without providers nothing is removed, so a cached schema from before survives until it expires.

To use the merged schema as the schema of a JSON column, return it from `getJsonSchema()` of the entity, see [json-field-schemas.md](json-field-schemas.md). `app:schema:dump` prints it, see [console-commands.md](console-commands.md).

See also: [json-field-schemas.md](json-field-schemas.md), [console-commands.md](console-commands.md), [configuration.md](configuration.md)
