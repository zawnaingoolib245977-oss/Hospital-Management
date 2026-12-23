<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('website_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('website_name', 150)->default('ZENVORA');
            $table->string('tagline')->nullable();
            $table->string('logo_path')->nullable();
            $table->string('favicon_path')->nullable();
            $table->text('contact_address')->nullable();
            $table->string('contact_phone', 50)->nullable();
            $table->string('contact_email')->nullable();
            $table->json('social_links')->nullable();
            $table->json('opening_hours')->nullable();
            $table->text('receipt_footer_text')->nullable();
            $table->timestamps();
        });

        Schema::table('payments', function (Blueprint $table): void {
            $table->json('receipt_branding_snapshot')->nullable()->after('notes');
        });

        if (Schema::hasTable('roles') && Schema::hasTable('permissions') && Schema::hasTable('role_has_permissions')) {
            $permissionId = DB::table('permissions')->where('name', 'website-settings.manage')->where('guard_name', 'web')->value('id');
            if (! $permissionId) {
                $permissionId = DB::table('permissions')->insertGetId([
                    'name' => 'website-settings.manage', 'guard_name' => 'web', 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
            $adminRoleId = DB::table('roles')->where('name', 'Hospital Admin')->where('guard_name', 'web')->value('id');
            if ($adminRoleId) {
                DB::table('role_has_permissions')->insertOrIgnore([
                    'permission_id' => $permissionId, 'role_id' => $adminRoleId,
                ]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('permissions')) {
            $permissionId = DB::table('permissions')->where('name', 'website-settings.manage')->where('guard_name', 'web')->value('id');
            if ($permissionId && Schema::hasTable('role_has_permissions')) {
                DB::table('role_has_permissions')->where('permission_id', $permissionId)->delete();
            }
            DB::table('permissions')->where('name', 'website-settings.manage')->where('guard_name', 'web')->delete();
        }
        Schema::table('payments', fn (Blueprint $table) => $table->dropColumn('receipt_branding_snapshot'));
        Schema::dropIfExists('website_settings');
    }
};
