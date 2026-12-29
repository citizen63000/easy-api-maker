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
        self::assertSame([
            'crud' => 'EasyApiBundle\\Util\\Controller\\CrudControllerTrait',
            'crud_get' => 'EasyApiBundle\\Util\\Controller\\CrudGetControllerTrait',
            'crud_list' => 'EasyApiBundle\\Util\\Controller\\CrudFilteredListControllerTrait',
            'crud_create' => 'EasyApiBundle\\Util\\Controller\\CrudCreateControllerTrait',
            'crud_update' => 'EasyApiBundle\\Util\\Controller\\CrudUpdateControllerTrait',
            'crud_delete' => 'EasyApiBundle\\Util\\Controller\\CrudDeleteControllerTrait',
            'crud_describeform' => 'EasyApiBundle\\Util\\Controller\\CrudDescribeFormControllerTrait',
            'test_get' => 'EasyApiTests\\Crud\\GetTestTrait',
            'test_list' => 'EasyApiTests\\Crud\\GetListTestTrait',
            'test_create' => 'EasyApiTests\\Crud\\CreateTestTrait',
            'test_update' => 'EasyApiTests\\Crud\\UpdateTestTrait',
            'test_delete' => 'EasyApiTests\\Crud\\DeleteTestTrait',
            'test_describeform' => 'EasyApiTests\\Crud\\GetDescribeFormTestTrait',
        ], $config['traits']);
    }

    public function testCustomValuesAreMergedWithDefaults(): void
    {
        $config = $this->process([[
            'inheritance' => [
                'generator_skeleton_path' => 'templates/custom/',
                'entity' => 'App\\Entity\\BaseEntity',
            ],
            'traits' => [
                'crud' => 'App\\Controller\\CustomCrudTrait',
                'test_get' => 'App\\Tests\\CustomGetTestTrait',
            ],
        ]]);

        self::assertSame('templates/custom/', $config['inheritance']['generator_skeleton_path']);
        self::assertSame('App\\Entity\\BaseEntity', $config['inheritance']['entity']);
        self::assertSame('EasyApiBundle\\Form\\Type\\AbstractApiType', $config['inheritance']['form']);
        self::assertSame('App\\Controller\\CustomCrudTrait', $config['traits']['crud']);
        self::assertSame('App\\Tests\\CustomGetTestTrait', $config['traits']['test_get']);
        self::assertSame('EasyApiTests\\Crud\\GetListTestTrait', $config['traits']['test_list']);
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
