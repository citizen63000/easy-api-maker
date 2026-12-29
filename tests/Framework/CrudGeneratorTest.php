<?php

namespace EasyApiMaker\Tests\Framework;

use EasyApiCore\Model\EntityConfiguration;
use EasyApiMaker\Framework\CrudGenerator;
use EasyApiMaker\Tests\Fixtures\EntityFactory;
use EasyApiMaker\Tests\Fixtures\Framework\LoadsFixtureConfiguration;
use EasyApiMaker\Tests\TestCase;
use Twig\Environment;

final class CrudGeneratorTest extends TestCase
{
    public function testGenerateContentBuildsControllerContextAndRoutes(): void
    {
        $config = $this->createArticleConfiguration();

        $content = $this->createGenerator($config)->content();

        self::assertSame('App\\Controller\\Blog', $content['namespace']);
        self::assertSame('AbstractApiController', $content['parent']);
        self::assertSame('CrudControllerTrait', $content['crud_trait']);
        self::assertSame('Article', $content['entity_name']);
        self::assertSame('App/Resources/config/routing/Blog/Article.yml', $content['routing_url']);
        self::assertSame('App/Controller/Blog/ArticleController.php', $content['controller_url']);
        self::assertSame('Blog', $content['context_name']);
        self::assertSame('blog_blog', $content['route_name_prefix']);
        self::assertSame('article', $content['entity_route_name']);
        self::assertSame('article', $content['entity_url_name']);
        self::assertSame('App:Blog\\Article', $content['routingControllerPath']);
        self::assertSame("'title'", $content['nativeFieldsNames']);
        self::assertSame("'article_full', 'referential_short', 'category_id'", $content['serialization_groups']);
        self::assertContains('EasyApiBundle\\Util\\Controller\\AbstractApiController', $content['uses']);
        self::assertContains('EasyApiBundle\\Util\\Controller\\CrudControllerTrait', $content['uses']);
        self::assertContains('App\\Entity\\Blog\\Article', $content['uses']);
        self::assertContains('App\\Form\\Type\\Blog\\ArticleType', $content['uses']);
    }

    public function testSerializerGroupsIncludeParentWithoutDuplicates(): void
    {
        $config = EntityFactory::configuration();
        $parent = EntityFactory::configuration('BaseArticle');
        $parent->addField(EntityFactory::relationField('parentCategory', 'App\\Entity\\Blog\\Category'));
        $parent->addField(EntityFactory::relationField('refParent', 'App\\Entity\\Blog\\RefParent'));
        $config->setParentEntity($parent);
        $config->addField(EntityFactory::relationField('refCategory', 'App\\Entity\\Blog\\RefCategory'));

        $groups = $this->createGenerator($config)->serializerGroups();

        self::assertSame([
            "'article_full'",
            "'base_article_full'",
            "'parent_category_id'",
            "'referential_short'",
        ], $groups);
        self::assertSame($groups, array_unique($groups));
    }

    public function testControllerDirectoryContainsContext(): void
    {
        self::assertSame(
            'src/Controller/Blog',
            $this->createGenerator($this->createArticleConfiguration())->directory()
        );
    }

    public function testGenerateRendersControllerTemplateAndWritesFile(): void
    {
        $this->container->setParameter('easy_api_maker.traits.crud', 'App\\Controller\\CustomCrudTrait');
        $config = EntityFactory::configuration();
        $config->addField(EntityFactory::nativeField('id', 'integer', true, true));
        $config->addField(EntityFactory::nativeField('title'));
        $twig = $this->createTemplateTwig([
            'skel/doctrine/crud_controller.php.twig' => 'doctrine/crud_controller.php.twig',
        ]);

        $path = $this->createGenerator($config, $twig)->generate('Blog', 'Article');

        self::assertSame($this->temporaryDirectory.'/src/Controller/Blog/ArticleController.php', $path);
        self::assertFileExists($path);
        $content = file_get_contents($path);
        self::assertStringContainsString('namespace App\\Controller\\Blog;', $content);
        self::assertStringContainsString('class ArticleController extends AbstractApiController', $content);
        self::assertStringContainsString('use App\\Controller\\CustomCrudTrait;', $content);
        self::assertStringContainsString('public const string entityClass = Article::class;', $content);
        self::assertStringContainsString("public const array serializationGroups = ['article_full'];", $content);
        self::assertStringContainsString('use CustomCrudTrait;', $content);
        self::assertStringNotContainsString('use CrudControllerTrait;', $content);
    }

    private function createArticleConfiguration(): EntityConfiguration
    {
        $config = EntityFactory::configuration();
        $config->addField(EntityFactory::nativeField('id', 'integer', true, true));
        $config->addField(EntityFactory::nativeField('title'));
        $config->addField(EntityFactory::relationField('refCategory', 'App\\Entity\\Blog\\RefCategory'));
        $config->addField(EntityFactory::relationField('category', 'App\\Entity\\Blog\\Category'));

        return $config;
    }

    private function createGenerator(EntityConfiguration $config, ?Environment $twig = null): CrudGenerator
    {
        $generator = new class($this->container, $twig ?? $this->createTwig()) extends CrudGenerator {
            use LoadsFixtureConfiguration;

            public function content(): array
            {
                return $this->generateContent();
            }

            public function serializerGroups(): array
            {
                return $this->getSerializerGroups();
            }

            public function directory(): string
            {
                return $this->getControllerDirectoryPath();
            }
        };
        $generator->useFixtureConfiguration($config);

        return $generator;
    }
}
