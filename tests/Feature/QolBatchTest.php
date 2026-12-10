<?php

namespace Tests\Feature;

use App\Mail\WaitlistMail;
use App\Models\Organizer;
use App\Models\Ticket;
use App\Models\User;
use App\Models\WaitlistEntry;
use App\Services\SystemCheck;
use App\Services\WaitlistService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class QolBatchTest extends TestCase
{
    use RefreshDatabase;

    private Organizer $organizer;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->organizer = Organizer::create(['name' => 'Verein A', 'slug' => 'verein-a', 'contact_email' => 'host@example.ch']);
        $this->user = User::factory()->create();
        $this->organizer->users()->attach($this->user, ['role' => 'owner']);
    }

    private function event(?int $quota = null)
    {
        $event = $this->organizer->events()->create([
            'title' => 'Fest', 'slug' => 'fest', 'type' => 'onsite', 'venue_name' => 'H', 'starts_at' => now()->addDays(3), 'currency' => 'CHF', 'status' => 'published',
        ]);
        $event->ticketTypes()->create(['name' => 'Standard', 'price_cents' => 0, 'quota' => $quota, 'max_per_order' => 10, 'sort' => 1, 'is_active' => true]);

        return $event;
    }

    public function test_ticket_type_can_be_duplicated(): void
    {
        $event = $this->event(50);
        $type = $event->ticketTypes()->firstOrFail();

        $this->actingAs($this->user)->post(route('organizer.tickets.duplicate', [$this->organizer, $event, $type]))->assertSessionHas('status');

        $this->assertSame(2, $event->ticketTypes()->count());
        $copy = $event->ticketTypes()->where('id', '!=', $type->id)->firstOrFail();
        $this->assertSame('Standard (Kopie)', $copy->name);
        $this->assertSame(50, $copy->quota);
    }

    public function test_ticket_types_can_be_imported_from_pasted_lines(): void
    {
        $event = $this->event();
        $lines = "Name; Preis; Plätze; Max\nFrühbucher; 19,50; 100; 4; Bis Ende Monat\nVIP; 60\nKaputt; abc\n";

        $this->actingAs($this->user)->post(route('organizer.tickets.import', [$this->organizer, $event]), ['lines' => $lines])->assertSessionHas('status');

        $early = $event->ticketTypes()->where('name', 'Frühbucher')->firstOrFail();
        $this->assertSame(1950, $early->price_cents);
        $this->assertSame(100, $early->quota);
        $this->assertSame(4, $early->max_per_order);
        $this->assertSame('Bis Ende Monat', $early->description);
        $this->assertSame(6000, $event->ticketTypes()->where('name', 'VIP')->firstOrFail()->price_cents);
        $this->assertFalse($event->ticketTypes()->where('name', 'Kaputt')->exists());
        $this->assertSame(3, $event->ticketTypes()->count()); // Standard + 2 importierte
    }

    public function test_waitlist_gives_priority_window_and_moves_on_when_it_is_missed(): void
    {
        Mail::fake();
        $event = $this->event(1);
        $a = WaitlistEntry::create(['event_id' => $event->id, 'name' => 'Anna', 'email' => 'anna@example.ch', 'quantity' => 1]);
        $b = WaitlistEntry::create(['event_id' => $event->id, 'name' => 'Ben', 'email' => 'ben@example.ch', 'quantity' => 1]);

        // Ein Platz ist frei (Kontingent 1, nichts verkauft): nur Anna wird benachrichtigt, Ben wartet.
        $this->assertSame(1, app(WaitlistService::class)->notifyFor($event));
        $this->assertNotNull($a->fresh()->claim_until);
        $this->assertNull($b->fresh()->notified_at);
        Mail::assertSent(WaitlistMail::class, fn ($m) => $m->hasTo('anna@example.ch'));

        // Innerhalb der Frist bleibt der Platz für Anna reserviert.
        $this->assertSame(0, app(WaitlistService::class)->notifyFor($event));

        // Frist verpasst: Anna rutscht raus, Ben rückt nach.
        $a->update(['claim_until' => now()->subMinute()]);
        $this->assertSame(1, app(WaitlistService::class)->notifyFor($event));
        $this->assertNotNull($a->fresh()->expired_at);
        $this->assertNotNull($b->fresh()->notified_at);
        Mail::assertSent(WaitlistMail::class, fn ($m) => $m->hasTo('ben@example.ch'));
    }

    public function test_scheduler_runs_on_visits_when_no_cron_is_running_and_is_reported(): void
    {
        config(['tickets.visitor_cron' => true, 'tickets.visitor_cron_force' => true]);
        Cache::forget(SystemCheck::HEARTBEAT_KEY);
        Cache::forget('tickets.scheduler.visitor-lock');

        $this->get('/');

        $this->assertNotNull(Cache::get(SystemCheck::HEARTBEAT_KEY));
        $this->assertSame('visitors', Cache::get(SystemCheck::SOURCE_KEY));
        $names = collect((new SystemCheck)->all())->pluck('label');
        $this->assertTrue($names->contains('Echter Cron-Job eingerichtet (empfohlen)'));
    }

    public function test_scheduler_is_not_triggered_by_visits_when_disabled(): void
    {
        config(['tickets.visitor_cron' => false, 'tickets.visitor_cron_force' => true]);
        Cache::forget(SystemCheck::HEARTBEAT_KEY);

        $this->get('/');

        $this->assertNull(Cache::get(SystemCheck::HEARTBEAT_KEY));
    }

    public function test_offline_list_and_sync_of_scans(): void
    {
        $event = $this->event();
        $type = $event->ticketTypes()->firstOrFail();
        $this->post(route('shop.order', [$this->organizer, $event]), ['name' => 'Kim', 'email' => 'k@example.ch', 'method' => 'free', 'items' => [$type->id => 2], 'terms' => 1]);
        $tickets = Ticket::where('event_id', $event->id)->get();
        $this->assertCount(2, $tickets);
        [$t1, $t2] = [$tickets[0], $tickets[1]];

        $list = $this->actingAs($this->user)->getJson(route('organizer.scan.offline', [$this->organizer, $event]))->assertOk()->json();
        $this->assertArrayHasKey($t1->code, $list['tickets']);
        $this->assertSame(0, $list['tickets'][$t1->code]['i']);

        $res = $this->actingAs($this->user)->postJson(route('organizer.scan.sync', [$this->organizer, $event]), ['items' => [
            ['code' => $t1->code, 'mode' => 'in', 'at' => now()->toIso8601String()],
            ['code' => $t1->code, 'mode' => 'in'],       // doppelt: Widerspruch
            ['code' => 'GIBTESNICHT', 'mode' => 'in'],   // unbekannt: Widerspruch
        ]])->assertOk()->json();

        $this->assertSame(1, $res['ok']);
        $this->assertCount(2, $res['conflicts']);
        $this->assertNotNull($t1->fresh()->checked_in_at);
        $this->assertNull($t2->fresh()->checked_in_at);
        $this->assertSame(1, $res['stats']['checked_in']);
    }

    public function test_party_guest_history_records_invitation_opening_and_answer(): void
    {
        Mail::fake();
        $party = $this->organizer->parties()->create(['title' => 'Grillfest', 'starts_at' => now()->addDays(10), 'theme' => 'sunset']);
        $guest = $party->guests()->create(['name' => 'Anna', 'email' => 'anna@example.ch']);

        $this->actingAs($this->user)->post(route('organizer.parties.send', [$this->organizer, $party]))->assertSessionHas('status');
        auth()->logout();
        $this->get(route('party.show', $guest->token))->assertOk();
        $this->get(route('party.show', $guest->token))->assertOk();
        $this->post(route('party.rsvp', $guest->token), ['response' => 'yes', 'companions' => 0])->assertSessionHasNoErrors();

        $types = $guest->history()->pluck('type')->all();
        $this->assertContains('invited', $types);
        $this->assertContains('responded', $types);
        $this->assertSame(1, collect($types)->filter(fn ($t) => $t === 'opened')->count());

        $this->actingAs($this->user)->get(route('organizer.parties.show', [$this->organizer, $party]))->assertOk()->assertSee('Verlauf')->assertSee('Aktivität der Gäste')->assertSee('Zugesagt');
    }

    public function test_dashboard_shows_onboarding_checklist_chart_and_can_dismiss_it(): void
    {
        $this->actingAs($this->user)->get(route('organizer.dashboard', $this->organizer))->assertOk()
            ->assertSee('So kommst du zum ersten Verkauf')->assertSee('Verkäufe der letzten 30 Tage')->assertSee('Zahlung einrichten');

        $this->actingAs($this->user)->post(route('organizer.onboarding.dismiss', $this->organizer))->assertSessionHas('status');
        $this->actingAs($this->user)->get(route('organizer.dashboard', $this->organizer))->assertOk()->assertDontSee('So kommst du zum ersten Verkauf');
    }

    public function test_pages_have_skip_link_and_main_landmark(): void
    {
        $this->actingAs($this->user)->get(route('organizer.dashboard', $this->organizer))->assertOk()
            ->assertSee('Zum Inhalt springen')->assertSee('id="main"', false)->assertSee('aria-label="Hauptmenü"', false);
        auth()->logout();
        $this->get('/login')->assertOk()->assertSee('Zum Inhalt springen')->assertSee('id="main"', false);
    }

    public function test_forms_with_drafts_and_undo_carry_their_data_attributes(): void
    {
        $event = $this->event();
        $this->actingAs($this->user)->get(route('organizer.events.create', $this->organizer))->assertOk()->assertSee('data-draft="event-neu"', false);
        $this->actingAs($this->user)->get(route('organizer.events.show', [$this->organizer, $event]))->assertOk()->assertSee('data-undo="Ticketart gelöscht"', false)->assertSee('Duplizieren');
    }
}
