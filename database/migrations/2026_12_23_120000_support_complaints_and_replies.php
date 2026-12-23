<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('support_options', function (Blueprint $table): void {
            $table->boolean('requires_booking')->default(false)->after('is_other');
        });

        DB::table('support_options')
            ->where('field', 'topic')
            ->where('label', 'شكوى على صالون')
            ->update(['requires_booking' => true]);

        Schema::table('support_tickets', function (Blueprint $table): void {
            $table->foreignId('booking_id')
                ->nullable()
                ->after('user_id')
                ->constrained()
                ->nullOnDelete();
            $table->string('salon_label')->nullable()->after('related_custom');
            $table->string('service_label')->nullable()->after('salon_label');
        });

        Schema::create('support_ticket_replies', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('support_ticket_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('is_staff')->default(false);
            $table->text('body');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('support_ticket_replies');

        Schema::table('support_tickets', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('booking_id');
            $table->dropColumn(['salon_label', 'service_label']);
        });

        Schema::table('support_options', function (Blueprint $table): void {
            $table->dropColumn('requires_booking');
        });
    }
};