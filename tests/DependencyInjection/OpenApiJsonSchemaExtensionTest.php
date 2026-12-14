<?php
// file generated with AI assistance: Claude Code - 2026-12-14 22:36:05 UTC

declare(strict_types=1);

namespace Dmstr\OpenApiJsonSchema\Tests\DependencyInjection;

use Dmstr\OpenApiJsonSchema\DependencyInjection\OpenApiJsonSchemaExtension;
use Dmstr\OpenApiJsonSchema\Interface\InputSchemaResolverInterface;
use Dmstr\OpenApiJsonSchema\Service\ChainInputSchemaResolver;
use Dmstr\OpenApiJsonSchema\Service\InputSchemaValidator;
use Dmstr\OpenApiJsonSchema\Service\SchemaRegistry;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * Which services the bundle registers itself, and the parameters it derives
 * from its configuration tree.
 */
final class OpenApiJsonSchemaExtensionTest extends TestCase
{
    private function load(array $config = []): ContainerBuilder
    {
        $container = new ContainerBuilder();
        (new OpenApiJsonSchemaExtension())->load([$config], $container);

        return $container;
    }

    public function testRegistersRegistryChainAndValidator(): void
    {
        $container = $this->load();

        self::assertTrue($container->hasDefinition(SchemaRegistry::class));
        self::assertTrue($container->hasDefinition(ChainInputSchemaResolver::class));
        self::assertSame(ChainInputSchemaResolver::class, (string) $container->getAlias(InputSchemaResolverInterface::class));
        self::assertTrue($container->getDefinition(InputSchemaValidator::class)->isPublic());
    }

    public function testConfigurationDefaults(): void
    {
        $container = $this->load();

        self::assertSame('%kernel.project_dir%/config/schemas', $container->getParameter('dmstr_openapi_json_schema.schema_base_path'));
        self::assertSame(3600, $container->getParameter('dmstr_openapi_json_schema.cache_ttl'));
    }
}
