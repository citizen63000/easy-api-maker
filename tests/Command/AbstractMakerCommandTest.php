<?php

namespace EasyApiMaker\Tests\Command;

use EasyApiMaker\Command\AbstractMakerCommand;
use EasyApiMaker\Tests\TestCase;
use Symfony\Component\Console\Exception\InvalidArgumentException;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\Form\FormFactoryInterface;
use Twig\Environment;

final class AbstractMakerCommandTest extends TestCase
{
    public function testConstructorStoresContainerAndTwig(): void
    {
        $twig = $this->createTwig();
        $command = $this->createCommand($twig);

        self::assertSame($this->container, $command->container());
        self::assertSame($twig, $command->twig());
        self::assertSame($this->temporaryDirectory, $command->getParameter('kernel.project_dir'));
    }

    public function testFormatPathForConsoleReturnsRelativePaths(): void
    {
        $command = $this->createCommand($this->createTwig());

        self::assertSame(
            'src/Entity/Article.php',
            $command->formatPath($this->temporaryDirectory.'/src/Entity/Article.php')
        );
        self::assertSame(
            'src/Entity/Article.php',
            $command->formatPath('file://'.$this->temporaryDirectory.'/src/Entity/Article.php')
        );
        self::assertSame('src/Entity/Article.php', $command->formatPath('src/Entity/Article.php'));
        self::assertSame('src/Entity/Article.php', $command->formatPath('file://src/Entity/Article.php'));
    }

    public function testFormatPathForConsoleHandlesMultiplePaths(): void
    {
        $command = $this->createCommand($this->createTwig());
        $paths = "file://{$this->temporaryDirectory}/tests/data/article.yml\n"
            ."file://{$this->temporaryDirectory}/tests/data/article.csv";

        self::assertSame(
            "tests/data/article.yml\ntests/data/article.csv",
            $command->formatPath($paths)
        );
    }

    public function testValidateEntityNameAcceptsCamelCaseName(): void
    {
        self::assertNull($this->createCommand($this->createTwig())->validateName('BlogPost'));
    }

    public function testValidateEntityNameRejectsUnderscores(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Entity name "Blog_Post" is invalid.');

        $this->createCommand($this->createTwig())->validateName('Blog_Post');
    }

    private function createCommand(Environment $twig): AbstractMakerCommand
    {
        return new class(null, $this->container, $twig, $this->createMock(FormFactoryInterface::class)) extends AbstractMakerCommand {
            public function validateName(string $name): void
            {
                $this->validateEntityName($name);
            }

            public function container(): ContainerInterface
            {
                return $this->getContainer();
            }

            public function twig(): Environment
            {
                return $this->getTwig();
            }

            public function formatPath(string $path): string
            {
                return $this->formatPathForConsole($path);
            }
        };
    }
}
