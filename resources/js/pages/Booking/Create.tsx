import { useForm } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import Layout from '../../components/Layout';
import FieldError from '../../components/FieldError';
import type { AvailabilityCourt, Court } from '../../types';

export default function Create({ courts, today, selectedCourtId, closedDates }: { courts: Court[]; today: string; selectedCourtId: number | null; closedDates: string[] }) {
    const form = useForm({ lapangan_id: selectedCourtId ?? courts[0]?.id ?? '', tanggal: '', jam_mulai: '', durasi: 1 });
    const [availableCourts, setAvailableCourts] = useState<AvailabilityCourt[]>([]);
    const [loadingSlots, setLoadingSlots] = useState(false);
    const [availabilityMessage, setAvailabilityMessage] = useState('');
    const [closedDateMessage, setClosedDateMessage] = useState('');

    useEffect(() => {
        if (!form.data.tanggal) {
            setAvailableCourts([]);
            setAvailabilityMessage('');
            return;
        }
        const controller = new AbortController();
        const loadAvailability = () => {
            setLoadingSlots(true);
            setAvailabilityMessage('');
            fetch(`/availability?tanggal=${encodeURIComponent(form.data.tanggal)}&durasi=${form.data.durasi}`, { signal: controller.signal })
                .then(response => {
                    if (!response.ok) throw new Error('Gagal memuat ketersediaan.');
                    return response.json() as Promise<{ courts: AvailabilityCourt[] }>;
                })
                .then(data => {
                    setAvailableCourts(data.courts);
                    if (data.courts.every(court => court.slots.length === 0)) setAvailabilityMessage('Belum ada slot yang tersedia untuk pilihan ini.');
                })
                .catch(error => {
                    if (error.name !== 'AbortError') setAvailabilityMessage('Ketersediaan belum dapat dimuat. Coba lagi.');
                })
                .finally(() => setLoadingSlots(false));
        };
        loadAvailability();
        const refreshTimer = window.setInterval(loadAvailability, 60_000);
        return () => {
            controller.abort();
            window.clearInterval(refreshTimer);
        };
    }, [form.data.tanggal, form.data.durasi]);

    const selectSlot = (court: AvailabilityCourt, slot: string) => {
        form.setData({ ...form.data, lapangan_id: court.id, jam_mulai: slot });
    };

    return <Layout><div className="mx-auto max-w-5xl px-5 py-16">
        <p className="text-sm font-bold uppercase tracking-widest text-coral">Pesan permainanmu</p>
        <h1 className="mt-2 font-display text-6xl font-bold">Amankan slot.</h1>
        <p className="mt-4 text-ink/60">Pilih tanggal dan durasi untuk melihat lapangan serta jam yang tersedia.</p>
        <form className="mt-12 space-y-7 rounded-[2rem] bg-white p-7 shadow-sm md:p-10" onSubmit={e => { e.preventDefault(); form.post('/booking'); }}>
            <div className="grid gap-5 md:grid-cols-2">
                <label className="block text-sm font-semibold">Tanggal
                    <input className="field" type="date" min={today} value={form.data.tanggal} onChange={e => {
                        const date = e.target.value;
                        if (closedDates.includes(date)) {
                            form.setData({ ...form.data, tanggal: '', jam_mulai: '' });
                            setClosedDateMessage('Tanggal ini ditutup untuk semua lapangan. Silakan pilih tanggal lain.');
                            return;
                        }
                        setClosedDateMessage('');
                        form.setData({ ...form.data, tanggal: date, jam_mulai: '' });
                    }} />
                    {closedDateMessage && <p className="mt-2 text-sm text-coral">{closedDateMessage}</p>}
                    <FieldError message={form.errors.tanggal}/>
                </label>
                <label className="block text-sm font-semibold">Durasi
                    <select className="field" value={form.data.durasi} onChange={e => { form.setData({ ...form.data, durasi: Number(e.target.value), jam_mulai: '' }); }}>
                        <option value="1">1 jam</option><option value="2">2 jam</option><option value="3">3 jam</option>
                    </select>
                    <FieldError message={form.errors.durasi}/>
                </label>
            </div>
            <section>
                <div className="flex items-center justify-between gap-4"><div><h2 className="font-display text-2xl font-bold">Pilih lapangan dan jam</h2><p className="mt-1 text-sm text-ink/55">Slot yang tersedia dapat dipesan.</p></div>{loadingSlots && <span className="text-sm text-ink/50">Memuat slot...</span>}</div>
                {!form.data.tanggal && <p className="mt-5 rounded-xl bg-ink/5 p-4 text-sm text-ink/60">Pilih tanggal terlebih dahulu untuk melihat ketersediaan.</p>}
                {availabilityMessage && <p className="mt-5 rounded-xl bg-coral/10 p-4 text-sm text-coral">{availabilityMessage}</p>}
                <div className="mt-5 grid gap-4 md:grid-cols-3">
                    {availableCourts.map(court => <div className={`rounded-2xl border p-4 ${form.data.lapangan_id === court.id ? 'border-ink bg-ink text-white' : 'border-ink/10'}`} key={court.id}>
                        <div className="flex items-start justify-between gap-3"><div><h3 className="font-display text-lg font-bold">{court.nama}</h3><p className={`mt-1 text-xs ${form.data.lapangan_id === court.id ? 'text-white/60' : 'text-ink/50'}`}>Rp {Number(court.harga_per_jam).toLocaleString('id-ID')} / jam</p></div><span className="text-xs font-bold">{court.closed ? 'Tutup' : `${court.slots.length} slot`}</span></div>
                        {court.closed ? <p className="mt-4 rounded-lg bg-coral/10 p-3 text-xs font-semibold text-coral">Semua lapangan ditutup admin pada tanggal ini.</p> : <div className="mt-4 grid grid-cols-2 gap-2">{court.slots.map(slot => <button type="button" key={slot} onClick={() => selectSlot(court, slot)} className={`rounded-lg border px-2 py-2 text-sm font-bold transition ${form.data.lapangan_id === court.id && form.data.jam_mulai === slot ? 'border-lime bg-lime text-ink' : 'border-ink/10 hover:border-lime hover:bg-lime/20'}`}>{slot}</button>)}</div>}
                    </div>)}
                </div>
                <FieldError message={form.errors.lapangan_id}/>
                <FieldError message={form.errors.jam_mulai}/>
            </section>
            {form.errors.slot && <p className="rounded-xl bg-coral/10 p-3 text-sm text-coral">{form.errors.slot}</p>}
            <div className="flex items-center justify-between gap-4 border-t border-ink/10 pt-6"><p className="text-sm text-ink/60">{form.data.jam_mulai ? `Terpilih: ${form.data.jam_mulai} · ${form.data.durasi} jam` : 'Belum ada slot dipilih'}</p><button disabled={form.processing || !form.data.jam_mulai} className="rounded-full bg-lime px-6 py-4 font-bold disabled:opacity-50">{form.processing ? 'Memproses...' : 'Pesan & lanjutkan'}</button></div>
        </form>
    </div></Layout>;
}
