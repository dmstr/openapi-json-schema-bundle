<!-- file generated with AI assistance: Claude Code - 2026-12-14 22:39:15 UTC -->

# Development

[Documentation index](README.md) · [Package README](../README.md)

PHPUnit runs in a CLI-only container with PHP 8.4; no host PHP is needed:

```bash
docker compose run --rm php
```

The container runs `composer install` and then `vendor/bin/phpunit`. The same suite runs on GitHub Actions (`.github/workflows/tests.yml`) with PHP 8.4 for pushes to `main`, `master` and `feature/**` and for pull requests.

The tests are unit tests without a kernel: the decorators get stub factories and resolvers, the resolver and the registry work on temporary directories, and `tests/DependencyInjection` loads the bundle's service definitions into a bare `ContainerBuilder`.

See also: [configuration.md](configuration.md)
