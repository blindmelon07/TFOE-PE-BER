<?php

use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Add the meetings.manage permission and give it to secretaries, so existing installs need no manual seeding.
     */
    public function up(): void
    {
        (new RolesAndPermissionsSeeder)->run();
    }

    /**
     * Permissions are left in place; rerunning the seeder restores the previous set if needed.
     */
    public function down(): void {}
};
