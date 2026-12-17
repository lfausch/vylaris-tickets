<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Updater;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class UpdateController extends Controller
{
    public function index(Request $request, Updater $updater)
    {
        $latest = null;
        $error = null;

        try {
            $latest = $updater->latest($request->boolean('refresh'));
        } catch (\Throwable $e) {
            $error = $e->getMessage();
        }

        $current = $updater->currentVersion();
        $releases = $updater->changelog($request->boolean('refresh'));

        // Ohne Liste (z. B. GitHub-Abfrage fehlgeschlagen) bleibt wenigstens das neueste Release sichtbar.
        if ($releases === [] && $latest) {
            $releases = [['version' => $latest['version'], 'tag' => $latest['tag'], 'name' => '', 'notes' => $latest['notes'], 'url' => $latest['url'], 'published_at' => $latest['published_at'] ?? '', 'prerelease' => $latest['prerelease'] ?? false]];
        }

        $newer = array_values(array_filter($releases, fn ($r) => version_compare($r['version'], $current, '>')));
        $older = array_values(array_filter($releases, fn ($r) => ! version_compare($r['version'], $current, '>')));

        return view('admin.update', [
            'current' => $current, 'latest' => $latest, 'error' => $error, 'status' => $updater->status(), 'deps' => $updater->dependencyInfo(),
            'newer' => $newer, 'older' => $older, 'channel' => $updater->channel(), 'channels' => Updater::CHANNELS,
        ]);
    }

    public function channel(Request $request, Updater $updater): RedirectResponse
    {
        $data = $request->validate(['channel' => ['required', 'in:'.implode(',', array_keys(Updater::CHANNELS))]]);
        $updater->setChannel($data['channel']);

        return redirect()->route('admin.update', ['refresh' => 1])->with('status', 'Update-Kanal: '.Updater::CHANNELS[$data['channel']].'.');
    }

    public function install(Request $request, Updater $updater): RedirectResponse
    {
        $request->validate(['version' => ['required', 'regex:/^\d+\.\d+\.\d+(-beta\.\d+)?$/']]);

        try {
            $latest = $updater->latest();
            abort_unless($latest['version'] === $request->input('version'), 409, 'Die Version hat sich geändert. Bitte neu prüfen.');
            $updater->install($latest);
        } catch (\Throwable $e) {
            return redirect()->route('admin.update')->withErrors(['update' => $e->getMessage()]);
        }

        return redirect()->route('admin.update')->with('status', 'Update auf Version '.$latest['version'].' installiert.');
    }
}
