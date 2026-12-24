<?php

namespace EasyApiMaker\Tests\Framework;

use EasyApiCore\Model\EntityConfiguration;
use EasyApiMaker\Framework\FormGenerator;
use EasyApiMaker\Tests\Fixtures\EntityFactory;
use EasyApiMaker\Tests\Fixtures\Framework\LoadsFixtureConfiguration;
use EasyApiMaker\Tests\TestCase;
use Twig\Environment;

final class FormGeneratorTest extends TestCase
{
    public function testGenerateContentMapsFieldsTypesAndConstraints(): void
    {
        $config = EntityFactory::configuration();
        $config->addField(EntityFactory::nativeField('id', 'integer', true, true));
        $config->addField(EntityFactory::nativeField('title', 'string', false, true, 120));
        $config->addField(EntityFactory::nativeField('createdAt', 'datetime'));
        $config->addField(EntityFactory::nativeField('updatedAt', 'datetime'));
        $config->addField(EntityFactory::nativeField('publishedAt', 'date'));
        $config->addField(EntityFactory::nativeField('rating', 'float'));
        $config->addField(EntityFactory::nativeField('active', 'boolean'));
        $config->addField(EntityFactory::relationField('category', 'App\\Entity\\Blog\\Category'));
        $config->addField(EntityFactory::relationField('refCategory', 'App\\Entity\\Blog\\RefCategory'));

        $content = $this->createGenerator($config)->content();

        self::assertSame('App\\Form\\Type\\Blog', $content['namespace']);
        self::assertSame('AbstractApiType', $content['parent']);
        self::assertSame('Article', $content['classname']);
        self::assertSame('article', $content['block_prefix']);
        self::assertSame('blog.article', $content['error_context']);
        self::assertSame([
            'title' => 'TextType',
            'publishedAt' => 'DateType',
            'rating' => 'NumberType',
            'active' => 'ChoiceType',
            'category' => 'EntityType',
            'refCategory' => 'EntityType',
        ], array_column($content['fields'], 'type', 'name'));
        self::assertSame([
            'new Assert\\NotBlank(),',
            'new Assert\\Length(null, null, 120),',
        ], $content['fields'][0]['constraints']);
        self::assertSame('Symfony\\Component\\Form\\Extension\\Core\\Type\\TextType', $content['uses']['TextType']);
        self::assertSame('Symfony\\Bridge\\Doctrine\\Form\\Type\\EntityType', $content['uses']['EntityType']);
        self::assertSame('App\\Entity\\Blog\\Category', $content['uses']['App\\Entity\\Blog\\Category']);
        self::assertContains('Doctrine\\ORM\\EntityRepository', $content['uses']);
    }

    public function testGenerateContentUsesExplicitParent(): void
    {
        $content = $this->createGenerator(EntityFactory::configuration())->content('App\\Form\\Type\\BaseArticleType');

        self::assertSame('App\\Form\\Type\\BaseArticleType', $content['parent']);
        self::assertContains('App\\Form\\Type\\BaseArticleType', $content['uses']);
    }

    public function testGenerateContentUsesParentEntityFormByDefault(): void
    {
        $config = EntityFactory::configuration();
        $config->setParentEntity(EntityFactory::configuration('BaseArticle'));

        $content = $this->createGenerator($config)->content();

        self::assertSame('BaseArticle', $content['parent']);
        self::assertContains('Form\\Type\\Blog\\BaseArticleType', $content['uses']);
    }

    public function testGenerateRendersFormTemplateAndWritesFile(): void
    {
        $config = EntityFactory::configuration();
        $config->addField(EntityFactory::nativeField('id', 'integer', true, true));
        $config->addField(EntityFactory::nativeField('title', 'string', false, true, 120));
        $twig = $this->createTemplateTwig([
            'skel/doctrine/form.php.twig' => 'doctrine/form.php.twig',
        ]);
        $generator = $this->createGenerator($config, $twig);

        $path = $generator->generate('Blog', 'Article');

        self::assertSame($this->temporaryDirectory.'/src/Form/Type/Blog/ArticleType.php', $path);
        self::assertFileExists($path);
        $content = file_get_contents($path);
        self::assertStringContainsString('namespace App\\Form\\Type\\Blog;', $content);
        self::assertStringContainsString('class ArticleType extends AbstractApiType', $content);
        self::assertStringContainsString("'title'", $content);
        self::assertStringContainsString('TextType::class', $content);
        self::assertStringContainsString('new Assert\\NotBlank(),', $content);
        self::assertStringContainsString('new Assert\\Length(null, null, 120),', $content);
        self::assertStringNotContainsString("'createdAt'", $content);
    }

    private function createGenerator(EntityConfiguration $config, ?Environment $twig = null): FormGenerator
    {
        $generator = new class($this->container, $twig ?? $this->createTwig()) extends FormGenerator {
            use LoadsFixtureConfiguration;

            public function content(?string $parent = null): array
            {
                return $this->generateContent($parent);
            }

            public function directory(): string
            {
                return $this->getFormDirectoryPath();
            }
        };
        $generator->useFixtureConfiguration($config);

        return $generator;
    }
}
