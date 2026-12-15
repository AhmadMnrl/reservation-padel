<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\ReservationStatusMail;
use App\Models\Lapangan;
use App\Models\JadwalTutup;
use App\Models\Reservasi;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AdminController extends Controller
{
    public function dashboard(): Response
    {
        return Inertia::render('Admin/Dashboard', [
            'stats' => [
                'courts' => Lapangan::count(),
                'reservations' => Reservasi::count(),
                'pending' => Reservasi::where('status', 'pending_payment')->count(),
                'awaiting_approval' => Reservasi::where('status', 'menunggu_persetujuan')->count(),
                'approved' => Reservasi::where('status', 'disetujui')->count(),
                'revenue' => Reservasi::whereHas('pembayaran', fn ($query) => $query->where('status', 'paid'))->sum('total_harga'),
            ],
            'recent' => Reservasi::with(['user', 'lapangan', 'pembayaran'])->latest()->limit(8)->get(),
        ]);
    }

    public function courts(): Response
    {
        return Inertia::render('Admin/Courts', ['courts' => Lapangan::latest()->get()]);
    }

    public function storeCourt(Request $request): RedirectResponse
    {
        Lapangan::create($this->validateCourt($request));

        return back()->with('success', 'Lapangan ditambahkan.');
    }

    public function updateCourt(Request $request, Lapangan $lapangan): RedirectResponse
    {
        $lapangan->update($this->validateCourt($request, $lapangan));

        return back()->with('success', 'Lapangan diperbarui.');
    }

    private function validateCourt(Request $request, ?Lapangan $lapangan = null): array
    {
        $uniqueName = Rule::unique('lapangan', 'nama');
        if ($lapangan) {
            $uniqueName->ignore($lapangan->id);
        }

        return $request->validate([
            'nama' => ['bail', 'required', 'string', 'max:120', $uniqueName],
            'harga_per_jam' => ['bail', 'required', 'integer', 'min:0', 'max:9999999999'],
            'status' => ['required', Rule::in(['aktif', 'nonaktif'])],
        ], [
            'nama.required' => 'Nama lapangan wajib diisi.',
            'nama.max' => 'Nama lapangan maksimal 120 karakter.',
            'nama.unique' => 'Nama lapangan tersebut sudah digunakan.',
            'harga_per_jam.required' => 'Harga per jam wajib diisi.',
            'harga_per_jam.integer' => 'Harga harus berupa nominal rupiah bulat.',
            'harga_per_jam.min' => 'Harga tidak boleh kurang dari Rp 0.',
            'harga_per_jam.max' => 'Harga per jam melebihi batas yang didukung sistem.',
            'status.required' => 'Status lapangan wajib dipilih.',
            'status.in' => 'Status lapangan tidak valid.',
        ], [
            'nama' => 'nama lapangan',
            'harga_per_jam' => 'harga per jam',
            'status' => 'status lapangan',
        ]);
    }

    public function approveReservation(Reservasi $reservasi): RedirectResponse
    {
        $approvedReservation = DB::transaction(function () use ($reservasi): ?Reservasi {
            $lockedReservation = Reservasi::query()
                ->whereKey($reservasi->id)
                ->lockForUpdate()
                ->firstOrFail();
            $payment = $lockedReservation->pembayaran()->lockForUpdate()->first();

            if ($lockedReservation->status !== 'menunggu_persetujuan' || $payment?->status !== 'paid') {
                return null;
            }

            $lockedReservation->update(['status' => 'disetujui']);

            return $lockedReservation->fresh(['user', 'lapangan', 'pembayaran']);
        });

        if (! $approvedReservation) {
            return back()->with('error', 'Reservasi belum dapat disetujui. Pastikan pembayaran sudah terverifikasi.');
        }

        Mail::to($approvedReservation->user)
            ->queue(new ReservationStatusMail($approvedReservation, 'disetujui'));

        return back()->with('success', 'Reservasi disetujui.');
    }

    public function destroyCourt(Lapangan $lapangan): RedirectResponse
    {
        $result = DB::transaction(function () use ($lapangan): string {
            $lockedCourt = Lapangan::query()->whereKey($lapangan->id)->lockForUpdate()->first();

            if (! $lockedCourt) {
                return 'missing';
            }

            if ($lockedCourt->reservasis()->exists()) {
                return 'has_reservations';
            }

            $lockedCourt->delete();

            return 'deleted';
        });

        if ($result === 'has_reservations') {
            return back()->with('error', 'Lapangan tidak dapat dihapus karena sudah memiliki riwayat reservasi.');
        }

        if ($result === 'missing') {
            return back()->with('error', 'Lapangan sudah tidak tersedia. Muat ulang daftar lapangan.');
        }

        return back()->with('success', 'Lapangan dihapus.');
    }

    public function reservations(): Response
    {
        return Inertia::render('Admin/Reservations', ['reservations' => Reservasi::with(['user', 'lapangan', 'pembayaran'])->latest()->get()]);
    }

    public function schedules(): Response
    {
        $closures = JadwalTutup::whereDate('tanggal', '>=', today())->orderBy('tanggal')->get();
        $closures->each(function (JadwalTutup $closure): void {
            $date = Carbon::parse($closure->tanggal, config('app.timezone'));
            $closure->setRelation('conflicts', $this->activeReservationsForDate($date)->get());
        });

        return Inertia::render('Admin/Schedules', [
            'closures' => $closures,
            'today' => today()->toDateString(),
        ]);
    }

    public function closeSchedule(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'tanggal' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:today',
                'unique:jadwal_tutup,tanggal',
            ],
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($data): void {
            Lapangan::query()->orderBy('id')->lockForUpdate()->get();
            $date = Carbon::createFromFormat('Y-m-d', $data['tanggal'], config('app.timezone'));
            $conflicts = $this->activeReservationsForDate($date)->get();

            if ($conflicts->isNotEmpty()) {
                $examples = $conflicts->take(3)->map(fn (Reservasi $reservation): string => sprintf(
                    '#%d %s - %s, %s %s-%s',
                    $reservation->id,
                    $reservation->user?->nama ?? 'Pemain',
                    $reservation->lapangan?->nama ?? 'Lapangan',
                    Carbon::parse($reservation->tanggal, config('app.timezone'))->format('d/m/Y'),
                    substr((string) $reservation->jam_mulai, 0, 5),
                    substr((string) $reservation->jam_selesai, 0, 5),
                ));
                $remainingCount = $conflicts->count() - $examples->count();
                $reservationList = $examples->implode('; ').($remainingCount > 0 ? "; dan {$remainingCount} lainnya" : '');

                throw \Illuminate\Validation\ValidationException::withMessages([
                    'tanggal' => "Jadwal belum bisa ditutup karena masih ada reservasi aktif: {$reservationList}. Reservasi yang sudah ada tidak dibatalkan otomatis; hubungi pemain untuk penyelesaian sebelum menutup tanggal.",
                ]);
            }

            JadwalTutup::create($data);
        });

        return back()->with('success', 'Jadwal lapangan berhasil ditutup.');
    }

    public function openSchedule(JadwalTutup $jadwalTutup): RedirectResponse
    {
        $jadwalTutup->delete();

        return back()->with('success', 'Jadwal lapangan kembali dibuka.');
    }

    private function activeReservationsForDate(Carbon $date): \Illuminate\Database\Eloquent\Builder
    {
        return Reservasi::query()
            ->with(['user', 'lapangan'])
            ->where(fn ($query) => $query
                ->whereDate('tanggal', $date)
                ->orWhere(fn ($previous) => $previous
                    ->whereDate('tanggal', $date->copy()->subDay())
                    ->whereColumn('jam_selesai', '<=', 'jam_mulai')))
            ->where(fn ($query) => $query
                ->whereIn('status', ['disetujui', 'menunggu_persetujuan'])
                ->orWhere(fn ($pending) => $pending->where('status', 'pending_payment')->where('expires_at', '>', now())));
    }

    public function reports(): Response
    {
        return Inertia::render('Admin/Reports', [
            'summary' => [
                'revenue' => Reservasi::whereHas('pembayaran', fn ($query) => $query->where('status', 'paid'))->sum('total_harga'),
                'approved' => Reservasi::whereIn('status', ['disetujui', 'selesai'])->count(),
                'cancelled' => Reservasi::whereIn('status', ['dibatalkan', 'expired'])->count(),
            ],
        ]);
    }
}
