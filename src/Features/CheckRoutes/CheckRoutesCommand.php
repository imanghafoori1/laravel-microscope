<?php

namespace Imanghafoori\LaravelMicroscope\Features\CheckRoutes;

use ErrorException;
use Imanghafoori\LaravelMicroscope\Features\CheckImports\Cache;
use Imanghafoori\LaravelMicroscope\Foundations\BaseCommand;

class CheckRoutesCommand extends BaseCommand
{
    protected $signature = 'check:routes
    {--f|file=}
    {--d|folder=}
    {--F|except-file= : Comma seperated patterns for file names to exclude}
    {--D|except-folder= : Comma seperated patterns for folder names to exclude}
    ';

    protected $description = 'Checks the validity of route definitions';

    public $initialMsg = 'Checking route definitions...';

    public $checks = [CheckRouteCalls::class];

    /**
     * @var string
     */
    public static $cachedRoutePath = '';

    /**
     * @param  \Imanghafoori\LaravelMicroscope\Foundations\Iterator  $iterator
     * @return void
     */
    public function handleCommand($iterator)
    {
        Cache::loadToMemory('check_route_calls');
        self::delete();
        RouteDefinitionChecker::check(CheckRouteCalls::$router->getRoutes());
        // checks calls like this: route('admin.user')
        $this->getOutput()->writeln(RouteStats::getRouteDefinitionStatistics());

        $iterator->printAll([
            $iterator->forComposerLoadedFiles(),
            $iterator->forBladeFiles(),
        ]);
        $iterator->printAll([
            PHP_EOL.RouteStats::getStatisticsMsg(),
        ]);
        Cache::writeCacheContent();
    }

    /**
     * @return void
     */
    private static function delete()
    {
        $path = self::$cachedRoutePath;
        try {
            if (@unlink($path)) {
                clearstatcache(false, $path);
            }
        } catch (ErrorException $e) {
            //
        }
    }
}
