<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->boolean('is_admin')->default(false));
        Schema::create('vehicles', function (Blueprint $t) {
            $t->id();
            $t->string('type');
            $t->string('make');
            $t->string('model');
            $t->string('plate')->unique();
            $t->string('route');
            $t->string('status');
            $t->timestamps();
        });
        Schema::create('screens', function (Blueprint $t) {
            $t->id();
            $t->foreignId('vehicle_id')->constrained()->restrictOnDelete();
            $t->string('code')->unique();
            $t->string('token_hash')->nullable();
            $t->string('status')->default('offline');
            $t->timestamp('last_seen')->nullable();
            $t->timestamps();
        });
        Schema::create('campaigns', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained();
            $t->string('name');
            $t->text('description');
            $t->string('image');
            $t->date('starts_on');
            $t->date('ends_on');
            $t->string('transport');
            $t->string('status');
            $t->json('days');
            $t->string('from_time');
            $t->string('to_time');
            $t->timestamps();
        });
        Schema::create('campaign_screen', function (Blueprint $t) {
            $t->foreignId('campaign_id')->constrained()->cascadeOnDelete();
            $t->foreignId('screen_id')->constrained()->cascadeOnDelete();
            $t->primary(['campaign_id', 'screen_id']);
        });
        Schema::create('impressions', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('campaign_id');
            $t->unsignedBigInteger('screen_id');
            $t->unsignedBigInteger('user_id');
            $t->string('campaign_name');
            $t->string('transport');
            $t->uuid('receipt')->unique();
            $t->timestamp('shown_at')->index();
            $t->boolean('demo')->default(false);
        });
        Schema::create('events', function (Blueprint $t) {
            $t->id();
            $t->string('message');
            $t->string('level')->default('info');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['events', 'impressions', 'campaign_screen', 'campaigns', 'screens', 'vehicles'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('is_admin'));
    }
};