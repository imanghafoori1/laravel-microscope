<?php

namespace Imanghafoori\LaravelMicroscope\Features\CheckRoutes;

use Exception;
use Illuminate\Support\Str;
use Imanghafoori\LaravelMicroscope\Features\ActionComments\ActionsComments;

class RouteDefinitionChecker
{
    /**
     * @param  \Illuminate\Routing\Route[]  $routes
     * @return void
     */
    public static function check($routes)
    {
        foreach ($routes as $route) {
            if (! is_string($ctrl = $route->getAction()['uses'])) {
                RouteStats::$skippedRoutesNum++;
                continue;
            }

            RouteStats::$checkedRoutesNum++;
            [$ctrlClass, $method] = Str::parseCallback($ctrl, '__invoke');

            try {
                $ctrlObj = app()->make($ctrlClass);
            } catch (Exception $e) {
                // Starts with: "SQLSTATE"
                if (strpos($e->getMessage(), 'SQLSTATE') === 0) {
                    continue;
                }

                $msg1 = self::getRouteId($route);
                $msg2 = 'The controller can not be resolved: ('.$msg1.')';
                [$path, $line] = ActionsComments::getCallsiteInfo($route->methods()[0], $route);
                WrongRouteCallHandler::route($ctrlClass, $msg2, '', $path, $line);

                continue;
            }

            if (! method_exists($ctrlObj, $method)) {
                $msg2 = 'Absent method for route'.' '.self::getRouteId($route);
                [$path, $line] = ActionsComments::getCallsiteInfo($route->methods()[0], $route);
                WrongRouteCallHandler::route($ctrl, $msg2, '', $path, $line);
            }
        }
    }

    private static function getRouteId($route)
    {
        if ($routeName = $route->getName()) {
            $msg = "name: '$routeName'";
        } else {
            $msg = 'url: "'.$route->uri().'"';
        }

        return $msg;
    }
}
