<?php

/**
 * Calculates the tabs for everyone who used webtrees in the last month, so nobody has to wait for them.
 * Run this once a day, for example with cron:
 *   php modules_v4/webtrees-statistics/precompute.php
 */

declare(strict_types=1);

use Fisharebest\Webtrees\Cli\Console;
use Fisharebest\Webtrees\Contracts\UserInterface;
use Fisharebest\Webtrees\DB;
use Fisharebest\Webtrees\Http\Exceptions\HttpException;
use Fisharebest\Webtrees\Http\Middleware;
use Fisharebest\Webtrees\Http\MiddlewarePipeline;
use Fisharebest\Webtrees\Registry;
use Fisharebest\Webtrees\Services\UserService;
use Fisharebest\Webtrees\Session;
use Fisharebest\Webtrees\Webtrees;
use Psr\Http\Message\ServerRequestFactoryInterface;

if (PHP_SAPI !== 'cli') {
    exit;
}

chdir(__DIR__ . '/../..');
require 'vendor/autoload.php';

Webtrees::new()->bootstrap();
(new Console())->bootstrap();

$user_service = Registry::container()->get(UserService::class);

// webtrees remembers what the current user can see, so each user and tree needs a process of its own.
if ($argc === 1) {
    $status = 0;
    // The tree service only knows the trees that the current user can see, and here nobody is signed in.
    $trees  = DB::query()->from('gedcom')->whereGreaterThan('gedcom_id', 0)->pluck('gedcom_name');

    foreach ($user_service->all() as $user) {
        $approved = $user->getPreference(UserInterface::PREF_IS_ACCOUNT_APPROVED) === '1';

        if ($approved && (int) $user->getPreference(UserInterface::PREF_TIMESTAMP_ACTIVE) > time() - 30 * 86400) {
            foreach ($trees as $tree) {
                passthru(implode(' ', array_map(escapeshellarg(...), [PHP_BINARY, __FILE__, (string) $user->id(), $tree])), $result);
                $status = max($status, $result);
            }
        }
    }

    exit($status);
}

$user = $user_service->find((int) $argv[1]) ?? throw new RuntimeException('No such user');
Session::put('wt_user', $user->id());
Session::put('language', $user->getPreference(UserInterface::PREF_LANGUAGE, 'en-US'));
Registry::container()->set(UserInterface::class, $user);

$base_url = (string) (parse_ini_file(Webtrees::CONFIG_FILE)['base_url'] ?? '');

foreach (['Chart', 'Overview', 'Names', 'LifeSpan', 'Family', 'Places', 'TreeHealth'] as $action) {
    $request = Registry::container()->get(ServerRequestFactoryInterface::class)
        ->createServerRequest('GET', $base_url . '/module/_' . basename(__DIR__) . '_/' . $action . '/' . rawurlencode($argv[2]))
        ->withAttribute('client-ip', '127.0.0.1')
        ->withAttribute('user', $user);

    // The same steps as for a page, without the ones that need a browser.
    $handler = (new MiddlewarePipeline(Registry::container()))->build([
        Middleware\ReadConfigIni::class,
        Middleware\UseLanguage::class,
        Middleware\UseTheme::class,
        Middleware\LoadRoutes::class,
        Middleware\RegisterGedcomTags::class,
        Middleware\BootModules::class,
        Middleware\Router::class,
    ]);

    try {
        $status = $handler->handle($request)->getStatusCode();
    } catch (HttpException $exception) {
        // Not everyone can see every tree.
        $status = $exception->getCode();
    }

    echo $user->id(), ' ', $argv[2], ' ', $action, ' ', $status, "\n";
}
