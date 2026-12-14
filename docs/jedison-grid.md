<!-- file generated with AI assistance: Claude Code - 2026-12-14 22:39:15 UTC -->

# Jedison grid hints

[Documentation index](README.md) · [Package README](../README.md)

`OpenApi\JedisonGridSchemaDecorator` adds layout hints for Jedison forms to the schemas API Platform builds. It decorates `api_platform.json_schema.schema_factory` after `JsonFieldSchemaDecorator`, so the hints land on the final property set. It is always active; clients that do not know the `x-*` keywords ignore them.

For every schema with properties, also inside the `allOf` branches of JSON-LD schemas, the decorator:

1. sets `x-format: grid` on the object, unless it has an `x-format`;
2. puts every property into a group and sets `x-grid: {columnsMd: N}` by its width;
3. adds `newRow: true` when a property belongs to another group than the previous one.

| Group | Match, first wins | `columnsMd` |
|---|---|---|
| timestamp | name `createdAt`, `updatedAt`, `deletedAt` | 4 (`createdAt` always starts a row) |
| main | name `name`, `title`, `slug` | 8 |
| identifier | `format: uuid` | 6 |
| relation | `format: iri-reference` | 6 |
| date | `format: date` or `date-time` | 4 |
| flag | `type: boolean`, also nullable | 3 |
| number | `type: integer` or `number` | 3 |
| descriptive | `type: string` with another or no format | 6 |
| none | objects, arrays, no detectable type | no hint, full width |

A property without a hint, or with its own `x-grid`, counts as a group break, so the next property starts a new row. A schema without `properties` gets no `x-format`.

An `x-grid` that is already set wins and is never overwritten; set it per property in the resource:

```php
#[ApiProperty(jsonSchemaContext: ['x-grid' => ['columnsMd' => 4]])]
private ?string $isbn = null;
```

See also: [json-field-schemas.md](json-field-schemas.md), [configuration.md](configuration.md)
