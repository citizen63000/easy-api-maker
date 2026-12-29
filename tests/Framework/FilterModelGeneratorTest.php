<?php

namespace EasyApiMaker\Tests\Framework;

use EasyApiBundle\Form\Model\FilterModel;
use EasyApiCore\Model\EntityConfiguration;
use EasyApiMaker\Framework\FilterModelGenerator;
use EasyApiMaker\Tests\Fixtures\EntityFactory;
use EasyApiMaker\Tests\Fixtures\Framework\LoadsFixtureConfiguration;
use EasyApiMaker\Tests\TestCase;
use Twig\Environment;

final class FilterModelGeneratorTest extends TestCase
{
    public function testGenerateContentBuildsEntityFilterProperties(): void
    {
        $config = EntityFactory::configuration();
        $config->addField(EntityFactory::nativeField('id', 'integer', true, true));
        $config->addField(EntityFactory::nativeField('title', 'string'));
        $config->addField(EntityFactory::nativeField('rating', 'float'));
        $config->addField(EntityFactory::nativeField('publishedAt', 'date'));
        $config->addField(EntityFactory::nativeField('createdAt', 'datetime'));
        $config->addField(EntityFactory::nativeField('active', 'boolean'));
        $config->addField(EntityFactory::nativeField('uuid', 'uuid'));
        $config->addField(EntityFactory::relationField('category', 'App\\Entity\\Blog\\Category'));
        $config->addField(EntityFactory::collectionField('comments', 'App\\Entity\\Blog\\Comment'));
        $config->addField(EntityFactory::nativeField('sort', 'string'));
        $config->addField(EntityFactory::nativeField('page', 'integer'));
        $config->addField(EntityFactory::nativeField('limit', 'integer'));

        $content = $this->createGenerator($config)->content();

        self::assertSame('App\\Form\\Model\\Blog', $content['namespace']);
        self::assertSame('ArticleFilterModel', $content['classname']);
        self::assertSame('FilterModel', $content['parent']);
        self::assertContains('EasyApiBundle\\Form\\Model\\FilterModel', $content['uses']);
        self::assertContains('Ramsey\\Uuid\\UuidInterface', $content['uses']);
        self::assertContains('Doctrine\\Common\\Collections\\Collection', $content['uses']);
        self::assertContains('App\\Entity\\Blog\\Category', $content['uses']);
        self::assertSame([
            'id' => 'int',
            'id__min' => 'int',
            'id__max' => 'int',
            'title' => 'string',
            'rating' => 'float',
            'rating__min' => 'float',
            'rating__max' => 'float',
            'publishedAt' => '\\DateTime',
            'publishedAt__min' => '\\DateTime',
            'publishedAt__max' => '\\DateTime',
            'createdAt' => '\\DateTime',
            'createdAt__min' => '\\DateTime',
            'createdAt__max' => '\\DateTime',
            'active' => 'bool',
            'uuid' => 'UuidInterface',
            'category' => 'Category',
            'comments' => 'Collection',
        ], array_column($content['fields'], 'type', 'name'));
    }

    public function testGenerateContentExcludesEveryBaseFilterModelProperty(): void
    {
        $config = EntityFactory::configuration();
        foreach (['defaultSort', 'fields', 'sortFields', 'entityClass', 'sort', 'page', 'limit', 'filterValues'] as $name) {
            $config->addField(EntityFactory::nativeField($name, 'integer'));
        }
        $config->addField(EntityFactory::nativeField('title', 'string'));

        $content = $this->createGenerator($config)->content();

        self::assertSame(['title' => 'string'], array_column($content['fields'], 'type', 'name'));
    }

    public function testGenerateRendersFilterModelTemplateAndWritesFile(): void
    {
        $config = EntityFactory::configuration();
        $config->addField(EntityFactory::nativeField('title', 'string'));
        $config->addField(EntityFactory::nativeField('rating', 'float'));
        $config->addField(EntityFactory::nativeField('publishedAt', 'date'));
        $config->addField(EntityFactory::nativeField('uuid', 'uuid'));
        $config->addField(EntityFactory::relationField('category', 'App\\Entity\\Blog\\Category'));
        $config->addField(EntityFactory::collectionField('comments', 'App\\Entity\\Blog\\Comment'));
        $twig = $this->createTemplateTwig([
            'skel/doctrine/filter_model.php.twig' => 'doctrine/filter_model.php.twig',
        ]);

        $path = $this->createGenerator($config, $twig)->generate('Blog', 'Article');

        self::assertSame($this->temporaryDirectory.'/src/Form/Model/Blog/ArticleFilterModel.php', $path);
        self::assertFileExists($path);
        $content = file_get_contents($path);
        self::assertStringContainsString('namespace App\\Form\\Model\\Blog;', $content);
        self::assertStringContainsString('use EasyApiBundle\\Form\\Model\\FilterModel;', $content);
        self::assertStringContainsString('class ArticleFilterModel extends FilterModel', $content);
        self::assertStringContainsString('public ?string $title = null;', $content);
        self::assertStringContainsString('public ?float $rating = null;', $content);
        self::assertStringContainsString('public ?float $rating__min = null;', $content);
        self::assertStringContainsString('public ?float $rating__max = null;', $content);
        self::assertStringContainsString('public ?\\DateTime $publishedAt = null;', $content);
        self::assertStringContainsString('public ?UuidInterface $uuid = null;', $content);
        self::assertStringContainsString('public ?Category $category = null;', $content);
        self::assertStringContainsString('public ?Collection $comments = null;', $content);
        self::assertStringContainsString('use Ramsey\\Uuid\\UuidInterface;', $content);
        self::assertStringContainsString('use Doctrine\\Common\\Collections\\Collection;', $content);
        self::assertStringContainsString('use App\\Entity\\Blog\\Category;', $content);
        self::assertStringNotContainsString('mixed', $content);
        self::assertStringNotContainsString('function getPage', $content);
        self::assertStringNotContainsString('function setPage', $content);
    }

    public function testGeneratedFilterModelCanBeInstantiated(): void
    {
        $config = EntityFactory::configuration('BlogPost');
        $config->addField(EntityFactory::nativeField('title', 'string'));
        $config->addField(EntityFactory::nativeField('rating', 'float'));
        $twig = $this->createTemplateTwig([
            'skel/doctrine/filter_model.php.twig' => 'doctrine/filter_model.php.twig',
        ]);
        $path = $this->createGenerator($config, $twig)->generate('Blog', 'BlogPost');

        require $path;
        $modelClass = 'App\\Form\\Model\\Blog\\BlogPostFilterModel';
        $model = new $modelClass(['title', 'rating__min', 'page']);

        self::assertInstanceOf(FilterModel::class, $model);
        self::assertNull($model->title);
        self::assertNull($model->getPage());

        $model->title = 'News';
        $model->rating__min = 2.5;
        $model->setPage(3);
        $model->setLimit(25);

        self::assertSame('News', $model->title);
        self::assertSame(2.5, $model->rating__min);
        self::assertSame(3, $model->getPage());
        self::assertSame(50, $model->getFirstResult());

        $titleType = (new \ReflectionProperty($model, 'title'))->getType();
        $ratingType = (new \ReflectionProperty($model, 'rating__min'))->getType();
        self::assertInstanceOf(\ReflectionNamedType::class, $titleType);
        self::assertInstanceOf(\ReflectionNamedType::class, $ratingType);
        self::assertSame('string', $titleType->getName());
        self::assertSame('float', $ratingType->getName());
        self::assertTrue($titleType->allowsNull());
        self::assertTrue($ratingType->allowsNull());
    }

    private function createGenerator(EntityConfiguration $config, ?Environment $twig = null): FilterModelGenerator
    {
        $generator = new class($this->container, $twig ?? $this->createTwig()) extends FilterModelGenerator {
            use LoadsFixtureConfiguration;

            public function content(): array
            {
                return $this->generateContent();
            }

            public function directory(): string
            {
                return $this->getFilterModelDirectoryPath();
            }
        };
        $generator->useFixtureConfiguration($config);

        return $generator;
    }
}
