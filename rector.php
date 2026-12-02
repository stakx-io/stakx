<?php

use Rector\Config\RectorConfig;
use Rector\Php83\Rector\ClassMethod\AddOverrideAttributeToOverriddenMethodsRector;
use Rector\PHPUnit\PHPUnit60\Rector\ClassMethod\AddDoesNotPerformAssertionToNonAssertingTestRector;

return RectorConfig::configure()
    ->withPaths([
        __DIR__ . '/src',
        __DIR__ . '/tests',
    ])
    ->withSkip([
        __DIR__ . '/src/Console/Container.php',
        // Flags tests marked incomplete, which intentionally assert nothing
        AddDoesNotPerformAssertionToNonAssertingTestRector::class,
    ])
    ->withPhpSets(php84: true)
    ->withPreparedSets(typeDeclarations: true)
    ->withComposerBased(phpunit: true, symfony: true, twig: true)
    ->withAttributesSets(phpunit: true)
    ->withConfiguredRule(AddOverrideAttributeToOverriddenMethodsRector::class, [
        AddOverrideAttributeToOverriddenMethodsRector::ALLOW_OVERRIDE_EMPTY_METHOD => true,
    ])
;
