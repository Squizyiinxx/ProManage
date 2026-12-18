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

        // Supabase's built-in ensure_rls event trigger function must stay SECURITY DEFINER
        // so it can enable RLS on newly created tables, but PUBLIC/anon/authenticated
        // must not hold EXECUTE (which exposes it in Security Advisor / PostgREST RPC checks).
        DB::unprepared(<<<'SQL'
            DO $$
            BEGIN
                IF to_regprocedure('public.rls_auto_enable()') IS NOT NULL THEN
                    REVOKE EXECUTE ON FUNCTION public.rls_auto_enable() FROM PUBLIC;

                    IF EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'anon') THEN
                        REVOKE EXECUTE ON FUNCTION public.rls_auto_enable() FROM anon;
                    END IF;

                    IF EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'authenticated') THEN
                        REVOKE EXECUTE ON FUNCTION public.rls_auto_enable() FROM authenticated;
                    END IF;

                    NOTIFY pgrst, 'reload schema';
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
        // Intentionally left as a no-op: do not re-grant public EXECUTE on a SECURITY DEFINER function.
    }
};
