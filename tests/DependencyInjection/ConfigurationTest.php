<?php

namespace EasyApiMaker\Tests\DependencyInjection;

use EasyApiMaker\DependencyInjection\Configuration;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\Config\Definition\Processor;

final class ConfigurationTest extends TestCase
{
    public function testDefaultConfiguration(): void
    {
        $config = $this->process([[]]);

        self::assertSame([
            'generator_skeleton_path' => '@EasyApiMaker/skeleton/',
            'entity' => 'EasyApiBundle\\Entity\\AbstractBaseEntity',
            'entity_with_uuid' => 'EasyApiBundle\\Entity\\AbstractBaseUniqueEntity',
            'entity_referential' => 'EasyApiBundle\\Entity\\AbstractBaseReferential',
            'form' => 'EasyApiBundle\\Form\\Type\\AbstractApiType',
            'repository' => 'EasyApiBundle\\Util\\AbstractRepository',
            'controller' => 'EasyApiBundle\\Util\\Controller\\AbstractApiController',
            'serialized_form' => 'EasyApiBundle\\Util\\Forms\\SerializedForm',
        ], $config['inheritance']);
    }

    public function testCustomValuesAreMergedWithDefaults(): void
    {
        $config = $this->process([[
            'inheritance' => [
                'generator_skeleton_path' => 'templates/custom/',
                'entity' => 'App\\Entity\\BaseEntity',
            ],
        ]]);

        self::assertSame('templates/custom/', $config['inheritance']['generator_skeleton_path']);
        self::assertSame('App\\Entity\\BaseEntity', $config['inheritance']['entity']);
        self::assertSame('EasyApiBundle\\Form\\Type\\AbstractApiType', $config['inheritance']['form']);
    }

    public function testUnknownOptionIsRejected(): void
    {
        $this->expectException(InvalidConfigurationException::class);

        $this->process([['unknown' => true]]);
    }

    private function process(array $configs): array
    {
        return (new Processor())->processConfiguration(new Configuration(), $configs);
    }
}
