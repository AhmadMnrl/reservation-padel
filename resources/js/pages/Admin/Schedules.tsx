import { router, useForm } from '@inertiajs/react';
import { CalendarDays, CalendarOff, RotateCcw } from 'lucide-react';
import AdminLayout from '../../components/AdminLayout';
import FieldError from '../../components/FieldError';
import { formatDateOnly } from '../../lib/dates';

type ReservationConflict = {
    id: number;
    tanggal: string;
    jam_mulai: string;
    jam_selesai: string;
    user: { nama: string } | null;
    lapangan: { nama: string } | null;
};
type Closure = { id: number; tanggal: string; catatan: string | null; conflicts: ReservationConflict[] };

export default function Schedules({ closures, today }: { closures: Closure[]; today: string }) {
    const form = useForm({ tanggal: today, catatan: '' });

    return <AdminLayout>
        <div className="admin-page-heading"><div><p className="admin-eyebrow">Kalender operasional</p><h2>Atur jadwal.</h2><span>Tutup tanggal tertentu untuk semua lapangan saat libur atau ada kendala operasional.</span></div></div>
        <div className="admin-schedule-grid">
            <section className="admin-schedule-card">
                <div className="admin-schedule-icon"><CalendarOff size={20} /></div>
                <h3>Tutup jadwal lapangan</h3>
                <p>Penutupan berlaku untuk seluruh lapangan. Tanggal dengan reservasi aktif tidak bisa ditutup.</p>
                <form className="admin-schedule-form" onSubmit={(event) => {
                    event.preventDefault();
                    form.post('/admin/schedules', { onSuccess: () => form.setData('catatan', '') });
                }}>
                    <label><span className="admin-field-label">Tanggal tutup</span><input className="field" type="date" min={today} value={form.data.tanggal} onChange={(event) => form.setData('tanggal', event.target.value)} /><FieldError message={form.errors.tanggal} /></label>
                    <label><span className="admin-field-label">Catatan (opsional)</span><input className="field" maxLength={255} placeholder="Contoh: libur nasional" value={form.data.catatan} onChange={(event) => form.setData('catatan', event.target.value)} /><FieldError message={form.errors.catatan} /></label>
                    <button className="admin-primary-button" disabled={form.processing}><CalendarOff size={16} /> Tutup semua lapangan</button>
                </form>
            </section>
            <section className="admin-schedule-card admin-closure-list">
                <div className="admin-schedule-list-heading"><div className="admin-schedule-icon"><CalendarDays size={20} /></div><div><h3>Jadwal libur mendatang</h3><p>{closures.length} tanggal ditutup</p></div></div>
                {closures.length ? <div className="admin-closure-items">{closures.map((closure) => <div className="admin-closure-item" key={closure.id}>
                    <div className="min-w-0 flex-1">
                        <div className="admin-closure-date"><strong>{formatDateOnly(closure.tanggal)}</strong><span>Semua lapangan</span>{closure.catatan && <small>{closure.catatan}</small>}</div>
                        {closure.conflicts.length > 0 && <div className="mt-3 rounded-xl bg-coral/10 p-3 text-xs text-coral" role="alert">
                            <p className="font-bold">{closure.conflicts.length} reservasi aktif beririsan dengan tanggal tutup.</p>
                            <p className="mt-1">Reservasi yang sudah ada tidak dibatalkan otomatis. Hubungi pemain untuk penyelesaian, atau buka kembali tanggal jika operasional memungkinkan.</p>
                            <ul className="mt-2 space-y-1">{closure.conflicts.map(reservation => <li key={reservation.id}>
                                #{reservation.id} {reservation.user?.nama ?? 'Pemain'} - {reservation.lapangan?.nama ?? 'Lapangan'}, {formatDateOnly(reservation.tanggal)} {reservation.jam_mulai.slice(0, 5)}-{reservation.jam_selesai.slice(0, 5)}
                            </li>)}</ul>
                        </div>}
                    </div>
                    <button type="button" className="admin-secondary-button shrink-0" onClick={() => router.delete(`/admin/schedules/${closure.id}`)}><RotateCcw size={14} /> Buka kembali</button>
                </div>)}</div> : <div className="admin-empty-state">Belum ada hari yang ditutup. Jadwal booking reguler berlaku setiap hari.</div>}
            </section>
        </div>
    </AdminLayout>;
}
