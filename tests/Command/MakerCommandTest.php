<?php

namespace EasyApiMaker\Tests\Command;

use EasyApiMaker\Command\AbstractMakerCommand;
use EasyApiMaker\Command\MakeCrudCommand;
use EasyApiMaker\Command\MakeEntityCommand;
use EasyApiMaker\Command\MakeFilterModelCommand;
use EasyApiMaker\Command\MakeFormCommand;
use EasyApiMaker\Command\MakeRepositoryCommand;
use EasyApiMaker\Command\MakeTICommand;
use EasyApiMaker\Tests\TestCase;
use Symfony\Component\Console\Exception\InvalidArgumentException;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Form\FormFactoryInterface;

final class MakerCommandTest extends TestCase
{
    /**
     * @dataProvider commandProvider
     */
    public function testCommandDefinition(string $class, string $name, array $options): void
    {
        $command = $this->createCommand($class);
        $definition = $command->getDefinition();

        self::assertSame($name, $command->getName());
        self::assertTrue($definition->hasArgument('entity_name'));
        self::assertTrue($definition->getArgument('entity_name')->isRequired());
        foreach ($options as $option => $shortcut) {
            self::assertTrue($definition->hasOption($option), $option.' option is missing.');
            self::assertSame($shortcut, $definition->getOption($option)->getShortcut());
        }
        self::assertFalse($definition->getOption('no-dump')->acceptValue());
    }

    /**
     * @dataProvider commandClassProvider
     */
    public function testCommandsRejectEntityNamesContainingUnderscores(string $class): void
    {
        $tester = new CommandTester($this->createCommand($class));

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Entity name "Invalid_Name" is invalid.');

        $tester->execute(['entity_name' => 'Invalid_Name']);
    }

    public static function commandProvider(): array
    {
        return [
            'crud' => [MakeCrudCommand::class, 'api:make:crud', ['context' => 'co', 'no-dump' => 'nd']],
            'entity' => [MakeEntityCommand::class, 'api:make:entity', [
                'schema' => 'sc',
                'table_name' => 'ta',
                'context' => 'co',
                'parent' => 'pa',
                'inheritanceType' => 'in',
                'no-dump' => 'nd',
            ]],
            'form' => [MakeFormCommand::class, 'api:make:form', [
                'context' => 'co',
                'parent' => 'pa',
                'no-dump' => 'nd',
            ]],
            'filter-model' => [MakeFilterModelCommand::class, 'api:make:filter-model', ['context' => 'co', 'no-dump' => 'nd']],
            'repository' => [MakeRepositoryCommand::class, 'api:make:repository', ['context' => 'co', 'no-dump' => 'nd']],
            'ti' => [MakeTICommand::class, 'api:make:ti', ['context' => 'co', 'no-dump' => 'nd']],
        ];
    }

    public static function commandClassProvider(): array
    {
        return [
            'crud' => [MakeCrudCommand::class],
            'entity' => [MakeEntityCommand::class],
            'form' => [MakeFormCommand::class],
            'filter-model' => [MakeFilterModelCommand::class],
            'repository' => [MakeRepositoryCommand::class],
            'ti' => [MakeTICommand::class],
        ];
    }

    private function createCommand(string $class): AbstractMakerCommand
    {
        return new $class(
            null,
            $this->container,
            $this->createTwig(),
            $this->createMock(FormFactoryInterface::class)
        );
    }
}
