<!-- file generated with AI assistance: Claude Code - 2026-06-09 19:27:00 UTC -->

# dmstr/openapi-json-schema-bundle

[![Packagist](https://img.shields.io/packagist/v/dmstr/openapi-json-schema-bundle)](https://packagist.org/packages/dmstr/openapi-json-schema-bundle) [![Tests](https://github.com/dmstr/openapi-json-schema-bundle/actions/workflows/tests.yml/badge.svg)](https://github.com/dmstr/openapi-json-schema-bundle/actions/workflows/tests.yml) [![License](https://img.shields.io/packagist/l/dmstr/openapi-json-schema-bundle)](LICENSE)

JSON Schemas for API Platform 4. JSON columns get their real structure in the OpenAPI document instead of an untyped map, schemas contributed by several providers are merged into one `anyOf` schema, and custom operations publish a JSON Schema as request body that a REST processor and its CLI mirror validate their input against. Object schemas also get grid layout hints for Jedison forms. For API Platform applications and bundles whose clients generate forms from the OpenAPI document.

## Installation

Requirements: PHP >= 8.4, Symfony 7 with FrameworkBundle, Console and Yaml, API Platform 4.2 with its Symfony bundle (`api-platform/symfony`, also part of `api-platform/core`), whose schema and OpenAPI factories the decorators extend, `opis/json-schema` 2.6.

```bash
composer require dmstr/openapi-json-schema-bundle
```

Symfony Flex registers the bundle. Without Flex, add it to `config/bundles.php` after the bundles it needs:

```php
Symfony\Bundle\FrameworkBundle\FrameworkBundle::class => ['all' => true],
ApiPlatform\Symfony\Bundle\ApiPlatformBundle::class => ['all' => true],
Dmstr\OpenApiJsonSchema\OpenApiJsonSchemaBundle::class => ['all' => true],
```

## Configuration

Both keys are optional; these are the defaults:

```yaml
# config/packages/dmstr_openapi_json_schema.yaml
dmstr_openapi_json_schema:
    schema_base_path: '%kernel.project_dir%/config/schemas'  # files for #[JsonSchema] fields
    cache_ttl: 3600                                          # seconds, merged provider schema
```

The bundle registers the schema registry, both schema-factory decorators, the resolver chain, the validator and the dump command. The file resolver for operation input schemas, the OpenAPI decorator that publishes them and the tagging of schema providers are left to the application, which decides the directories and the namespace:

```yaml
# config/services.yaml
services:
    _instanceof:
        Dmstr\OpenApiJsonSchema\Interface\SchemaProviderInterface:
            tags: ['dmstr_openapi_json_schema.provider']

    Dmstr\OpenApiJsonSchema\Service\OperationInputSchemaResolver:
        arguments:
            $schemaBasePaths: ['%dmstr_openapi_json_schema.schema_base_path%']
            $entityResolutionRoots: [['%kernel.project_dir%/src/Entity', 'App\Entity']]
        tags: [{ name: dmstr_openapi_json_schema.input_resolver, priority: 0 }]

    Dmstr\OpenApiJsonSchema\OpenApi\OperationInputSchemaDecorator:
        decorates: api_platform.openapi.factory
        arguments:
            $decorated: '@.inner'
            $resolver: '@Dmstr\OpenApiJsonSchema\Interface\InputSchemaResolverInterface'
```

Without the resolver the chain has no member: operations publish no input schema and `InputSchemaValidator` throws `NoInputSchemaException`. [docs/configuration.md](docs/configuration.md) lists every service, tag and parameter.

## Usage

A typed JSON column: the attribute names the schema, the file lies in `schema_base_path`.

```php
use Dmstr\OpenApiJsonSchema\Attribute\JsonSchema;

class Customer
{
    #[ORM\Column(type: Types::JSON)]
    #[JsonSchema(schemaName: 'metadata')]   // config/schemas/customer-metadata.json
    private array $metadataJson = [];
}
```

A custom operation named `book_edition_publish` with the input schema `src/Entity/BookEdition/publish.input.json`, validated in its processor:

```php
$input = $this->inputSchemaValidator->validateRaw('book_edition_publish', $request->getContent());
// throws MalformedInputException (400) or InputValidationException (422)
```

| Entry point | Purpose |
|---|---|
| `#[JsonSchema]` attribute | JSON field schema in the OpenAPI document |
| `SchemaProviderInterface`, tag `dmstr_openapi_json_schema.provider` | contribute one branch to the merged `anyOf` schema |
| `SchemaRegistry::getUnifiedSchema()` | the merged schema, cached |
| `InputSchemaResolverInterface`, tag `dmstr_openapi_json_schema.input_resolver` | resolver chain for operation input schemas |
| `InputSchemaValidator::validateRaw()` / `validate()` | validate a request body or decoded CLI options |
| `app:schema:dump` | print the merged schema |

## Features

- `#[JsonSchema]` replaces the untyped schema of a JSON column with a schema file or a schema the entity computes ([docs/json-field-schemas.md](docs/json-field-schemas.md))
- Schema providers merged into one `anyOf` schema, cached, the boolean schema `false` without providers ([docs/schema-registry.md](docs/schema-registry.md))
- Per-operation input schemas from entity-local or path-convention files, extensible by a priority-ordered resolver chain ([docs/operation-input-schemas.md](docs/operation-input-schemas.md))
- Input schemas published as OpenAPI request body, or as query parameters for GET and DELETE ([docs/operation-input-schemas.md](docs/operation-input-schemas.md))
- One validator for REST bodies and CLI options, with own exceptions for 400 and 422 ([docs/input-validation.md](docs/input-validation.md))
- Jedison grid layout hints (`x-format`, `x-grid`) on every schema with properties ([docs/jedison-grid.md](docs/jedison-grid.md))
- `app:schema:dump` prints the merged provider schema ([docs/console-commands.md](docs/console-commands.md))

## Documentation

Detailed documentation: [docs/README.md](docs/README.md). Changes per release: [CHANGELOG.md](CHANGELOG.md).

## License

MIT, see [LICENSE](LICENSE).
