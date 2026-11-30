<?php

use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Add the announcements.manage permission and give it to secretaries and presidents.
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
