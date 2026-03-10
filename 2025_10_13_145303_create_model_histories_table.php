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
        Schema::create('model_has_histories', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('event')->comment('Type d\'événement : created, updated, deleted, restored');
            $table->string('model_type')->comment('Classe du modèle lié');
            $table->string('model_id')->comment('UUID ou ID du modèle lié');
            $table->json('old_values')->nullable()->comment('Valeurs avant modification (pour update/delete)');
            $table->json('new_values')->nullable()->comment('Valeurs après modification (pour update/restore)');
            $table->string('ip_address', 45)->nullable()->comment('Adresse ip de l\'utilisateur ayant effectué l\'action');
            $table->string('created_by_name')->nullable()->comment('Nom de l\'utilisateur ayant effectué l\'action');
            $table->unsignedBigInteger('created_by_id')->nullable()->comment('ID de l\'utilisateur ayant effectué l\'action');
            $table->timestamp('created_at')->useCurrent()->comment('Date de création de l\'historique');

            $table->index(['model_type', 'model_id'])->comment('Index pour les requêtes fréquentes');

            $table->comment('Table des historiques de changements pour chaque modèle');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('model_has_histories');
    }
};
