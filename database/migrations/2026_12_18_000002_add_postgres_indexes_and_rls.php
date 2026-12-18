<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Foreign key and polymorphic lookup indexes (PostgreSQL does not auto-index FKs)
        Schema::table('projects', function (Blueprint $table) {
            $table->index('client_id');
            $table->index('manager_id');
            $table->index('status');
        });

        Schema::table('tasks', function (Blueprint $table) {
            $table->index('project_id');
            $table->index('assigned_to');
            $table->index('created_by');
            $table->index(['status', 'due_date']);
        });

        Schema::table('export_histories', function (Blueprint $table) {
            $table->index('user_id');
        });

        Schema::table(config('activitylog.table_name', 'activity_log'), function (Blueprint $table) {
            $table->index(['subject_type', 'subject_id'], 'activity_log_subject_index');
            $table->index(['causer_type', 'causer_id'], 'activity_log_causer_index');
        });

        // Enable RLS on all public schema tables in PostgreSQL/Supabase.
        // Laravel connects as the database owner role (bypassrls), while the Supabase
        // Data API (anon/authenticated) remains locked down with zero exposed tables.
        if (DB::getDriverName() === 'pgsql') {
            $tables = [
                'users',
                'password_reset_tokens',
                'sessions',
                'cache',
                'cache_locks',
                'jobs',
                'job_batches',
                'failed_jobs',
                'clients',
                'projects',
                'tasks',
                'permissions',
                'roles',
                'model_has_permissions',
                'model_has_roles',
                'role_has_permissions',
                config('activitylog.table_name', 'activity_log'),
                'export_histories',
                'migrations',
            ];

            foreach ($tables as $table) {
                if (Schema::hasTable($table)) {
                    DB::statement("ALTER TABLE public.\"{$table}\" ENABLE ROW LEVEL SECURITY");
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            $tables = [
                'users',
                'password_reset_tokens',
                'sessions',
                'cache',
                'cache_locks',
                'jobs',
                'job_batches',
                'failed_jobs',
                'clients',
                'projects',
                'tasks',
                'permissions',
                'roles',
                'model_has_permissions',
                'model_has_roles',
                'role_has_permissions',
                config('activitylog.table_name', 'activity_log'),
                'export_histories',
                'migrations',
            ];

            foreach ($tables as $table) {
                if (Schema::hasTable($table)) {
                    DB::statement("ALTER TABLE public.\"{$table}\" DISABLE ROW LEVEL SECURITY");
                }
            }
        }

        Schema::table('projects', function (Blueprint $table) {
            $table->dropIndex(['client_id']);
            $table->dropIndex(['manager_id']);
            $table->dropIndex(['status']);
        });

        Schema::table('tasks', function (Blueprint $table) {
            $table->dropIndex(['project_id']);
            $table->dropIndex(['assigned_to']);
            $table->dropIndex(['created_by']);
            $table->dropIndex(['status', 'due_date']);
        });

        Schema::table('export_histories', function (Blueprint $table) {
            $table->dropIndex(['user_id']);
        });

        Schema::table(config('activitylog.table_name', 'activity_log'), function (Blueprint $table) {
            $table->dropIndex('activity_log_subject_index');
            $table->dropIndex('activity_log_causer_index');
        });
    }
};
