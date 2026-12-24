<?php

namespace EasyApiMaker\Tests;

use EasyApiMaker\DependencyInjection\EasyApiMakerExtension;
use EasyApiMaker\EasyApiMaker;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Bundle\Bundle;

final class EasyApiMakerTest extends TestCase
{
    public function testBundleExposesItsExtension(): void
    {
        $bundle = new EasyApiMaker();

        self::assertInstanceOf(Bundle::class, $bundle);
        self::assertInstanceOf(EasyApiMakerExtension::class, $bundle->getContainerExtension());
        self::assertSame('easy_api_maker', $bundle->getContainerExtension()->getAlias());
    }
}
