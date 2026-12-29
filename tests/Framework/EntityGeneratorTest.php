<?php

namespace EasyApiMaker\Tests\Framework;

use EasyApiCore\Model\EntityConfiguration;
use EasyApiCore\Model\EntityField;
use EasyApiMaker\Framework\EntityGenerator;
use EasyApiMaker\Tests\Fixtures\EntityFactory;
use EasyApiMaker\Tests\Fixtures\Framework\LoadsFixtureConfiguration;
use EasyApiMaker\Tests\TestCase;
use Twig\Environment;

final class EntityGeneratorTest extends TestCase
{
    public function testGenerateContentBuildsFieldsUsesAndClassAttributes(): void
    {
        $config = EntityFactory::configuration();
        $config->setParentEntity(EntityFactory::configuration('BaseArticle', null));
        $config->addField(EntityFactory::nativeField('id', 'integer', true, true));
        $config->addField(EntityFactory::nativeField('title', 'string', false, true, 120));
        $active = EntityFactory::nativeField('active', 'boolean');
        $active->setDefault(true);
        $config->addField($active);
        $config->addField(EntityFactory::relationField('category', 'App\\Entity\\Catalog\\Category'));
        $config->addField(EntityFactory::collectionField('comments', 'App\\Entity\\Catalog\\Comment'));
        $config->addField(EntityFactory::nativeField('uuid', 'uuid'));

        $content = $this->createGenerator($config)->content();

        self::assertSame('App\\Entity\\Blog', $content['namespace']);
        self::assertSame('Article', $content['classname']);
        self::assertSame('BaseArticle', $content['parent']);
        self::assertContains('App\\Entity\\BaseArticle', $content['uses']);
        self::assertContains('Doctrine\\ORM\\Mapping as ORM', $content['uses']);
        self::assertContains('Symfony\\Component\\Serializer\\Attribute\\Groups', $content['uses']);
        self::assertContains('App\\Entity\\Catalog\\Category', $content['uses']);
        self::assertContains('App\\Entity\\Catalog\\Comment', $content['uses']);
        self::assertContains('\\Doctrine\\Common\\Collections\\ArrayCollection', $content['uses']);
        self::assertContains('\\Doctrine\\Common\\Collections\\Collection', $content['uses']);
        self::assertContains('Ramsey\\Uuid\\Uuid', $content['uses']);
        self::assertContains('Ramsey\\Uuid\\UuidInterface', $content['uses']);
        self::assertSame('#[ORM\\Entity]', $content['classAttributes'][0]);
        self::assertSame("#[ORM\\Table(schema: 'public', name: '`article`')]", $content['classAttributes'][1]);
        self::assertSame('true', $content['fields'][2]['defaultValue']);
        self::assertSame('isActive', $content['fields'][2]['getter']);
        self::assertSame('UuidInterface', $content['fields'][5]['type']);
        self::assertSame([
            ['name' => 'comments', 'entityType' => 'Collection'],
            ['name' => 'uuid', 'entityType' => 'uuid'],
        ], $content['__construct']['fields']);

        $categoryAttributes = $content['fields'][3]['attributes'];
        self::assertContains(
            "#[ORM\\ManyToOne(targetEntity: \\App\\Entity\\Catalog\\Category::class, inversedBy: 'articles')]",
            $categoryAttributes
        );
        self::assertContains(
            "#[ORM\\JoinColumn(name: 'category_id', referencedColumnName: 'id', nullable: true)]",
            $categoryAttributes
        );
        self::assertContains(
            "#[ORM\\OneToMany(targetEntity: \\App\\Entity\\Catalog\\Comment::class, mappedBy: 'article', cascade: [], orphanRemoval: true)]",
            $content['fields'][4]['attributes']
        );
    }

    public function testGenerateContentRemovesFieldsProvidedByParent(): void
    {
        $config = EntityFactory::configuration();
        $parent = EntityFactory::configuration('BaseArticle', null);
        $parent->addField(EntityFactory::nativeField('id', 'integer', true, true));
        $config->setParentEntity($parent);
        $config->addField(EntityFactory::nativeField('id', 'integer', true, true));
        $config->addField(EntityFactory::nativeField('title'));

        $content = $this->createGenerator($config)->content();

        self::assertSame(['title'], array_column($content['fields'], 'name'));
    }

    public function testGenerateContentRejectsMissingParentField(): void
    {
        $config = EntityFactory::configuration();
        $parent = EntityFactory::configuration('BaseArticle', null);
        $parent->addField(EntityFactory::nativeField('createdAt', 'datetime'));
        $config->setParentEntity($parent);
        $config->addField(EntityFactory::nativeField('title'));

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('The table must have a field named createdAt');

        $this->createGenerator($config)->content();
    }

    public function testManyToManyAttributesContainJoinTableColumns(): void
    {
        $config = EntityFactory::configuration();
        $field = EntityFactory::collectionField('categories', 'App\\Entity\\Catalog\\Category', 'manyToMany');
        $field->setJoinTable('article_category');
        $field->setJoinTableSchema('public');
        $field->setTableColumnName('article_id');
        $field->setReferencedColumnName('id');
        $field->setInverseTableColumnName('category_id');
        $field->setInverseReferencedColumnName('id');
        $config->addField($field);

        $attributes = $this->createGenerator($config)->doctrineAttributes($field);

        self::assertContains(
            "#[ORM\\ManyToMany(targetEntity: \\App\\Entity\\Catalog\\Category::class, mappedBy: 'articles', cascade: [])]",
            $attributes
        );
        self::assertContains("#[ORM\\JoinTable(schema: '`public`', name: 'article_category')]", $attributes);
        self::assertContains("#[ORM\\JoinColumn(name: 'article_id', referencedColumnName: 'id')]", $attributes);
        self::assertContains("#[ORM\\InverseJoinColumn(name: 'category_id', referencedColumnName: 'id')]", $attributes);
    }

    public function testSerializerAttributesIncludeIdGroupOnlyForPrimaryField(): void
    {
        $config = EntityFactory::configuration('BlogPost');
        $id = EntityFactory::nativeField('id', 'integer', true, true);
        $title = EntityFactory::nativeField('title');
        $config->addField($id);
        $config->addField($title);
        $generator = $this->createGenerator($config);

        self::assertSame(
            ["#[Groups(['blog_post_full', 'blog_post_id'])]"],
            $generator->serializerAttributes($id)
        );
        self::assertSame(
            ["#[Groups(['blog_post_full'])]"],
            $generator->serializerAttributes($title)
        );
    }

    public function testGenerateRendersEntityTemplateAndWritesFile(): void
    {
        $config = EntityFactory::configuration();
        $config->setParentEntity(EntityFactory::configuration('BaseArticle', null));
        $config->addField(EntityFactory::nativeField('id', 'integer', true, true));
        $config->addField(EntityFactory::nativeField('title', 'string', false, true, 120));
        $twig = $this->createTemplateTwig([
            'skel/doctrine/entity.php.twig' => 'doctrine/entity.php.twig',
        ]);

        $path = $this->createGenerator($config, $twig)->generate(
            'article',
            'Article',
            'public',
            null,
            null,
            'Blog'
        );

        self::assertSame('src/Entity/Blog/Article.php', $path);
        self::assertFileExists($path);
        $content = file_get_contents($path);
        self::assertStringContainsString('namespace App\\Entity\\Blog;', $content);
        self::assertStringContainsString('class Article extends BaseArticle', $content);
        self::assertStringContainsString('protected ?int $id = null;', $content);
        self::assertStringContainsString('protected ?string $title = null;', $content);
        self::assertStringContainsString('public function getTitle(): ?string', $content);
        self::assertStringContainsString('public function setTitle(?string $title = null): void', $content);
        self::assertStringContainsString('#[ORM\\Entity]', $content);
        self::assertStringContainsString("#[ORM\\Column(type: 'string', length: 120)]", $content);
        self::assertStringContainsString("#[Groups(['article_full', 'article_id'])]", $content);
        self::assertStringNotContainsString('@ORM', $content);
        self::assertStringNotContainsString('@Groups', $content);
    }

    private function createGenerator(EntityConfiguration $config, ?Environment $twig = null): EntityGenerator
    {
        $generator = new class($this->container, $twig ?? $this->createTwig()) extends EntityGenerator {
            use LoadsFixtureConfiguration;

            public function content(): array
            {
                return $this->generateContent();
            }

            public function doctrineAttributes(EntityField $field): array
            {
                return $this->getDoctrineAttributesForField($field);
            }

            public function serializerAttributes(EntityField $field): array
            {
                return $this->generateSerializerAttributesForField($field);
            }
        };
        $generator->useFixtureConfiguration($config);

        return $generator;
    }
}
