<?php

/**
 * This file is part of the package magicsunday/webtrees-statistics.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MagicSunday\Webtrees;

use Composer\Autoload\ClassLoader;
use Fisharebest\Webtrees\Registry;
use MagicSunday\Webtrees\Statistic\Module;

// Register our required namespaces
$loader = new ClassLoader();
$loader->addPsr4('MagicSunday\\Webtrees\\ModuleBase\\', __DIR__ . '/vendor/magicsunday/webtrees-module-base/src');
$loader->addPsr4('MagicSunday\\Webtrees\\Statistic\\', __DIR__ . '/src');
$loader->addPsr4('Illuminate\\Contracts\\', __DIR__ . '/vendor/illuminate/contracts');
$loader->addPsr4('Illuminate\\Container\\', __DIR__ . '/vendor/illuminate/container');
$loader->addPsr4('Illuminate\\Database\\', __DIR__ . '/vendor/illuminate/database');
$loader->addPsr4('Symfony\\Polyfill\\Php85\\', __DIR__ . '/vendor/symfony/polyfill-php85');
$loader->addPsr4('Illuminate\\Support\\', [
    __DIR__ . '/vendor/illuminate/collections',
    __DIR__ . '/vendor/illuminate/conditionable',
    __DIR__ . '/vendor/illuminate/macroable',
    __DIR__ . '/vendor/illuminate/reflection',
    __DIR__ . '/vendor/illuminate/support',
]);
$loader->register();

require_once __DIR__ . '/vendor/symfony/polyfill-php85/bootstrap.php';
require_once __DIR__ . '/vendor/illuminate/collections/functions.php';
require_once __DIR__ . '/vendor/illuminate/collections/helpers.php';
require_once __DIR__ . '/vendor/illuminate/reflection/helpers.php';
require_once __DIR__ . '/vendor/illuminate/support/functions.php';
require_once __DIR__ . '/vendor/illuminate/support/helpers.php';

// Create and return instance of the module
return Registry::container()->get(Module::class);
