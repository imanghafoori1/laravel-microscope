<?php

namespace Imanghafoori\LaravelMicroscope\Features\CheckRoutes;

class RouteStats
{
    public static $checkedRoutesNum = 0;

    public static $skippedRoutesNum = 0;

    public static $checkedRouteCallsNum = 0;

    public static $skippedRouteCallsNum = 0;

    public static function getRouteDefinitionStatistics()
    {
        return ' - '.self::$checkedRoutesNum.' Route:: definitions were checked. ('.self::$skippedRoutesNum.' skipped)';
    }

    public static function getStatisticsMsg()
    {
        return ' - '.self::$checkedRouteCallsNum.' route(...) calls were checked. ('.self::$skippedRouteCallsNum.' skipped)';
    }
}
