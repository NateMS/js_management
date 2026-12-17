<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->allowStatuses(['signed_up', 'registered', 'attended', 'cancelled', 'waiting_list']);

        Schema::table('course_user', function (Blueprint $table) {
            $table->dateTime('waiting_list_at')->nullable()->after('cancelled_at');
        });
    }

    public function down(): void
    {
        $this->allowStatuses(['signed_up', 'registered', 'attended', 'cancelled']);

        Schema::table('course_user', function (Blueprint $table) {
            $table->dropColumn('waiting_list_at');
        });
    }

    /**
     * On Postgres Laravel's enum is a check constraint on a text column,
     * which ->change() cannot rewrite: the constraint is replaced. On MySQL
     * and MariaDB, where this migration first ran, the enum is the column's
     * type.
     */
    private function allowStatuses(array $statuses): void
    {
        if (DB::getDriverName() === 'pgsql') {
            $list = implode(', ', array_map(fn ($status) => DB::getPdo()->quote($status), $statuses));
            DB::statement('alter table course_user drop constraint course_user_status_check');
            DB::statement("alter table course_user add constraint course_user_status_check check (status in ($list))");

            return;
        }

        Schema::table('course_user', function (Blueprint $table) use ($statuses) {
            $table->enum('status', $statuses)->default('signed_up')->change();
        });
    }
};
