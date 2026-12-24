<?php

namespace EasyApiMaker\Tests\Fixtures\Framework;

use EasyApiCore\Model\EntityConfiguration;

trait LoadsFixtureConfiguration
{
    private EntityConfiguration $fixtureConfiguration;

    public function useFixtureConfiguration(EntityConfiguration $config): void
    {
        $this->fixtureConfiguration = $config;
        $this->config = $config;
    }

    protected function loadEntityConfig(string $entityName, ?string $context = null): ?EntityConfiguration
    {
        return $this->fixtureConfiguration;
    }

    protected function loadEntityConfigFromDatabase(
        string $entityName,
        string $tableName,
        ?string $schema = null,
        ?string $parentEntityName = null,
        ?string $inheritanceType = null,
        ?string $context = null
    ): EntityConfiguration {
        return $this->fixtureConfiguration;
    }
}
