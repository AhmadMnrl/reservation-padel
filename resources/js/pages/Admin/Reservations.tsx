import { router } from '@inertiajs/react';
import { Fragment, useMemo, useState } from 'react';
import AdminLayout from '../../components/AdminLayout';
import { formatDateTime, formatSchedule } from '../../lib/dates';
import type { Reservation } from '../../types';

const reservationStatus = (status: string) => ({
    pending_payment: 'Menunggu pembayaran',
    menunggu_persetujuan: 'Menunggu persetujuan',
    disetujui: 'Disetujui',
    selesai: 'Selesai',
    expired: 'Kedaluwarsa',
    dibatalkan: 'Dibatalkan',
}[status] ?? status);

const paymentMethod = (method?: string | null) => ({
    qris: 'QRIS',
    bank_transfer: 'Transfer bank / Virtual Account',
    gopay: 'GoPay',
    shopeepay: 'ShopeePay',
    credit_card: 'Kartu kredit',
    cstore: 'Gerai retail',
    akulaku: 'Akulaku',
}[method ?? ''] ?? method ?? 'Belum tercatat');

const paymentStatus = (status?: string) => ({
    pending: 'Menunggu pembayaran',
    paid: 'Berhasil',
    expired: 'Kedaluwarsa',
    failed: 'Gagal',
    refunded: 'Dikembalikan',
}[status ?? ''] ?? 'Belum tersedia');

export default function Reservations({ reservations }: { reservations: Reservation[] }) {
    const [search, setSearch] = useState('');
    const [status, setStatus] = useState('semua');
    const [expandedReservationId, setExpandedReservationId] = useState<number | null>(null);
    const filteredReservations = useMemo(() => reservations.filter((reservation) => {
        const query = search.trim().toLowerCase();
        const matchesSearch = !query || [
            reservation.user?.nama,
            reservation.user?.email,
            reservation.lapangan.nama,
            String(reservation.id),
        ].some((value) => value?.toLowerCase().includes(query));
        return matchesSearch && (status === 'semua' || reservation.status === status);
    }), [reservations, search, status]);

    return <AdminLayout>
        <div className="admin-page-heading">
            <div>
                <p className="admin-eyebrow">Operasional</p>
                <h2>Reservasi.</h2>
                <span>Identitas pemain, jadwal, pembayaran, dan persetujuan ada dalam satu daftar.</span>
            </div>
        </div>
        <div className="admin-toolbar">
            <label className="admin-search"><span className="sr-only">Cari reservasi</span><input value={search} onChange={(event) => setSearch(event.target.value)} placeholder="Cari nama, email, lapangan, atau ID..." /></label>
            <select className="field admin-filter" value={status} onChange={(event) => setStatus(event.target.value)} aria-label="Filter status reservasi">
                <option value="semua">Semua status</option>
                <option value="pending_payment">Menunggu pembayaran</option>
                <option value="menunggu_persetujuan">Menunggu persetujuan</option>
                <option value="disetujui">Disetujui</option>
                <option value="selesai">Selesai</option>
                <option value="dibatalkan">Dibatalkan</option>
                <option value="expired">Kedaluwarsa</option>
            </select>
            <span className="admin-result-count">{filteredReservations.length} reservasi</span>
        </div>
        <div className="admin-table admin-table--scroll">
            <table>
                <thead><tr><th>Pemain</th><th>Lapangan</th><th>Jadwal</th><th>Status reservasi</th><th>Pembayaran</th><th>Aksi</th></tr></thead>
                <tbody>
                    {filteredReservations.map((reservation) => <Fragment key={reservation.id}>
                        <tr>
                            <td><b>{reservation.user?.nama ?? 'Nama tidak tersedia'}</b><small className="admin-table-subtext">{reservation.user?.email ?? '-'}</small><small className="admin-table-subtext">ID #{reservation.id}</small></td>
                            <td>{reservation.lapangan.nama}</td>
                            <td>{formatSchedule(reservation.tanggal, reservation.jam_mulai, reservation.jam_selesai)}</td>
                            <td><span className={`admin-status-pill admin-status-pill--${reservation.status}`}>{reservationStatus(reservation.status)}</span></td>
                            <td>{paymentStatus(reservation.pembayaran?.status)}</td>
                            <td><div className="admin-row-actions">
                                <button
                                    className="admin-secondary-button"
                                    type="button"
                                    aria-expanded={expandedReservationId === reservation.id}
                                    onClick={() => setExpandedReservationId(expandedReservationId === reservation.id ? null : reservation.id)}
                                >{expandedReservationId === reservation.id ? 'Tutup' : 'Detail'}</button>
                                {reservation.status === 'menunggu_persetujuan' && reservation.pembayaran?.status === 'paid'
                                    ? <button className="admin-primary-button" type="button" onClick={() => router.post(`/admin/reservations/${reservation.id}/approve`)}>Setujui</button>
                                    : null}
                            </div></td>
                        </tr>
                        {expandedReservationId === reservation.id && <tr>
                            <td colSpan={6}>
                                <div className="grid gap-4 rounded-xl bg-ink/5 p-4 md:grid-cols-3">
                                    <section>
                                        <h3 className="font-bold">Data pemesan</h3>
                                        <p className="mt-2">{reservation.user?.nama ?? 'Nama tidak tersedia'}</p>
                                        <p className="text-ink/60">{reservation.user?.email ?? 'Email tidak tersedia'}</p>
                                        <p className="mt-1 text-xs text-ink/50">ID pemain #{reservation.user?.id ?? '-'}</p>
                                    </section>
                                    <section>
                                        <h3 className="font-bold">Detail reservasi</h3>
                                        <p className="mt-2">Reservasi #{reservation.id} · {reservation.lapangan.nama}</p>
                                        <p>{formatSchedule(reservation.tanggal, reservation.jam_mulai, reservation.jam_selesai)}</p>
                                        <p className="mt-1 text-xs text-ink/50">Dibuat: {formatDateTime(reservation.created_at)}</p>
                                    </section>
                                    <section>
                                        <h3 className="font-bold">Detail pembayaran</h3>
                                        <p className="mt-2">Status: {paymentStatus(reservation.pembayaran?.status)}</p>
                                        <p>Nominal: Rp {Number(reservation.pembayaran?.amount ?? reservation.total_harga).toLocaleString('id-ID')}</p>
                                        <p>Metode: {paymentMethod(reservation.pembayaran?.payment_method)}</p>
                                        <p>Waktu bayar: {formatDateTime(reservation.pembayaran?.paid_at)}</p>
                                        {reservation.pembayaran?.payment_gateway_id && <p className="mt-1 break-all text-xs text-ink/50">ID Midtrans: {reservation.pembayaran.payment_gateway_id}</p>}
                                    </section>
                                </div>
                            </td>
                        </tr>}
                    </Fragment>)}
                    {!filteredReservations.length && <tr><td colSpan={6} className="admin-empty">Tidak ada reservasi yang cocok dengan filter.</td></tr>}
                </tbody>
            </table>
        </div>
    </AdminLayout>;
}
