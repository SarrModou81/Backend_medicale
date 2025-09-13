<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('medecins', function (Blueprint $table) {
            // Ajouter des colonnes si elles n'existent pas déjà
            if (!Schema::hasColumn('medecins', 'valide_par_admin')) {
                $table->boolean('valide_par_admin')->default(false)->after('disponible');
            }

            if (!Schema::hasColumn('medecins', 'date_validation')) {
                $table->timestamp('date_validation')->nullable()->after('valide_par_admin');
            }

            if (!Schema::hasColumn('medecins', 'notes_admin')) {
                $table->text('notes_admin')->nullable()->after('date_validation');
            }

            // Améliorer les index
            $table->index(['disponible', 'valide_par_admin']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('medecins', function (Blueprint $table) {
            $table->dropIndex(['disponible', 'valide_par_admin']);
            $table->dropColumn(['valide_par_admin', 'date_validation', 'notes_admin']);
        });
    }
};
