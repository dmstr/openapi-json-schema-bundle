<!-- file generated with AI assistance: Claude Code - 2026-12-14 22:39:15 UTC -->

# Documentation

[Package README](../README.md)

| File | Content |
|---|---|
| [configuration.md](configuration.md) | Configuration tree, parameters, the services the bundle registers and those the application wires, tags |
| [json-field-schemas.md](json-field-schemas.md) | `#[JsonSchema]` on JSON columns: file lookup, computed schemas, what reaches the OpenAPI document |
| [schema-registry.md](schema-registry.md) | Schema providers, the merged `anyOf` schema, caching |
| [operation-input-schemas.md](operation-input-schemas.md) | Input schemas of custom operations: resolver chain, file lookup, request body and query parameters |
| [input-validation.md](input-validation.md) | `InputSchemaValidator` for REST bodies and CLI options, exceptions and status codes |
| [jedison-grid.md](jedison-grid.md) | Grid layout hints added to every schema with properties |
| [console-commands.md](console-commands.md) | `app:schema:dump` |
| [upgrading.md](upgrading.md) | Upgrade steps for breaking releases |
| [development.md](development.md) | Running the tests |

Where to start: [configuration.md](configuration.md), because the operation input schemas need services the application registers itself.
