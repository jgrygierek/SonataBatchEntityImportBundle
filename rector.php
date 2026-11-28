<?php

declare(strict_types=1);

use Rector\CodingStyle\Rector\ClassLike\NewlineBetweenClassLikeStmtsRector;
use Rector\CodingStyle\Rector\Stmt\NewlineAfterStatementRector;
use Rector\Config\RectorConfig;
use Rector\Symfony\Symfony60\Rector\FuncCall\ContainerInterfaceServiceToServiceContainerRector;
use Rector\TypeDeclaration\Rector\ClassMethod\ReturnNeverTypeRector;
use Rector\ValueObject\PhpVersion;

return RectorConfig::configure()
    ->withPaths([
        __DIR__ . '/src',
        __DIR__ . '/tests',
    ])
    ->withComposerBased(twig: true, doctrine: true, phpunit: true, symfony: true)
    ->withPhpSets(php84: true)
    ->withPhpVersion(PhpVersion::PHP_84)
    ->withPreparedSets(
        typeDeclarations: true,
        instanceOf: true,
    )
    ->withAttributesSets(symfony: true, doctrine: true, phpunit: true)
    ->withImportNames(removeUnusedImports: true)
    ->withCodingStyleLevel(10)
    ->withCodeQualityLevel(10)
    ->withSkip([
        ReturnNeverTypeRector::class,
        NewlineAfterStatementRector::class,
        NewlineBetweenClassLikeStmtsRector::class,
        // controller has to get locator of subscribed services (replaced by RegisterServiceSubscribersPass), not the whole container
        ContainerInterfaceServiceToServiceContainerRector::class => [
            __DIR__ . '/src/SonataBatchEntityImportBundle.php',
        ],
    ]);
