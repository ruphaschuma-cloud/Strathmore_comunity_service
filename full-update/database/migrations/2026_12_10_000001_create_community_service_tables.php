<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->boolean('suspended')->default(false));

        Schema::create('user_roles', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('role', 30); // volunteer, staff, admin, payment_reviewer
            $t->unique(['user_id', 'role']);
        });

        Schema::create('membership_periods', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->date('start_date');
            $t->date('end_date');
            $t->decimal('fee', 10, 2);
            $t->string('currency', 3)->default('KES');
            $t->timestamps();
        });

        Schema::create('memberships', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->foreignId('period_id')->constrained('membership_periods')->restrictOnDelete();
            $t->string('status', 12)->default('pending'); // pending, active, rejected
            $t->timestamps();
            $t->unique(['user_id', 'period_id']); // one membership per user per period
        });

        Schema::create('payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('membership_id')->unique()->constrained()->restrictOnDelete();
            $t->decimal('amount', 10, 2);
            $t->string('currency', 3)->default('KES');
            $t->string('reference', 60)->unique(); // one reference funds one renewal only
            $t->string('evidence_path')->nullable();
            $t->string('status', 12)->default('pending'); // pending, approved, rejected
            $t->string('reason', 300)->nullable();
            $t->foreignId('reviewer_id')->nullable()->constrained('users')->restrictOnDelete();
            $t->timestamp('reviewed_at')->nullable();
            $t->timestamps();
        });

        Schema::create('partners', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('contact_person')->nullable();
            $t->string('contact_details')->nullable();
            $t->timestamps();
        });

        Schema::create('activities', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->text('purpose');
            $t->string('category', 60)->nullable();
            $t->foreignId('partner_id')->nullable()->constrained()->restrictOnDelete();
            $t->string('location');
            $t->dateTime('start_at');
            $t->dateTime('end_at');
            $t->dateTime('registration_opens')->nullable();
            $t->dateTime('registration_deadline')->nullable();
            $t->unsignedInteger('capacity');
            $t->string('eligibility')->nullable();
            $t->text('requirements')->nullable();   // public: clothing, equipment, transport
            $t->text('staff_notes')->nullable();    // never public
            $t->string('effort_level', 10)->default('moderate');
            $t->string('status', 12)->default('draft'); // draft, published, closed, completed, archived, cancelled
            $t->string('cancel_reason', 300)->nullable();
            $t->boolean('featured')->default(false);
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('leaderships', function (Blueprint $t) { // kept apart so history is never rewritten
            $t->id();
            $t->foreignId('activity_id')->constrained()->restrictOnDelete();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->string('role', 60)->default('Leader');
            $t->timestamps();
            $t->unique(['activity_id', 'user_id']);
        });

        Schema::create('registrations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('activity_id')->constrained()->restrictOnDelete();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->string('status', 12)->default('registered'); // registered, cancelled
            $t->foreignId('allocated_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->unique(['activity_id', 'user_id']);
        });

        Schema::create('participations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('registration_id')->unique()->constrained()->restrictOnDelete();
            $t->string('attendance', 10); // attended, absent, excused
            $t->dateTime('actual_start')->nullable();
            $t->dateTime('actual_end')->nullable();
            $t->unsignedInteger('break_minutes')->default(0);
            $t->text('tasks')->nullable();
            $t->string('effort_level', 10)->default('moderate');
            $t->string('review_state', 10)->default('submitted'); // submitted, approved, rejected
            $t->foreignId('submitted_by')->nullable()->constrained('users')->restrictOnDelete();
            $t->foreignId('reviewer_id')->nullable()->constrained('users')->restrictOnDelete();
            $t->timestamp('reviewed_at')->nullable();
            $t->string('review_note', 300)->nullable();
            $t->timestamps();
        });

        Schema::create('volunteer_of_week', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->text('text');
            $t->boolean('consent'); // volunteer agreed to public name and text
            $t->date('start_date');
            $t->date('end_date');
            $t->foreignId('published_by')->constrained('users')->restrictOnDelete();
            $t->timestamps();
        });

        Schema::create('notices', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('message', 300);
            $t->boolean('read')->default(false);
            $t->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('action', 80);
            $t->string('target', 120);
            $t->string('reason', 300)->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['audit_logs', 'notices', 'volunteer_of_week', 'participations', 'registrations', 'leaderships',
                  'activities', 'partners', 'payments', 'memberships', 'membership_periods', 'user_roles'] as $t) {
            Schema::dropIfExists($t);
        }
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('suspended'));
    }
};
