<!-- file generated with AI assistance: Claude Code - 2026-12-14 22:39:15 UTC -->

# Operation input schemas

[Documentation index](README.md) · [Package README](../README.md)

A custom API Platform operation (an action such as "publish" or "prune") often takes a small input object that is no resource. Its JSON Schema lives in a file next to the entity; the same schema is published in the OpenAPI document and validated by [`InputSchemaValidator`](input-validation.md), so the documented and the enforced input cannot drift apart. Operations are identified by their name, which API Platform also uses as OpenAPI `operationId`.

## The resolver chain

`Service\ChainInputSchemaResolver` asks every service tagged `dmstr_openapi_json_schema.input_resolver`, highest `priority` first; the first one whose `supports($operationName, $context)` returns true resolves the schema. Without a supporting member `resolve()` returns null. The interface alias `Interface\InputSchemaResolverInterface` points to the chain, so the validator, the OpenAPI decorator and any autowired consumer use the whole chain.

A custom resolver implements `InputSchemaResolverInterface` with `supports()` and `resolve()`, both taking an optional `$context` array, for example a resource id for schemas that differ per instance. Tag it above the file resolver to take precedence:

```yaml
App\Schema\TenantInputSchemaResolver:
    tags: [{ name: dmstr_openapi_json_schema.input_resolver, priority: 10 }]
```

The OpenAPI document is built without context, so a dynamic resolver returns a representative schema or null there. `InputSchemaValidator` hands its optional `$context` to the chain, so input can be validated against the per-instance schema, see [input-validation.md](input-validation.md).

## The file resolver

`Service\OperationInputSchemaResolver` maps an operation name to a file. The application registers it, see [configuration.md](configuration.md).

| Argument | Type | Meaning |
|---|---|---|
| `$schemaBasePaths` | list of directories | path-convention roots, searched in order |
| `$entityResolutionRoots` | list of `[directory, namespacePrefix]` | entity-local roots, tried before the base paths; the namespace prefix is currently not evaluated |

For the operation `book_edition_publish` the name is split at the last underscore into the entity stem `book_edition` and the verb `publish`:

1. **Entity-local:** in each entity root in order, `{root}/BookEdition/publish.input.json`, then any directory named `BookEdition` below the root (`{root}/Catalog/BookEdition/publish.input.json`).
2. **Path convention:** in each base path in order, `{base}/book-edition-publish-input.json` (underscores become hyphens).

The first hit wins. Lookups, misses included, are cached per resolver instance. A file that cannot be read or holds invalid JSON resolves to null; since the file exists, the resolver still claims the operation, and the chain asks no further member. Operation names without an underscore are only found by the path convention.

`getSchemaFile()` returns the path, `loadSchema()` the decoded schema, and `isRequired()` whether the schema's top level lists required properties.

## Publishing the schema in OpenAPI

`OpenApi\OperationInputSchemaDecorator` decorates `api_platform.openapi.factory`. For every path and every HTTP method it resolves the `operationId` through the chain and leaves operations without a schema untouched, so standard CRUD operations keep API Platform's request body. How the schema binds depends on the method:

| Method | Binding |
|---|---|
| POST, PUT, PATCH | `requestBody` with content type `application/json`: the schema without `$schema` and `$id`, its `description` as body description, required when the schema lists required properties |
| GET, DELETE | one `in: query` parameter per top-level property, with the property schema, its `description` and `required` from the schema's `required` list |

GET and DELETE bodies have no defined semantics (RFC 9110) and are dropped by many intermediaries, so their input schemas must be flat objects of scalar properties. Parameters that exist already, such as path ids, are kept, and a schema property with the same name is skipped.

`InputSchemaValidator` does not read query parameters; it validates a raw body or an array the caller passes in.

See also: [input-validation.md](input-validation.md), [configuration.md](configuration.md)
