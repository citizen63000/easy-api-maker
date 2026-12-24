<?php

namespace EasyApiMaker\Tests;

use PHPUnit\Framework\TestCase as PHPUnitTestCase;
use Symfony\Component\DependencyInjection\Container;
use Twig\Environment;
use Twig\Loader\ArrayLoader;

abstract class TestCase extends PHPUnitTestCase
{
    protected Container $container;
    protected string $temporaryDirectory;
    private string $previousWorkingDirectory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->previousWorkingDirectory = getcwd() ?: dirname(__DIR__);
        $this->temporaryDirectory = sys_get_temp_dir().'/easy-api-maker-tests-'.bin2hex(random_bytes(8));
        mkdir($this->temporaryDirectory, 0755, true);
        chdir($this->temporaryDirectory);

        $this->container = new Container();
        $this->container->setParameter('kernel.project_dir', $this->temporaryDirectory);
        $this->container->setParameter('easy_api_maker.inheritance.generator_skeleton_path', 'skel');
        $this->container->setParameter('easy_api_maker.inheritance.entity', 'EasyApiBundle\\Entity\\AbstractBaseEntity');
        $this->container->setParameter('easy_api_maker.inheritance.entity_with_uuid', 'EasyApiBundle\\Entity\\AbstractBaseUniqueEntity');
        $this->container->setParameter('easy_api_maker.inheritance.entity_referential', 'EasyApiBundle\\Entity\\AbstractBaseReferential');
        $this->container->setParameter('easy_api_maker.inheritance.form', 'EasyApiBundle\\Form\\Type\\AbstractApiType');
        $this->container->setParameter('easy_api_maker.inheritance.repository', 'EasyApiBundle\\Util\\AbstractRepository');
        $this->container->setParameter('easy_api_maker.inheritance.controller', 'EasyApiBundle\\Util\\Controller\\AbstractApiController');
        $this->container->setParameter('easy_api_maker.inheritance.serialized_form', 'EasyApiBundle\\Util\\Forms\\SerializedForm');
        $this->container->setParameter('easy_api.traits.crud', 'EasyApiBundle\\Util\\Controller\\CrudControllerTrait');
    }

    protected function tearDown(): void
    {
        chdir($this->previousWorkingDirectory);
        $this->removeDirectory($this->temporaryDirectory);

        parent::tearDown();
    }

    protected function createTwig(array $templates = []): Environment
    {
        return new Environment(new ArrayLoader($templates));
    }

    protected function createTemplateTwig(array $templates): Environment
    {
        $sources = [];
        foreach ($templates as $name => $relativePath) {
            $sources[$name] = $this->readTemplate($relativePath);
        }

        return $this->createTwig($sources);
    }

    protected function readTemplate(string $relativePath): string
    {
        $path = dirname(__DIR__).'/templates/skeleton/'.$relativePath;
        $content = file_get_contents($path);
        if (false === $content) {
            throw new \RuntimeException(sprintf('Unable to read template "%s".', $path));
        }

        return $content;
    }

    private function removeDirectory(string $directory): void
    {
        if (!is_dir($directory)) {
            return;
        }

        foreach (scandir($directory) as $entry) {
            if ('.' === $entry || '..' === $entry) {
                continue;
            }

            $path = $directory.'/'.$entry;
            if (is_dir($path) && !is_link($path)) {
                $this->removeDirectory($path);
            } else {
                unlink($path);
            }
        }

        rmdir($directory);
    }
}
