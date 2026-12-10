<?php

namespace App\Http\Middleware;

use App\Services\SystemCheck;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * Notbehelf ohne Cron-Job: Läuft der Scheduler nicht von selbst, stösst ein Seitenaufruf ihn an – nach dem Senden der
 * Antwort, höchstens einmal pro Minute. So laufen Reservierungen ab, die Warteliste rückt nach und Erinnerungen
 * gehen raus, auch wenn der Hoster keine geplanten Aufgaben erlaubt. Ein echter Cron-Job bleibt die bessere Wahl.
 */
class VisitorScheduler
{
    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        if (! config('tickets.visitor_cron')) {
            return;
        }
        if (app()->runningUnitTests() && ! config('tickets.visitor_cron_force')) {
            return;
        }
        if (! is_file(storage_path('app/installed.json')) && ! config('tickets.visitor_cron_force')) {
            return;
        }

        try {
            $beat = Cache::get(SystemCheck::HEARTBEAT_KEY);
            if ($beat && now()->timestamp - (int) $beat < 120) {
                return;
            }
            if (! Cache::add('tickets.scheduler.visitor-lock', 1, 55)) {
                return;
            }

            SystemCheck::$viaVisitors = true;
            @set_time_limit(60);
            Artisan::call('schedule:run');
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
