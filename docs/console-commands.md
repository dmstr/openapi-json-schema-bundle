<!-- file generated with AI assistance: Claude Code - 2026-12-14 22:39:15 UTC -->

# Console commands

[Documentation index](README.md) · [Package README](../README.md)

## app:schema:dump

```bash
bin/console app:schema:dump
```

Prints the merged schema of the [schema registry](schema-registry.md) as pretty-printed JSON, the same value `SchemaRegistry::getUnifiedSchema()` returns: from the cache if it holds one, otherwise freshly merged. Without providers the output is `false`. The command has no options and exits with 0; a missing or invalid provider file ends it with the registry's `\RuntimeException`.

Use it to check which branches the registry merges, for example when the branch of a newly added provider does not appear: a provider without the tag `dmstr_openapi_json_schema.provider` is missing from the output.

The bundle registers the command from the release after 0.6.1 on; before, the class existed without a service definition.

See also: [schema-registry.md](schema-registry.md)
