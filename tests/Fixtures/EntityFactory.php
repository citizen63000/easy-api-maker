<?php

namespace EasyApiMaker\Tests\Fixtures;

use EasyApiCore\Model\EntityConfiguration;
use EasyApiCore\Model\EntityField;

final class EntityFactory
{
    public static function configuration(string $entityName = 'Article', ?string $context = 'Blog'): EntityConfiguration
    {
        $config = new EntityConfiguration();
        $context = null !== $context ? trim(str_replace('/', '\\', $context), '\\') : null;
        $config->setNamespace('App\\Entity'.(null !== $context && '' !== $context ? '\\'.$context : ''));
        $config->setEntityName($entityName);
        $config->setEntityType($entityName);
        $config->setTableName(strtolower($entityName));
        $config->setSchema('public');

        return $config;
    }

    public static function nativeField(
        string $name,
        string $type = 'string',
        bool $primary = false,
        bool $required = false,
        ?int $length = null
    ): EntityField {
        $field = new EntityField();
        $field->setName($name);
        $field->setNativeType($type);
        $field->setType($type);
        $field->setIsNativeType(true);
        $field->setIsPrimary($primary);
        $field->setIsAutoIncremented($primary);
        $field->setIsRequired($required);
        $field->setDefault(null);
        $field->setLength($length);

        return $field;
    }

    public static function relationField(
        string $name,
        string $entityType,
        string $relationType = 'manyToOne',
        bool $required = false
    ): EntityField {
        $field = new EntityField();
        $field->setName($name);
        $field->setEntityType($entityType);
        $field->setType(EntityConfiguration::getEntityNameFromNamespace($entityType));
        $field->setRelationType($relationType);
        $field->setIsNativeType(false);
        $field->setIsRequired($required);
        $field->setTableColumnName($name.'_id');
        $field->setReferencedColumnName('id');
        $field->setDefault(null);

        return $field;
    }

    public static function collectionField(string $name, string $entityType, string $relationType = 'oneToMany'): EntityField
    {
        $field = self::relationField($name, $entityType, $relationType);
        $field->setType('\\Doctrine\\Common\\Collections\\ArrayCollection');

        return $field;
    }
}
