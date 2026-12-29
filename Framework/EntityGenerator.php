<?php

namespace EasyApiMaker\Framework;

use EasyApiCore\Model\EntityConfiguration;
use EasyApiCore\Model\EntityField;
use EasyApiCore\Util\Entity\EntityConfigLoader;
use EasyApiCore\Util\String\CaseConverter;
use EasyApiCore\Util\String\Inflector;

class EntityGenerator extends AbstractGenerator
{
    public const DEFAULT_ENTITY_SKELETON = 'doctrine/entity.php.twig';
    protected bool $useDoctrineAttributes = true;

    protected const doctrineAttributeAlias = 'ORM';
    protected static string $doctrineAttributePrefix = '#['.self::doctrineAttributeAlias.'\\';

    /**
     * @return array
     * @throws \ReflectionException
     */
    protected function generateContent()
    {
        $content = ['fields' => [], 'uses' => [], '__construct' => ['fields' => []], 'classAttributes' => []];
        $content['namespace'] = $this->getConfig()->getNamespace();
        $content['classname'] = $this->getConfig()->getEntityName();
        $content['extend'] = $this->getConfig()->getEntityType();
        $parentConfig = $this->getConfig()->getParentEntity();
        $content['parent'] = $parentConfig ? $parentConfig->getEntityName() : null;

        if (null !== $parentConfig) {
            $content['uses'][] = $parentConfig->getNamespace().'\\'.$parentConfig->getEntityName();
        } else {
            // Extends AbstractBaseEntity ?
            if ( null === $content['parent']) {
                if (!$this->getConfig()->isReferential()
                    && $this->getConfig()->hasField('id', 'integer', true)
                    && $this->getConfig()->hasField('createdAt', 'datetime')
                    && $this->getConfig()->hasField('updatedAt', 'datetime')
            ) {
                    if ($this->getConfig()->hasField('uuid', 'string', true)) {
                        $parent = $this->container->getParameter('easy_api_maker.inheritance.entity_with_uuid');
                    } else {
                        $parent = $this->container->getParameter('easy_api_maker.inheritance.entity');
                    }
                    $content['uses'][] = $parent;
                    $content['parent'] = EntityConfiguration::getEntityNameFromNamespace($parent);

                    // remove fields of parent entity
                    $parentConfig = EntityConfigLoader::createEntityConfigFromAnnotations(null, $parent);

                } elseif($this->getConfig()->isReferential()) { // referential
                    $parent = $this->container->getParameter('easy_api_maker.inheritance.entity_referential');
                    $content['uses'][] = $parent;
                    $content['parent'] = EntityConfiguration::getEntityNameFromNamespace($parent);

                    // remove fields of parent entity
                    $parentConfig = EntityConfigLoader::createEntityConfigFromAnnotations(null, $parent);
                }
            }
        }

        if(null !== $parentConfig) {
            foreach ($parentConfig->getFields() as $field) {
                if($this->getConfig()->hasField($field->getName())) {
                    $this->getConfig()->removeField($field->getName());
                } else {
                    throw new \Exception("The table must have a field named {$field->getName()} (field of {$parentConfig->getFullName()} parent class)");
                }
            }
        }

        if($this->useDoctrineAttributes) {
            $content['uses'][] = 'Doctrine\ORM\Mapping as '.self::doctrineAttributeAlias;
            $content['classAttributes'][] = static::$doctrineAttributePrefix.'Entity]';
            $schema = $this->config->getSchema() ? "schema: '{$this->config->getSchema()}', " : '';
            $content['classAttributes'][] = static::$doctrineAttributePrefix."Table({$schema}name: '`{$this->config->getTableName()}`')]";
        }

        $content['uses'][] = 'Symfony\\Component\\Serializer\\Attribute\\Groups';

        foreach ($this->getConfig()->getFields() as $field) {

            $attributes = $this->useDoctrineAttributes ? $this->getDoctrineAttributesForField($field) : [];
            $attributes = array_merge($attributes, $this->generateSerializerAttributesForField($field));

            $content['fields'][] = [
                'name' => $field->getName(),
                'type' => $field->getTypeForClass(),
                'getter' => $field->getGetterName(),
                'setter' => $field->getSetterName(),
                'adder' => $field->getAdderName(),
                'remover' => $field->getRemoverName(),
                'entityClassName' => $field->getEntityClassName(),
                'entityVarName' => lcfirst($field->getEntityClassName() ?? ''),
                'field' => $field,
                'defaultValue' => 'boolean' === $field->getType() ? ($field->getDefaultValue() ? 'true' : 'false') : $field->getDefaultValue(),
                'attributes' => $attributes,
            ];

            // add use on file if it's not the same namespace
            if (!$field->isNativeType()) {
                if ('\Doctrine\Common\Collections\ArrayCollection' === $field->getType()) {
                    $content['__construct']['fields'][] = ['name' => $field->getName(), 'entityType' => 'Collection'];
                    if (!in_array('\Doctrine\Common\Collections\ArrayCollection', $content['uses'])) {
                        $content['uses'][] = '\Doctrine\Common\Collections\ArrayCollection';
                    }
                    if (!in_array('\Doctrine\Common\Collections\Collection', $content['uses'])) {
                        $content['uses'][] = '\Doctrine\Common\Collections\Collection';
                    }
                }

                if (!in_array($field->getEntityType(), $content['uses']) && !empty($field->getEntityNamespace()) && $field->getEntityNamespace() !== $content['namespace']) {
                    $content['uses'][] = $field->getEntityType();
                }
            } elseif ('uuid' === $field->getType()) {
                $content['uses'][] = 'Ramsey\Uuid\Uuid';
                $content['uses'][] = 'Ramsey\Uuid\UuidInterface';
                $content['__construct']['fields'][] = ['name' => $field->getName(), 'entityType' => 'uuid'];
            }
        }

        return $content;
    }

    protected function getDoctrineAttributesForField(EntityField $field)
    {
        $attributes = [];
        $options = $field->isRequired() ? ', nullable: false' : ', nullable: true';
        $ormPrefix = static::$doctrineAttributePrefix;

        if ('decimal' === $field->getType()) {
            $options = ', scale: '.($field->getScale() ?? 'null').', precision: '.($field->getPrecision() ?? 'null');
        } elseif ('string' === $field->getType()) {
            $options = ', length: '.($field->getLength() ?? 'null');
        }

        if ($field->isPrimary()) {
            $attributes[] = "{$ormPrefix}Id]";

            if ($field->isAutoIncremented()) {
                $attributes[] = "{$ormPrefix}GeneratedValue]";
            }
        }

        if ($field->isNativeType()) {
            $attributes[] = "{$ormPrefix}Column(type: '{$field->getType()}'{$options})]";
        } else {
            $targetEntity = '\\'.$field->getEntityType().'::class';

            switch ($field->getRelationType()) {
                case 'manyToOne':
                    $inversedBy = Inflector::pluralize(lcfirst($this->config->getEntityName()));
                    $nullable = $field->isRequired() ? 'false' : 'true';
                    $attributes[] = "{$ormPrefix}ManyToOne(targetEntity: {$targetEntity}, inversedBy: '{$inversedBy}')]";
                    $attributes[] = "{$ormPrefix}JoinColumn(name: '{$field->getTableColumnName()}', referencedColumnName: '{$field->getReferencedColumnName()}', nullable: {$nullable})]";
                    break;
                case 'oneToOne':
                    $attributes[] = "{$ormPrefix}OneToOne(targetEntity: {$targetEntity})]";
                    $nullable = $field->isRequired() ? 'false' : 'true';
                    $attributes[] = "{$ormPrefix}JoinColumn(name: '{$field->getTableColumnName()}', referencedColumnName: '{$field->getReferencedColumnName()}', nullable: {$nullable})]";
                    break;
                case 'oneToMany':
                    $mapped = lcfirst($this->config->getEntityName());
                    $attributes[] = "{$ormPrefix}OneToMany(targetEntity: {$targetEntity}, mappedBy: '{$mapped}', cascade: [], orphanRemoval: true)]";
                    break;
                case 'manyToMany':
                    $inversedBy = Inflector::pluralize(lcfirst($this->config->getEntityName()));
                    $relationParam = strpos($field->getJoinTable(), $field->getEntity()->getTableName()) == 0 ? 'mappedBy' : 'inversedBy';
                    $attributes[] = "{$ormPrefix}ManyToMany(targetEntity: {$targetEntity}, {$relationParam}: '{$inversedBy}', cascade: [])]";
                    $attributes[] = "{$ormPrefix}JoinTable(schema: '`{$field->getJoinTableSchema()}`', name: '{$field->getJoinTable()}')]";
                    $attributes[] = "{$ormPrefix}JoinColumn(name: '{$field->getTableColumnName()}', referencedColumnName: '{$field->getReferencedColumnName()}')]";
                    $attributes[] = "{$ormPrefix}InverseJoinColumn(name: '{$field->getInverseTableColumnName()}', referencedColumnName: '{$field->getInverseReferencedColumnName()}')]";
                    break;
            }
        }

        return $attributes;
    }

    protected function generateSerializerAttributesForField(EntityField $field): array
    {
        $prefix = CaseConverter::convertCamelCaseToSnakeCase($this->config->getEntityName());
        $groups = ["{$prefix}_full"];
        if($field->isPrimary()) {
            $groups[] = "{$prefix}_id";
        }

        return ["#[Groups(['".implode("', '", $groups)."'])]"];
    }

    /**
     * Return the path to the entity skeleton
     */
    protected function getEntitySkeletonPath(): string
    {
        return $this->getTemplatePath(self::DEFAULT_ENTITY_SKELETON);
    }

    /**
     * @throws \Doctrine\DBAL\DBALException
     * @throws \ReflectionException
     */
    public function generate(string $tableName, string $entityName, ?string $schema = null, ?string $parentName = null, ?string $inheritanceType = null, ?string $context = null, bool $dumpExistingFiles = true): string
    {
        $this->config = $this->loadEntityConfigFromDatabase($entityName, $tableName, $schema, $parentName, $inheritanceType, $context);

        $destinationDir = str_replace(['\\', 'App/'], ['/', ''], 'src\\'.$this->config->getNamespace().'\\');
        $filename = $this->config->getEntityName().'.php';
        $fileContent = $this->getTwig()->render(
            $this->getEntitySkeletonPath(),
            $this->generateContent()
        );

        // clean code
        $fileContent = str_replace(["{\n\n", ";\n\n\n", "}\n\n\n", "}\n\n}"], ["{\n", ";\n\n", "}\n\n", "}\n}"], $fileContent);

        return $this->writeFile($destinationDir, $filename, $fileContent, $dumpExistingFiles);
    }
}
