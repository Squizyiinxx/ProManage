<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        $activityTable = config('activitylog.table_name', 'activity_log');

        // Composite & descending indexes matching equality-first + ORDER BY created_at DESC lookups.
        DB::statement('CREATE INDEX IF NOT EXISTS export_histories_lookup_idx ON public.export_histories (user_id, type, status, created_at DESC)');
        DB::statement("CREATE INDEX IF NOT EXISTS activity_log_created_at_idx ON public.\"{$activityTable}\" (created_at DESC)");
        DB::statement("CREATE INDEX IF NOT EXISTS activity_log_log_name_created_idx ON public.\"{$activityTable}\" (log_name, created_at DESC)");
        DB::statement("CREATE INDEX IF NOT EXISTS activity_log_subject_type_created_idx ON public.\"{$activityTable}\" (subject_type, created_at DESC)");

        // Partial indexes for active (non-soft-deleted) rows — smaller on disk and faster for default sorts/filters.
        DB::statement('CREATE INDEX IF NOT EXISTS projects_active_created_at_idx ON public.projects (created_at DESC) WHERE deleted_at IS NULL');
        DB::statement('CREATE INDEX IF NOT EXISTS projects_active_name_idx ON public.projects (name) WHERE deleted_at IS NULL');
        DB::statement('CREATE INDEX IF NOT EXISTS tasks_active_created_at_idx ON public.tasks (created_at DESC) WHERE deleted_at IS NULL');
        DB::statement("CREATE INDEX IF NOT EXISTS tasks_active_overdue_idx ON public.tasks (due_date) WHERE deleted_at IS NULL AND status <> 'completed' AND due_date IS NOT NULL");
        DB::statement('CREATE INDEX IF NOT EXISTS clients_active_created_at_idx ON public.clients (created_at DESC) WHERE deleted_at IS NULL');
        DB::statement('CREATE INDEX IF NOT EXISTS clients_active_name_idx ON public.clients (name) WHERE deleted_at IS NULL');
        DB::statement('CREATE INDEX IF NOT EXISTS users_active_created_at_idx ON public.users (created_at DESC) WHERE deleted_at IS NULL');
        DB::statement('CREATE INDEX IF NOT EXISTS users_active_name_idx ON public.users (name) WHERE deleted_at IS NULL');

        // Enable pg_trgm in the extensions schema (never public, per Supabase Security Advisor)
        // and add GIN trigram indexes to accelerate ILIKE '%keyword%' searches.
        DB::unprepared(<<<'SQL'
            DO $$
            DECLARE
                ext_schema text;
            BEGIN
                SELECT n.nspname INTO ext_schema
                FROM pg_extension e
                JOIN pg_namespace n ON n.oid = e.extnamespace
                WHERE e.extname = 'pg_trgm';

                IF ext_schema IS NULL
                    AND EXISTS (SELECT 1 FROM pg_available_extensions WHERE name = 'pg_trgm')
                    AND EXISTS (SELECT 1 FROM pg_namespace WHERE nspname = 'extensions')
                THEN
                    CREATE EXTENSION IF NOT EXISTS pg_trgm SCHEMA extensions;
                    ext_schema := 'extensions';
                END IF;

                IF ext_schema IS NOT NULL THEN
                    EXECUTE format('CREATE INDEX IF NOT EXISTS projects_name_trgm_idx ON public.projects USING gin (name %I.gin_trgm_ops)', ext_schema);
                    EXECUTE format('CREATE INDEX IF NOT EXISTS tasks_title_trgm_idx ON public.tasks USING gin (title %I.gin_trgm_ops)', ext_schema);
                    EXECUTE format('CREATE INDEX IF NOT EXISTS clients_name_trgm_idx ON public.clients USING gin (name %I.gin_trgm_ops)', ext_schema);
                    EXECUTE format('CREATE INDEX IF NOT EXISTS clients_email_trgm_idx ON public.clients USING gin (email %I.gin_trgm_ops)', ext_schema);
                    EXECUTE format('CREATE INDEX IF NOT EXISTS users_name_trgm_idx ON public.users USING gin (name %I.gin_trgm_ops)', ext_schema);
                    EXECUTE format('CREATE INDEX IF NOT EXISTS users_email_trgm_idx ON public.users USING gin (email %I.gin_trgm_ops)', ext_schema);
                END IF;
            END
            $$;
        SQL);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        $indexes = [
            'export_histories_lookup_idx',
            'activity_log_created_at_idx',
            'activity_log_log_name_created_idx',
            'activity_log_subject_type_created_idx',
            'projects_active_created_at_idx',
            'projects_active_name_idx',
            'tasks_active_created_at_idx',
            'tasks_active_overdue_idx',
            'clients_active_created_at_idx',
            'clients_active_name_idx',
            'users_active_created_at_idx',
            'users_active_name_idx',
            'projects_name_trgm_idx',
            'tasks_title_trgm_idx',
            'clients_name_trgm_idx',
            'clients_email_trgm_idx',
            'users_name_trgm_idx',
            'users_email_trgm_idx',
        ];

        foreach ($indexes as $index) {
            DB::statement("DROP INDEX IF EXISTS public.\"{$index}\"");
        }
    }
};
