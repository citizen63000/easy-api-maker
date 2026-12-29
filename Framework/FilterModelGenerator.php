<?php

namespace EasyApiMaker\Framework;

class FilterModelGenerator extends AbstractGenerator
{
    protected static string $templatesDirectory = '/doctrine';

    private const array BASE_PROPERTIES = [
        'defaultSort',
        'fields',
        'sortFields',
        'entityClass',
        'sort',
        'page',
        'limit',
        'filterValues',
    ];

    private const array INTERVAL_TYPES = ['integer', 'float', 'date', 'datetime'];

    public function generate(?string $context, string $entityName, bool $dumpExistingFiles = false): string
    {
        $this->config = $this->loadEntityConfig($entityName, $context);
        $fileContent = $this->getTwig()->render(
            $this->getTemplatePath('filter_model.php.twig'),
            $this->generateContent()
        );

        return $this->writeFile(
            $this->getFilterModelDirectoryPath(),
            $this->config->getEntityName().'FilterModel.php',
            $fileContent,
            $dumpExistingFiles,
            true
        );
    }

    protected function getFilterModelDirectoryPath(): string
    {
        $context = str_replace(['\\', 'App/'], ['/', ''], (string) $this->config->getContextName());

        return "src/Form/Model/{$context}";
    }

    protected function generateContent(): array
    {
        $context = str_replace('/', '\\', (string) $this->config->getContextName());
        $fields = [];
        $uses = ['EasyApiBundle\\Form\\Model\\FilterModel'];

        foreach ($this->config->getFields() as $field) {
            $name = $field->getName();
            if (in_array($name, self::BASE_PROPERTIES, true)) {
                continue;
            }

            $type = $field->getTypeForClass();
            $fields[$name] = ['name' => $name, 'type' => $type];

            if ('Collection' === $type) {
                $uses[] = 'Doctrine\\Common\\Collections\\Collection';
            } elseif ('UuidInterface' === $type) {
                $uses[] = 'Ramsey\\Uuid\\UuidInterface';
            } elseif (!$field->isNativeType() && null !== $field->getEntityNamespace()) {
                $uses[] = ltrim((string) $field->getEntityType(), '\\');
            }

            if ($field->isNativeType() && in_array(strtolower((string) $field->getType()), self::INTERVAL_TYPES, true)) {
                foreach (['min', 'max'] as $bound) {
                    $intervalName = "{$name}__{$bound}";
                    $fields[$intervalName] = ['name' => $intervalName, 'type' => $type];
                }
            }
        }

        return [
            'namespace' => "App\\Form\\Model".(!empty($context) ? "\\{$context}" : ''),
            'classname' => $this->config->getEntityName().'FilterModel',
            'parent' => 'FilterModel',
            'uses' => array_values(array_unique($uses)),
            'fields' => array_values($fields),
        ];
    }
}
