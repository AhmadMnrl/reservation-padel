<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('jadwal_tutup_global', function (Blueprint $table): void {
            $table->id();
            $table->date('tanggal')->unique();
            $table->string('catatan', 255)->nullable();
            $table->timestamps();
        });

        $closuresByDate = [];
        foreach (DB::table('jadwal_tutup')->orderBy('id')->get() as $closure) {
            $date = substr((string) $closure->tanggal, 0, 10);
            if (! isset($closuresByDate[$date])) {
                $closuresByDate[$date] = [
                    'tanggal' => $date,
                    'catatan' => $closure->catatan,
                    'created_at' => $closure->created_at,
                    'updated_at' => $closure->updated_at,
                ];
            } elseif (! $closuresByDate[$date]['catatan'] && $closure->catatan) {
                $closuresByDate[$date]['catatan'] = $closure->catatan;
            }
        }

        if ($closuresByDate) {
            DB::table('jadwal_tutup_global')->insert(array_values($closuresByDate));
        }

        Schema::drop('jadwal_tutup');
        Schema::rename('jadwal_tutup_global', 'jadwal_tutup');
    }

    public function down(): void
    {
        Schema::create('jadwal_tutup_perlapangan', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('lapangan_id')->constrained('lapangan')->cascadeOnDelete();
            $table->date('tanggal');
            $table->string('catatan', 255)->nullable();
            $table->timestamps();
            $table->unique(['lapangan_id', 'tanggal']);
            $table->index('tanggal');
        });

        $closures = DB::table('jadwal_tutup')->get();
        $courtIds = DB::table('lapangan')->pluck('id');
        foreach ($closures as $closure) {
            $rows = $courtIds->map(fn ($courtId) => [
                'lapangan_id' => $courtId,
                'tanggal' => substr((string) $closure->tanggal, 0, 10),
                'catatan' => $closure->catatan,
                'created_at' => $closure->created_at,
                'updated_at' => $closure->updated_at,
            ])->all();

            if ($rows) {
                DB::table('jadwal_tutup_perlapangan')->insert($rows);
            }
        }

        Schema::drop('jadwal_tutup');
        Schema::rename('jadwal_tutup_perlapangan', 'jadwal_tutup');
    }
};
