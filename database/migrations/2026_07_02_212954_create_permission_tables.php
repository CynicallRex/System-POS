<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $tableNames  = config('permission.table_names');
        $columnNames = config('permission.column_names');
        $pivotRole   = $columnNames['role_pivot_key'] ?? 'role_id';
        $pivotPerm   = $columnNames['permission_pivot_key'] ?? 'permission_id';

        throw_if(empty($tableNames), Exception::class,
            'Error: config/permission.php not loaded. Run [php artisan config:clear] and try again.'
        );

        // ── 1. permissions ────────────────────────────────────────
        Schema::create($tableNames['permissions'], function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('name');
            $table->string('guard_name');
            $table->timestamps();
            $table->unique(['name', 'guard_name']);
        });

        // ── 2. roles — YA EXISTE, solo agregamos guard_name ───────
        // guard_name ya fue agregado en la migración anterior que falló
        // así que verificamos antes de intentar agregarlo de nuevo
        if (!Schema::hasColumn('roles', 'guard_name')) {
            Schema::table('roles', function (Blueprint $table) {
                $table->string('guard_name')->default('web')->after('nombre');
            });
        }

        DB::table('roles')->update(['guard_name' => 'web']);

        // ── 3. model_has_permissions ──────────────────────────────
        Schema::create($tableNames['model_has_permissions'], function (Blueprint $table) use ($tableNames, $columnNames, $pivotPerm) {
            $table->unsignedBigInteger($pivotPerm);
            $table->string('model_type');
            $table->unsignedBigInteger($columnNames['model_morph_key']);
            $table->index(
                [$columnNames['model_morph_key'], 'model_type'],
                'model_has_permissions_model_id_model_type_index'
            );
            $table->foreign($pivotPerm)
                ->references('id')
                ->on($tableNames['permissions'])
                ->onDelete('cascade');
            $table->primary(
                [$pivotPerm, $columnNames['model_morph_key'], 'model_type'],
                'model_has_permissions_permission_model_type_primary'
            );
        });

        // ── 4. model_has_roles ────────────────────────────────────
        // IMPORTANTE: roles.id es int(11), NO bigint unsigned
        // Por eso usamos unsignedInteger aquí para que la FK sea compatible
        Schema::create($tableNames['model_has_roles'], function (Blueprint $table) use ($tableNames, $columnNames, $pivotRole) {
            $table->unsignedInteger($pivotRole);   // ← int, no bigint
            $table->string('model_type');
            $table->unsignedBigInteger($columnNames['model_morph_key']);
            $table->index(
                [$columnNames['model_morph_key'], 'model_type'],
                'model_has_roles_model_id_model_type_index'
            );
            $table->foreign($pivotRole)
                ->references('id')
                ->on($tableNames['roles'])
                ->onDelete('cascade');
            $table->primary(
                [$pivotRole, $columnNames['model_morph_key'], 'model_type'],
                'model_has_roles_role_model_type_primary'
            );
        });

        // ── 5. role_has_permissions ───────────────────────────────
        Schema::create($tableNames['role_has_permissions'], function (Blueprint $table) use ($tableNames, $pivotRole, $pivotPerm) {
            $table->unsignedBigInteger($pivotPerm);
            $table->unsignedInteger($pivotRole);   // ← int, no bigint
            $table->foreign($pivotPerm)
                ->references('id')
                ->on($tableNames['permissions'])
                ->onDelete('cascade');
            $table->foreign($pivotRole)
                ->references('id')
                ->on($tableNames['roles'])
                ->onDelete('cascade');
            $table->primary(
                [$pivotPerm, $pivotRole],
                'role_has_permissions_permission_id_role_id_primary'
            );
        });

        // ── 6. Migrar datos de usuarios_roles → model_has_roles ───
        $modelType  = 'App\\Models\\User';
        $existentes = DB::table('usuarios_roles')->get();

        foreach ($existentes as $ur) {
            DB::table('model_has_roles')->insertOrIgnore([
                'role_id'    => $ur->rol_id,
                'model_type' => $modelType,
                'model_id'   => $ur->usuario_id,
            ]);
        }

        app('cache')
            ->store(config('permission.cache.store') != 'default'
                ? config('permission.cache.store') : null)
            ->forget(config('permission.cache.key'));
    }

    public function down(): void
    {
        $tableNames = config('permission.table_names');

        Schema::dropIfExists($tableNames['role_has_permissions']);
        Schema::dropIfExists($tableNames['model_has_roles']);
        Schema::dropIfExists($tableNames['model_has_permissions']);
        Schema::dropIfExists($tableNames['permissions']);

        if (Schema::hasColumn('roles', 'guard_name')) {
            Schema::table('roles', function (Blueprint $table) {
                $table->dropColumn('guard_name');
            });
        }
    }
};