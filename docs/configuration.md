<!-- file generated with AI assistance: Claude Code - 2026-12-14 22:39:15 UTC -->

# Configuration

[Documentation index](README.md) · [Package README](../README.md)

## Configuration tree

```yaml
dmstr_openapi_json_schema:
    schema_base_path: '%kernel.project_dir%/config/schemas'
    cache_ttl: 3600
```

| Key | Default | Used by |
|---|---|---|
| `schema_base_path` | `%kernel.project_dir%/config/schemas` | `JsonFieldSchemaDecorator`, directory of the `#[JsonSchema]` files ([json-field-schemas.md](json-field-schemas.md)) |
| `cache_ttl` | `3600` | `SchemaRegistry`, lifetime of the merged provider schema in seconds, at least 0 ([schema-registry.md](schema-registry.md)) |

Both values are also container parameters, `%dmstr_openapi_json_schema.schema_base_path%` and `%dmstr_openapi_json_schema.cache_ttl%`, so the application can pass the base path to its own `OperationInputSchemaResolver`. The bundle reads no environment variables and prepends no configuration of other bundles.

## Services the bundle registers

All services are private unless noted; the service id is the class name.

| Service | Role |
|---|---|
| `Service\SchemaRegistry` | merges the schemas of all services tagged `dmstr_openapi_json_schema.provider`; uses `cache.app` and `logger` |
| `OpenApi\JsonFieldSchemaDecorator` | decorates `api_platform.json_schema.schema_factory` at priority 10 |
| `OpenApi\JedisonGridSchemaDecorator` | decorates `api_platform.json_schema.schema_factory` at priority -10, so it runs after `JsonFieldSchemaDecorator` |
| `Service\ChainInputSchemaResolver` | resolver chain over the services tagged `dmstr_openapi_json_schema.input_resolver` |
| `Interface\InputSchemaResolverInterface` | alias of the chain; autowiring the interface gets the chain |
| `Service\InputSchemaValidator` | public; validates input against the schema of the chain |
| `Command\DumpSchemaCommand` | `app:schema:dump`, tagged through autoconfiguration |

Class names are relative to `Dmstr\OpenApiJsonSchema\`.

## Services the application wires

The bundle cannot know where the input schema files of an application lie, so it registers no member of the resolver chain and does not publish input schemas on its own:

```yaml
services:
    # Schema providers of the application. An _instanceof rule only reaches the
    # services of the file it is in; a bundle tags its providers itself.
    _instanceof:
        Dmstr\OpenApiJsonSchema\Interface\SchemaProviderInterface:
            tags: ['dmstr_openapi_json_schema.provider']

    # File resolver: entity-local files first, then the path convention.
    Dmstr\OpenApiJsonSchema\Service\OperationInputSchemaResolver:
        arguments:
            $schemaBasePaths: ['%dmstr_openapi_json_schema.schema_base_path%']
            $entityResolutionRoots: [['%kernel.project_dir%/src/Entity', 'App\Entity']]
        tags: [{ name: dmstr_openapi_json_schema.input_resolver, priority: 0 }]

    # Publishes the resolved schemas in the OpenAPI document.
    Dmstr\OpenApiJsonSchema\OpenApi\OperationInputSchemaDecorator:
        decorates: api_platform.openapi.factory
        arguments:
            $decorated: '@.inner'
            $resolver: '@Dmstr\OpenApiJsonSchema\Interface\InputSchemaResolverInterface'
```

| Service | Without it |
|---|---|
| `OperationInputSchemaResolver`, tagged | the chain has no member: `resolve()` returns null, `InputSchemaValidator` throws `NoInputSchemaException` |
| `OperationInputSchemaDecorator` | input schemas are validated, but the OpenAPI document keeps API Platform's default request body |
| provider tag | `SchemaRegistry::getUnifiedSchema()` returns `false` |

A bundle that ships input schemas for its own operations registers a further `OperationInputSchemaResolver` under its own service id, with its own entity root and tag priority, so it does not depend on the application's directories. [operation-input-schemas.md](operation-input-schemas.md) describes the arguments.

## Tags

| Tag | Attribute | Collected by |
|---|---|---|
| `dmstr_openapi_json_schema.provider` | none | `SchemaRegistry::registerProviders()`; services implement `SchemaProviderInterface` |
| `dmstr_openapi_json_schema.input_resolver` | `priority`, higher is asked first | `ChainInputSchemaResolver`; services implement `InputSchemaResolverInterface` |

See also: [schema-registry.md](schema-registry.md), [operation-input-schemas.md](operation-input-schemas.md), [json-field-schemas.md](json-field-schemas.md)
