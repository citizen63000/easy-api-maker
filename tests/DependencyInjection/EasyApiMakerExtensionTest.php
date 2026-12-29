<?php

namespace EasyApiMaker\Tests\DependencyInjection;

use EasyApiMaker\Command\MakeCrudCommand;
use EasyApiMaker\Command\MakeEntityCommand;
use EasyApiMaker\Command\MakeFormCommand;
use EasyApiMaker\Command\MakeRepositoryCommand;
use EasyApiMaker\Command\MakeTICommand;
use EasyApiMaker\DependencyInjection\EasyApiMakerExtension;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;

final class EasyApiMakerExtensionTest extends TestCase
{
    private ContainerBuilder $container;
    private EasyApiMakerExtension $extension;

    protected function setUp(): void
    {
        $this->container = new ContainerBuilder();
        $this->extension = new EasyApiMakerExtension();
    }

    public function testLoadExposesDefaultParametersAndCommandServices(): void
    {
        $this->extension->load([[]], $this->container);

        self::assertSame(
            'EasyApiBundle\\Entity\\AbstractBaseEntity',
            $this->container->getParameter('easy_api_maker.inheritance.entity')
        );
        self::assertSame(
            '@EasyApiMaker/skeleton/',
            $this->container->getParameter('easy_api_maker.inheritance.generator_skeleton_path')
        );
        self::assertSame(
            'EasyApiBundle\\Util\\Controller\\CrudControllerTrait',
            $this->container->getParameter('easy_api_maker.traits.crud')
        );
        self::assertSame(
            'EasyApiTests\\Crud\\GetTestTrait',
            $this->container->getParameter('easy_api_maker.traits.test_get')
        );
        self::assertFalse($this->container->hasParameter('easy_api.traits.crud'));

        foreach ([MakeCrudCommand::class, MakeEntityCommand::class, MakeFormCommand::class, MakeRepositoryCommand::class, MakeTICommand::class] as $commandClass) {
            self::assertTrue($this->container->hasDefinition($commandClass), $commandClass.' must be registered.');
        }
    }

    public function testLoadFlattensCustomParameters(): void
    {
        $this->extension->load([[
            'inheritance' => [
                'controller' => 'App\\Controller\\AbstractController',
                'serialized_form' => 'App\\Form\\SerializedForm',
            ],
            'traits' => [
                'crud' => 'App\\Controller\\CustomCrudTrait',
                'test_create' => 'App\\Tests\\CustomCreateTestTrait',
            ],
        ]], $this->container);

        self::assertSame(
            'App\\Controller\\AbstractController',
            $this->container->getParameter('easy_api_maker.inheritance.controller')
        );
        self::assertSame(
            'App\\Form\\SerializedForm',
            $this->container->getParameter('easy_api_maker.inheritance.serialized_form')
        );
        self::assertSame(
            'EasyApiBundle\\Util\\AbstractRepository',
            $this->container->getParameter('easy_api_maker.inheritance.repository')
        );
        self::assertSame(
            'App\\Controller\\CustomCrudTrait',
            $this->container->getParameter('easy_api_maker.traits.crud')
        );
        self::assertSame(
            'App\\Tests\\CustomCreateTestTrait',
            $this->container->getParameter('easy_api_maker.traits.test_create')
        );
        self::assertSame(
            'EasyApiTests\\Crud\\GetTestTrait',
            $this->container->getParameter('easy_api_maker.traits.test_get')
        );
    }
}
