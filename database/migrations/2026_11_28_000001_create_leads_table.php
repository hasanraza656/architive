<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One row per successful website inquiry (lead_id = the request number, e.g. ARC-1017). Additive: nothing existing is changed.
 * Basic campaign attribution (utm_*, landing page, referrer) is always kept; advertising identifiers (gclid, gbraid, wbraid, fbclid, fbc, fbp,
 * oppref) are filled only when the visitor allowed ad measurement (ads_consent). The Google Sheets CRM owns qualification, follow-up and revenue:
 * the status fields here are only the starting values.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('leads')) {
            return;
        }
        Schema::create('leads', function (Blueprint $table) {
            $table->id();
            $table->string('lead_id', 40)->unique();            // request number: the unique record key everywhere (site, ad platforms, sheet)
            $table->unsignedBigInteger('order_id')->nullable()->index();
            $table->dateTime('submitted_at')->index();
            $table->string('form_type', 20);                    // quote | free_trial | contact
            $table->string('service', 40)->nullable();          // form key: cad, bim, scan-bim, visualization, outsourcing, unsure, permit-revisions
            $table->string('service_type', 40)->nullable();     // cad_drafting | bim_revit | scan_to_bim | architectural_visualization | other
            $table->string('form_id', 60)->nullable();
            $table->string('name', 160)->nullable();
            $table->string('company', 160)->nullable();
            $table->string('email', 190)->nullable();
            $table->string('phone', 60)->nullable();
            $table->string('country', 80)->nullable();
            $table->text('project_description')->nullable();
            // basic campaign attribution
            $table->string('utm_source', 150)->nullable();
            $table->string('utm_medium', 150)->nullable();
            $table->string('utm_campaign', 150)->nullable();
            $table->string('utm_content', 150)->nullable();
            $table->string('utm_term', 150)->nullable();
            $table->string('landing_page', 255)->nullable();
            $table->string('referrer', 255)->nullable();
            $table->text('first_touch')->nullable();             // JSON: first visit
            $table->text('latest_touch')->nullable();            // JSON: latest tagged (non-direct) visit
            // advertising identifiers (only with ad consent)
            $table->string('gclid', 255)->nullable();
            $table->string('gbraid', 255)->nullable();
            $table->string('wbraid', 255)->nullable();
            $table->string('fbclid', 255)->nullable();
            $table->string('fbc', 255)->nullable();
            $table->string('fbp', 255)->nullable();
            $table->string('oppref', 255)->nullable();
            $table->boolean('ads_consent')->default(false);
            // CRM starting values (the sheet owns them afterwards)
            $table->string('lead_status', 30)->default('New');
            $table->string('lead_quality', 30)->default('Unreviewed');
            $table->string('record_type', 10)->default('Genuine')->index();   // Genuine | Test
            $table->string('offline_sync_status', 20)->default('Not Ready');
            // Google Sheets synchronisation
            $table->string('sheet_status', 12)->default('pending')->index();  // pending | synced | failed
            $table->unsignedSmallInteger('sheet_attempts')->default(0);
            $table->dateTime('sheet_next_attempt_at')->nullable();
            $table->dateTime('sheet_synced_at')->nullable();
            $table->string('sheet_error', 300)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leads');
    }
};
