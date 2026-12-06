<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pending_photos', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('url');
            $table->timestampTz('expires_at')->index();
            $table->timestampsTz();
        });
        $connection = Schema::getConnection();
        if ($connection->getDriverName() === 'pgsql') {
            $connection->statement('ALTER TABLE pending_photos ENABLE ROW LEVEL SECURITY');
            foreach (['anon', 'authenticated'] as $role) {
                if ($connection->selectOne('SELECT 1 FROM pg_roles WHERE rolname = ?', [$role])) {
                    $connection->statement('REVOKE ALL ON pending_photos FROM '.$role);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pending_photos');
    }
};
