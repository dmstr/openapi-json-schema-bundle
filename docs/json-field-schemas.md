<!-- file generated with AI assistance: Claude Code - 2026-12-14 22:39:15 UTC -->

# JSON field schemas

[Documentation index](README.md) · [Package README](../README.md)

API Platform derives the schema of a PHP `array` property from its type, so a JSON column appears as an untyped map. `JsonFieldSchemaDecorator` replaces that schema with a real JSON Schema for every property that carries `#[JsonSchema]`, in the definitions and in the root properties of each schema API Platform builds.

## The attribute

```php
use Dmstr\OpenApiJsonSchema\Attribute\JsonSchema;

class Customer
{
    #[ORM\Column(type: Types::JSON)]
    #[JsonSchema(schemaName: 'metadata')]
    private array $metadataJson = [];

    #[ORM\Column(type: Types::JSON)]
    #[JsonSchema]                      // schema name "user_settings"
    private array $userSettingsJson = [];
}
```

Without `schemaName` the name is derived from the property: a trailing `Json` is removed and camelCase becomes snake_case (`metadataJson` to `metadata`, `userSettingsJson` to `user_settings`).

The attribute is read from the resource class of the schema being built. A property of an output DTO or of an embedded class with the attribute is not found when the schema belongs to another class.

## Where the schema comes from

1. If the resource class implements `Interface\JsonSchemaProviderInterface`, the decorator calls the static `getJsonSchema($schemaName)`. It receives the schema name, not the property name. A returned array is used.
2. Otherwise, or when it returns null, the file `{schema_base_path}/{class}-{schemaName}.json` is loaded. `{class}` is the short class name in lowercase without separators: `Customer` gives `customer-metadata.json`, `ApiConfiguration` gives `apiconfiguration-config.json`.
3. Without a file, or with a file that is not valid JSON, the property keeps API Platform's schema. In the definitions the decorator logs a missing file at level `debug` and invalid JSON at level `warning`; root-level properties are skipped silently.

`getJsonSchema()` is the hook for schemas that are computed at runtime, for example from the [schema registry](schema-registry.md). Because the method is static, the decorator offers the registry as `JsonFieldSchemaDecorator::getSchemaRegistry()`; it returns null until the decorator has been created.

## What reaches the OpenAPI document

The decorator does not copy the schema as it is; it builds the property schema from a fixed set of keywords:

| Schema | Property schema |
|---|---|
| `anyOf` without `type` | `description` (empty string if missing) and `anyOf` |
| anything else | `type` (default `object`), `description` (empty string if missing), `properties` (default empty), `required`, `additionalProperties` (default `false`), plus `anyOf` if present |

In both cases the vendor extensions at the schema's root (`x-*`, e.g. the Jedison options `x-deactivateNonRequired` or `x-enablePropertiesToggle`) are kept; a keyword of the table wins over an extension of the same name. All other root keywords are dropped, among them `$schema`, `$id`, `title`, `items` and `$defs`/`definitions`, so a schema file must not rely on a `$ref` into its own definitions. Keywords inside `properties` are kept unchanged.

Within the definitions, the decorator also removes a snake_case property ending in `_json` when the camelCase property exists as well (`metadata_json` next to `metadataJson`), so the API shows one name.

See also: [schema-registry.md](schema-registry.md), [jedison-grid.md](jedison-grid.md), [configuration.md](configuration.md)
