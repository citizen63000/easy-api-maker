<?php

namespace EasyApiMaker\Tests\Framework;

use EasyApiCore\Model\EntityConfiguration;
use EasyApiMaker\Framework\RepositoryGenerator;
use EasyApiMaker\Tests\Fixtures\EntityFactory;
use EasyApiMaker\Tests\Fixtures\Framework\LoadsFixtureConfiguration;
use EasyApiMaker\Tests\TestCase;
use Twig\Environment;

final class RepositoryGeneratorTest extends TestCase
{
    public function testGenerateContentBuildsRepositoryNamespaceAndParent(): void
    {
        $content = $this->createGenerator(EntityFactory::configuration())->content();

        self::assertSame('ArticleRepository', $content['class_name']);
        self::assertSame('App\\Repository\\Blog', $content['namespace']);
        self::assertSame('AbstractRepository', $content['parent']);
        self::assertSame(['EasyApiBundle\\Util\\AbstractRepository'], $content['uses']);
    }

    public function testUpdateEntityAddsRepositoryClassToEmptyEntityAnnotation(): void
    {
        $config = EntityFactory::configuration();
        $this->createEntityFile($config, '@ORM\\Entity()');
        $config->setRepositoryClass('App\\Repository\\Blog\\ArticleRepository');

        $path = $this->createGenerator($config)->updateEntityAnnotation();

        self::assertSame('src/Entity/Blog/Article.php', $path);
        self::assertStringContainsString(
            '@ORM\\Entity(repositoryClass="App\\Repository\\Blog\\ArticleRepository")',
            file_get_contents($path)
        );
    }

    public function testUpdateEntityReplacesExistingRepositoryClass(): void
    {
        $config = EntityFactory::configuration();
        $this->createEntityFile($config, '@ORM\\Entity(repositoryClass="App\\Repository\\OldRepository")');
        $config->setRepositoryClass('App\\Repository\\Blog\\ArticleRepository');

        $this->createGenerator($config)->updateEntityAnnotation();

        $content = file_get_contents('src/Entity/Blog/Article.php');
        self::assertStringContainsString('App\\Repository\\Blog\\ArticleRepository', $content);
        self::assertStringNotContainsString('App\\Repository\\OldRepository', $content);
    }

    public function testGenerateWritesRepositoryAndUpdatesEntity(): void
    {
        $config = EntityFactory::configuration();
        $this->createEntityFile($config, '@ORM\\Entity()');
        $twig = $this->createTemplateTwig([
            'skel/doctrine/entity_repository.php.twig' => 'doctrine/entity_repository.php.twig',
        ]);

        $paths = $this->createGenerator($config, $twig)->generate('Article', 'Blog');

        self::assertSame($this->temporaryDirectory.'/src/Repository/Blog/ArticleRepository.php', $paths[0]);
        self::assertSame('src/Entity/Blog/Article.php', $paths[1]);
        self::assertFileExists($paths[0]);
        $repository = file_get_contents($paths[0]);
        self::assertStringContainsString('namespace App\\Repository\\Blog;', $repository);
        self::assertStringContainsString('class ArticleRepository extends AbstractRepository', $repository);
        self::assertStringContainsString(
            '@ORM\\Entity(repositoryClass="App\\Repository\\Blog\\ArticleRepository")',
            file_get_contents($paths[1])
        );
    }

    private function createEntityFile(EntityConfiguration $config, string $annotation): void
    {
        mkdir('src/Entity/Blog', 0755, true);
        $content = <<<PHP
<?php

/**
 * {$annotation}
 */
class Article
{
}
PHP;
        file_put_contents('src/Entity/Blog/Article.php', $content);
        $config->setEntityFileClassPath('src/Entity/Blog/Article.php');
    }

    private function createGenerator(EntityConfiguration $config, ?Environment $twig = null): RepositoryGenerator
    {
        $generator = new class($this->container, $twig ?? $this->createTwig()) extends RepositoryGenerator {
            use LoadsFixtureConfiguration;

            public function content(): array
            {
                return $this->generateContent();
            }

            public function updateEntityAnnotation(): string
            {
                return $this->updateEntityClass();
            }
        };
        $generator->useFixtureConfiguration($config);

        return $generator;
    }
}
