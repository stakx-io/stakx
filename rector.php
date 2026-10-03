<?php

use Rector\Config\RectorConfig;

return RectorConfig::configure()
    ->withPaths([
        __DIR__ . '/src',
        __DIR__ . '/tests',
    ])
    ->withPhpSets(php84: true)
    ->withPreparedSets(typeDeclarations: true)
    ->withComposerBased(phpunit: true, symfony: true, twig: true)
    ->withAttributesSets(phpunit: true)
;
