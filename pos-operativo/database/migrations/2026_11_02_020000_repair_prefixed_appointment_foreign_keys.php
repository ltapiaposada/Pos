<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // No se toca ningún dato: solo se corrigen las referencias de la
        // nueva tabla de citas a las tablas con el prefijo de este proyecto.
        if (DB::getDriverName() !== 'mysql' || ! Schema::hasTable('appointments')) {
            return;
        }

        $prefix = DB::getTablePrefix();
        $table = $prefix.'appointments';
        $foreignKeys = DB::select(
            'SELECT constraint_name FROM information_schema.key_column_usage
             WHERE table_schema = DATABASE()
               AND table_name = ?
               AND column_name IN (?, ?, ?, ?, ?)
               AND referenced_table_name IS NOT NULL',
            [$table, 'branch_id', 'customer_id', 'product_id', 'sale_id', 'created_by_user_id'],
        );

        foreach ($foreignKeys as $foreignKey) {
            $constraint = (string) array_values((array) $foreignKey)[0];
            DB::statement('ALTER TABLE '.$table.' DROP FOREIGN KEY '.$constraint);
        }

        $references = [
            'branch_id' => ['branches', 'SET NULL'],
            'customer_id' => ['customers', 'CASCADE'],
            'product_id' => ['products', 'RESTRICT'],
            'sale_id' => ['sales', 'SET NULL'],
            'created_by_user_id' => ['users', 'SET NULL'],
        ];

        foreach ($references as $column => [$referencedTable, $onDelete]) {
            $constraint = $prefix.'appointments_'.$column.'_foreign';
            $target = $prefix.$referencedTable;
            DB::statement(
                'ALTER TABLE '.$table.' ADD CONSTRAINT '.$constraint.' FOREIGN KEY ('.$column.') '.
                'REFERENCES '.$target.' (id) ON DELETE '.$onDelete
            );
        }
    }

    public function down(): void
    {
        // Restaurar las referencias a tablas antiguas podría romper datos.
    }
};
