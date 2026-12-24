<?php

namespace EasyApiMaker\Tests\Framework;

use Doctrine\Persistence\ManagerRegistry;
use EasyApiMaker\Framework\AbstractGenerator;
use EasyApiMaker\Tests\TestCase;

final class AbstractGeneratorTest extends TestCase
{
    public function testWriteFileCreatesNestedDirectoryAndReturnsRelativePath(): void
    {
        $generator = $this->createGenerator();

        $path = $generator->write('src/Entity/Blog', 'Article.php', 'entity content');

        self::assertSame('src/Entity/Blog/Article.php', $path);
        self::assertSame('entity content', file_get_contents($this->temporaryDirectory.'/'.$path));
    }

    public function testWriteFileCanReturnAbsolutePath(): void
    {
        $generator = $this->createGenerator();

        $path = $generator->write('src/Entity', 'Article.php', 'entity content', false, true);

        self::assertSame($this->temporaryDirectory.'/src/Entity/Article.php', $path);
    }

    public function testWriteFileBacksUpExistingFileWhenRequested(): void
    {
        $generator = $this->createGenerator();
        $generator->write('src/Entity', 'Article.php', 'old content');

        $generator->write('src/Entity', 'Article.php', 'new content', true);

        self::assertSame('new content', file_get_contents('src/Entity/Article.php'));
        self::assertSame('old content', file_get_contents('src/Entity/Article.php.old'));
    }

    public function testWriteFileKeepsExistingBackupWhenDumpIsDisabled(): void
    {
        $generator = $this->createGenerator();
        $generator->write('src/Entity', 'Article.php', 'old content');
        $generator->write('src/Entity', 'Article.php', 'backup content', true);

        $generator->write('src/Entity', 'Article.php', 'new content');

        self::assertSame('new content', file_get_contents('src/Entity/Article.php'));
        self::assertSame('old content', file_get_contents('src/Entity/Article.php.old'));
    }

    public function testTemplatePathUsesConfiguredSkeletonAndDirectory(): void
    {
        $generator = $this->createGenerator();

        self::assertSame('skel', $generator->skeletonPath());
        self::assertSame('skel/doctrine/form.php.twig', $generator->templatePath('form.php.twig'));
    }

    public function testTemplatePathFallsBackToDefaultSkeleton(): void
    {
        $this->container->setParameter('easy_api_maker.inheritance.generator_skeleton_path', null);
        $generator = $this->createGenerator();

        self::assertSame(AbstractGenerator::DEFAULT_SKELETON_PATH, $generator->skeletonPath());
    }

    public function testEntityFolderPathContainsContext(): void
    {
        self::assertSame('src/Entity/Blog/', $this->createGenerator()->entityFolder('Blog'));
    }

    public function testFindEntityAndTypeFilesRecursively(): void
    {
        mkdir('src/Entity/Admin', 0755, true);
        mkdir('src/Form/Type/Blog', 0755, true);
        file_put_contents('src/Entity/Admin/Article.php', '<?php');
        file_put_contents('src/Form/Type/Blog/ArticleType.php', '<?php');

        self::assertSame('src/Entity/Admin/Article.php', AbstractGenerator::findEntityFile('Article'));
        self::assertSame('src/Form/Type/Blog/ArticleType.php', AbstractGenerator::findTypeFile('ArticleType.php'));
        self::assertNull(AbstractGenerator::findEntityFile('Missing'));
    }

    public function testGetDoctrineRequiresRegisteredBundle(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('The DoctrineBundle is not registered');

        $this->createGenerator()->doctrine();
    }

    public function testGetDoctrineReturnsContainerService(): void
    {
        $registry = $this->createMock(ManagerRegistry::class);
        $this->container->set('doctrine', $registry);

        self::assertSame($registry, $this->createGenerator()->doctrine());
    }

    private function createGenerator(): AbstractGenerator
    {
        return new class($this->container, $this->createTwig()) extends AbstractGenerator {
            protected static string $templatesDirectory = '/doctrine';

            public function write(string $directory, string $filename, string $content, bool $dump = false, bool $absolute = false): string
            {
                return $this->writeFile($directory, $filename, $content, $dump, $absolute);
            }

            public function skeletonPath(): string
            {
                return $this->getSkeletonPath();
            }

            public function templatePath(string $templateName): string
            {
                return $this->getTemplatePath($templateName);
            }

            public function entityFolder(string $context): string
            {
                return $this->generateEntityFolderPath($context);
            }

            public function doctrine(): ManagerRegistry
            {
                return $this->getDoctrine();
            }
        };
    }
}
