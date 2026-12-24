<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class UiTest extends TestCase
{
    use RefreshDatabase;

    public function test_unknown_pages_show_the_styled_404_page(): void
    {
        $this->get('/diese-seite-gibt-es-nicht')->assertNotFound()->assertSee('Diese Seite gibt es nicht')->assertSee('Zur Startseite');
    }

    public function test_error_pages_explain_the_problem_and_offer_a_way_forward(): void
    {
        Route::get('/_fehler/{code}', fn (int $code) => throw new HttpException($code, '', null, $code === 429 ? ['Retry-After' => '30'] : []));

        foreach ([
            401 => 'Bitte melde dich an', 403 => 'Dafür fehlt dir die Berechtigung', 429 => 'Gerade zu viele Anfragen',
            500 => 'Hier ist etwas schiefgelaufen', 503 => 'Gleich geht es weiter',
        ] as $code => $heading) {
            $this->get('/_fehler/'.$code)->assertStatus($code)->assertSee($heading)->assertSee('btn', false);
        }
        $this->get('/_fehler/429')->assertSee('30 Sekunden');
        $this->get('/_fehler/503')->assertSee('alle 15 Sekunden');
        $this->get('/_fehler/500')->assertDontSee('Stack')->assertDontSee('vendor/');
    }

    public function test_error_pages_do_not_depend_on_build_files_or_the_database(): void
    {
        $layout = File::get(resource_path('views/errors/layout.blade.php'));
        $this->assertStringNotContainsString('@vite', $layout);
        $this->assertStringNotContainsString('layouts.', $layout);
    }

    public function test_no_view_uses_the_browser_confirm_any_more(): void
    {
        foreach (File::allFiles(resource_path('views')) as $file) {
            $this->assertStringNotContainsString('confirm(', File::get($file->getPathname()), $file->getRelativePathname().' nutzt noch confirm(); data-confirm verwenden.');
        }
    }

    public function test_time_component_renders_machine_readable_and_absolute_time(): void
    {
        $html = Blade::render('<x-time :at="$at" />', ['at' => Carbon::parse('2026-12-17 21:30:00', 'UTC')]);

        $this->assertStringContainsString('datetime="2026-12-17T21:30:00+00:00"', $html);
        $this->assertStringContainsString('data-relative', $html);
        $this->assertStringContainsString('17.12.2026', $html);
        $this->assertStringContainsString('–', Blade::render('<x-time :at="null" />'));
    }

    public function test_copy_component_is_labelled_for_screen_readers(): void
    {
        $html = Blade::render('<x-copy value="ABC-1" label="Bestellnummer" />');

        $this->assertStringContainsString('data-copy="ABC-1"', $html);
        $this->assertStringContainsString('aria-label="Bestellnummer kopieren"', $html);
    }
}
