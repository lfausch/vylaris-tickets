<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('waitlist_entries', function (Blueprint $t) {
            $t->timestamp('claim_until')->nullable();
            $t->timestamp('claimed_at')->nullable();
            $t->timestamp('expired_at')->nullable();
        });

        Schema::table('organizers', fn (Blueprint $t) => $t->timestamp('onboarding_dismissed_at')->nullable());

        Schema::create('party_guest_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('party_id')->constrained()->cascadeOnDelete();
            $t->foreignId('party_guest_id')->constrained()->cascadeOnDelete();
            $t->string('type', 24); // invited, reminded, auto_reminded, opened, responded
            $t->string('detail', 255)->nullable();
            $t->timestamp('created_at')->useCurrent();
            $t->index(['party_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('party_guest_events');
        Schema::table('organizers', fn (Blueprint $t) => $t->dropColumn('onboarding_dismissed_at'));
        Schema::table('waitlist_entries', fn (Blueprint $t) => $t->dropColumn(['claim_until', 'claimed_at', 'expired_at']));
    }
};
