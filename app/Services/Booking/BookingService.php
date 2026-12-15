<?php

namespace App\Services\Booking;

use App\Models\Lapangan;
use App\Models\JadwalTutup;
use App\Models\Pembayaran;
use App\Models\Reservasi;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookingService
{
    public function create(int $userId, array $data): Reservasi
    {
        return DB::transaction(function () use ($userId, $data): Reservasi {
            $lapangan = Lapangan::query()->whereKey($data['lapangan_id'])->lockForUpdate()->firstOrFail();
            if ($lapangan->status !== 'aktif') {
                throw ValidationException::withMessages(['lapangan_id' => 'Lapangan sedang tidak aktif.']);
            }

            $now = now();
            $date = Carbon::createFromFormat('Y-m-d', $data['tanggal'], config('app.timezone'))->startOfDay();
            $start = Carbon::createFromFormat('Y-m-d H:i', $date->format('Y-m-d').' '.$data['jam_mulai']);
            $end = (clone $start)->addHours((int) $data['durasi']);
            if ($date->lt($now->copy()->startOfDay())) {
                throw ValidationException::withMessages(['tanggal' => 'Tanggal bermain tidak boleh lampau.']);
            }
            if ($date->isToday() && $start->hour < $now->hour) {
                throw ValidationException::withMessages(['jam_mulai' => 'Untuk hari ini, pilih jam mulai saat ini atau setelahnya.']);
            }
            if (JadwalTutup::query()
                ->whereDate('tanggal', '>=', $start->toDateString())
                ->whereDate('tanggal', '<=', $end->toDateString())
                ->exists()) {
                throw ValidationException::withMessages(['tanggal' => 'Semua lapangan ditutup pada tanggal tersebut.']);
            }
            if ($start->hour < 7 || $start->hour > 23) {
                throw ValidationException::withMessages(['jam_mulai' => 'Waktu bermain harus dimulai antara 07:00 sampai 23:00. Durasi boleh melewati tengah malam.']);
            }

            $reservations = Reservasi::query()
                ->where('lapangan_id', $lapangan->id)
                ->whereBetween('tanggal', [$date->toDateString(), $date->copy()->addDay()->toDateString()])
                ->where(function ($query): void {
                    $query->whereIn('status', ['disetujui', 'menunggu_persetujuan'])
                        ->orWhere(fn ($pending) => $pending->where('status', 'pending_payment')->where('expires_at', '>', now()));
                })
                ->get(['tanggal', 'jam_mulai', 'jam_selesai']);
            $conflict = $reservations->contains(function (Reservasi $reservation) use ($start, $end): bool {
                $date = substr((string) $reservation->getRawOriginal('tanggal'), 0, 10);
                $existingStart = Carbon::createFromFormat('Y-m-d H:i:s', $date.' '.$reservation->jam_mulai, config('app.timezone'));
                $existingEnd = Carbon::createFromFormat('Y-m-d H:i:s', $date.' '.$reservation->jam_selesai, config('app.timezone'));
                if ($existingEnd->lte($existingStart)) {
                    $existingEnd->addDay();
                }
                return $existingStart->lt($end) && $existingEnd->gt($start);
            });

            if ($conflict) {
                throw ValidationException::withMessages(['slot' => 'Slot ini baru saja diambil pemain lain.'])->status(409);
            }

            if (preg_match('/^\d+(?:\.00)?$/D', (string) $lapangan->harga_per_jam) !== 1) {
                throw ValidationException::withMessages(['lapangan_id' => 'Harga lapangan harus menggunakan nominal rupiah bulat.']);
            }

            $total = (int) $lapangan->harga_per_jam * (int) $data['durasi'];
            $reservasi = Reservasi::create([
                'user_id' => $userId,
                'lapangan_id' => $lapangan->id,
                'tanggal' => $date,
                'jam_mulai' => $start->format('H:i:s'),
                'jam_selesai' => $end->format('H:i:s'),
                'total_harga' => $total,
                'status' => 'pending_payment',
                'expires_at' => $now->copy()->addMinutes(15),
            ]);
            $reservasi->pembayaran()->create(['amount' => $total, 'status' => 'pending']);
            return $reservasi->load(['lapangan', 'pembayaran']);
        });
    }
}
