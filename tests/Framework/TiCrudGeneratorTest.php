<?php

namespace EasyApiMaker\Tests\Framework;

use EasyApiCore\Model\EntityConfiguration;
use EasyApiMaker\Framework\TiCrudGenerator;
use EasyApiMaker\Tests\Fixtures\EntityFactory;
use EasyApiMaker\Tests\Fixtures\Framework\LoadsFixtureConfiguration;
use EasyApiMaker\Tests\TestCase;
use Symfony\Component\Form\FormFactoryInterface;
use Twig\Environment;

final class TiCrudGeneratorTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        self::resetStaticState();
    }

    protected function tearDown(): void
    {
        self::resetStaticState();
        parent::tearDown();
    }

    public function testPathsAndAbstractContextNameUseEntityContext(): void
    {
        $generator = $this->createGenerator(EntityFactory::configuration());

        self::assertSame('AbstractBlogArticle', $generator->getAbstractContextTestName());
        self::assertSame('tests/Functional/Blog/Article/', $generator->getEntityTestsDirectory());
        self::assertSame('tests/data/csv/App/Blog/', $generator->generateDataYmlDirectoryPath());
        self::assertSame('tests/data/csv/App/Blog/Article/', $generator->generateDataCsvDirectoryPath());
        self::assertSame('tests/Functional/Blog/', $generator->contextDirectory());
        self::assertSame('App/Blog/', $generator->dataSubdirectory());
        self::assertSame('blog', $generator->routePrefix());
    }

    public function testGenerateFixturesProvidesNativeRelationAndReferentialValues(): void
    {
        $config = EntityFactory::configuration();
        $id = EntityFactory::nativeField('id', 'integer', true, true);
        $title = EntityFactory::nativeField('title', 'string', false, true, 20);
        $category = EntityFactory::relationField('category', 'App\\Entity\\Blog\\Category');
        $refCategory = EntityFactory::relationField('refCategory', 'App\\Entity\\Blog\\RefCategory');
        $config->addField($id);
        $config->addField($title);
        $config->addField($category);
        $config->addField($refCategory);

        $fixtures = $this->createGenerator($config)->fixtures($config);
        $values = $fixtures['Article'];

        self::assertSame('1', $values['id']['value']);
        self::assertSame('integer', $values['id']['type']);
        self::assertNotSame('', $values['title']['value']);
        self::assertSame('string', $values['title']['type']);
        self::assertSame('1', $values['category']['value']);
        self::assertSame('Category', $values['category']['type']);
        self::assertSame('', $values['refCategory']['value']);
        self::assertSame('string', $values['refCategory']['type']);
        self::assertSame($id, $values['id']['field']);
        self::assertSame($title, $values['title']['field']);
    }

    public function testPrepareSqlInsertDataBuildsTableColumnsAndValues(): void
    {
        $config = EntityFactory::configuration();
        $config->addField(EntityFactory::nativeField('id', 'integer', true, true));
        $config->addField(EntityFactory::nativeField('title', 'string', false, true, 20));
        $config->addField(EntityFactory::relationField('category', 'App\\Entity\\Blog\\Category'));
        $generator = $this->createGenerator($config);
        $fixtures = $generator->fixtures($config);

        $tables = $generator->sql($config, $fixtures);

        self::assertCount(1, $tables);
        self::assertSame('public', $tables[0]['schema']);
        self::assertSame('article', $tables[0]['tableName']);
        self::assertSame(['id', 'title', 'category_id'], $tables[0]['columns']);
        self::assertSame('1', $tables[0]['values'][0]['id']);
        self::assertSame(1, $tables[0]['values'][0]['category_id']);
        self::assertArrayHasKey('title', $tables[0]['values'][0]);
    }

    public function testGenerateRendersAllTestAndFixtureFiles(): void
    {
        $config = EntityFactory::configuration();
        self::setStaticState('content', [
            'entity_name' => 'Article',
            'entity_use' => 'App\\Entity\\Blog\\Article',
            'entity_parent_name' => null,
            'entity_parent_use' => '',
            'bundle_name' => 'App',
            'context_name' => 'Blog',
            'namespace' => 'App\\Tests\\Functional\\Blog\\Article',
            'route_name_prefix' => 'blog_article',
            'fields' => [],
            'requiredFieldsForArray' => "'title'",
            'fixtures' => ['Article' => []],
            'config' => $config,
            'additionalInitFile' => 'App/Blog/Article.yml',
            'abstractContextName' => 'AbstractBlogArticle',
        ]);
        self::setStaticState('sqlContent', [
            'tables' => [[
                'schema' => 'public',
                'tableName' => 'article',
                'columns' => ['id', 'title'],
                'values' => [['1', 'Title']],
            ]],
        ]);
        $traits = [
            'test_get' => 'App\\Tests\\CustomGetTrait',
            'test_list' => 'App\\Tests\\CustomGetListTrait',
            'test_create' => 'App\\Tests\\CustomCreateTrait',
            'test_update' => 'App\\Tests\\CustomUpdateTrait',
            'test_delete' => 'App\\Tests\\CustomDeleteTrait',
            'test_describeform' => 'App\\Tests\\CustomDescribeFormTrait',
        ];
        foreach ($traits as $parameter => $trait) {
            $this->container->setParameter('easy_api_maker.traits.'.$parameter, $trait);
        }
        $twig = $this->createTemplateTwig([
            'skel/TI//abstract_context.php.twig' => 'TI/abstract_context.php.twig',
            'skel/TI//crud_get.php.twig' => 'TI/crud_get.php.twig',
            'skel/TI//crud_get_list.php.twig' => 'TI/crud_get_list.php.twig',
            'skel/TI//crud_describe_form.php.twig' => 'TI/crud_describe_form.php.twig',
            'skel/TI//crud_delete.php.twig' => 'TI/crud_delete.php.twig',
            'skel/TI//crud_post.php.twig' => 'TI/crud_post.php.twig',
            'skel/TI//crud_put.php.twig' => 'TI/crud_put.php.twig',
            'skel/TI//crud_data.csv.twig' => 'TI/crud_data.csv.twig',
            'skel/TI//crud_data.yml.twig' => 'TI/crud_data.yml.twig',
        ]);

        $paths = $this->createGenerator($config, $twig)->generate('Blog', 'Article');

        self::assertSame(
            ['context', 'get', 'getlist', 'delete', 'post', 'put', 'describeform', 'csv'],
            array_keys($paths)
        );
        foreach (['AbstractBlogArticle.php', 'GetTest.php', 'GetListTest.php', 'DeleteTest.php', 'PostTest.php', 'PutTest.php', 'GetDescribeFormTest.php'] as $filename) {
            self::assertFileExists('tests/Functional/Blog/Article/'.$filename);
        }
        self::assertFileExists('tests/data/csv/App/Blog/Article.yml');
        self::assertFileExists('tests/data/csv/App/Blog/Article/article.csv');
        self::assertStringContainsString('file://', $paths['csv']);

        $abstract = file_get_contents('tests/Functional/Blog/Article/AbstractBlogArticle.php');
        self::assertStringContainsString('namespace App\\Tests\\Functional\\Blog\\Article;', $abstract);
        self::assertStringContainsString("protected const ?string baseRouteName = 'blog_article';", $abstract);
        self::assertStringContainsString("protected static array \$additionalInitFiles = ['App/Blog/Article.yml'];", $abstract);
        self::assertStringContainsString('return [\'title\'];', $abstract);
        $expectedTraits = [
            'GetTest.php' => ['test_get', 'CustomGetTrait'],
            'GetListTest.php' => ['test_list', 'CustomGetListTrait'],
            'PostTest.php' => ['test_create', 'CustomCreateTrait'],
            'PutTest.php' => ['test_update', 'CustomUpdateTrait'],
            'DeleteTest.php' => ['test_delete', 'CustomDeleteTrait'],
            'GetDescribeFormTest.php' => ['test_describeform', 'CustomDescribeFormTrait'],
        ];
        foreach ($expectedTraits as $filename => [$parameter, $shortName]) {
            $content = file_get_contents('tests/Functional/Blog/Article/'.$filename);
            self::assertStringContainsString("use {$traits[$parameter]};", $content);
            self::assertStringContainsString("use {$shortName};", $content);
        }
        self::assertStringContainsString(
            "'App/Blog/Article/article.csv': 'public.article'",
            file_get_contents('tests/data/csv/App/Blog/Article.yml')
        );
        self::assertStringContainsString(
            '"id","title"',
            file_get_contents('tests/data/csv/App/Blog/Article/article.csv')
        );
        self::assertStringContainsString(
            '"1","Title"',
            file_get_contents('tests/data/csv/App/Blog/Article/article.csv')
        );
    }

    private function createGenerator(
        EntityConfiguration $config,
        ?Environment $twig = null,
        ?FormFactoryInterface $formFactory = null
    ): TiCrudGenerator {
        $generator = new class(
            $this->container,
            $twig ?? $this->createTwig(),
            $formFactory ?? $this->createMock(FormFactoryInterface::class)
        ) extends TiCrudGenerator {
            use LoadsFixtureConfiguration;

            public function fixtures(EntityConfiguration $config): array
            {
                return $this->generateFixtures($config);
            }

            public function sql(EntityConfiguration $config, array $fixtures): array
            {
                return $this->prepareSqlInsertData($config, $fixtures);
            }

            public function contextDirectory(): string
            {
                return $this->getContextDirectoryPath();
            }

            public function routePrefix(): string
            {
                return $this->getRouteNamePrefix();
            }

            public function dataSubdirectory(): string
            {
                return $this->generateDataSubDirectoryPath();
            }
        };
        $generator->useFixtureConfiguration($config);

        return $generator;
    }

    private static function resetStaticState(): void
    {
        self::setStaticState('content', []);
        self::setStaticState('sqlContent', []);
    }

    private static function setStaticState(string $name, array $value): void
    {
        $property = new \ReflectionProperty(TiCrudGenerator::class, $name);
        $property->setAccessible(true);
        $property->setValue(null, $value);
    }
}
