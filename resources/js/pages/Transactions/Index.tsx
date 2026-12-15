import { Link } from '@inertiajs/react';
import Layout from '../../components/Layout';
import { formatDateOnly } from '../../lib/dates';
import type { Reservation } from '../../types';

const reservationStatus = (status: string) => ({
    pending_payment: 'Menunggu pembayaran',
    menunggu_persetujuan: 'Menunggu persetujuan',
    disetujui: 'Disetujui',
    selesai: 'Selesai',
    dibatalkan: 'Dibatalkan',
    expired: 'Kedaluwarsa',
}[status] ?? status);

const paymentStatus = (status?: string) => ({
    pending: 'Menunggu pembayaran',
    paid: 'Berhasil',
    expired: 'Kedaluwarsa',
    failed: 'Gagal',
    refunded: 'Dikembalikan',
}[status ?? ''] ?? 'Belum tersedia');

export default function Index({ transactions }: { transactions: Reservation[] }) {
    return <Layout>
        <div className="mx-auto max-w-7xl px-5 py-16">
            <p className="text-sm font-bold uppercase tracking-widest text-coral">Aktivitasmu</p>
            <h1 className="mt-2 font-display text-6xl font-bold">Reservasi.</h1>
            <div className="mt-10 space-y-3">
                {transactions.length ? transactions.map(transaction => <Link
                    href={`/transactions/${transaction.id}`}
                    key={transaction.id}
                    className="flex flex-col justify-between gap-3 rounded-2xl bg-white p-5 transition hover:translate-x-1 md:flex-row md:items-center"
                >
                    <div>
                        <p className="text-xs font-bold uppercase tracking-widest text-ink/40">#{transaction.id} · {formatDateOnly(transaction.tanggal)}</p>
                        <h2 className="mt-1 font-display text-xl font-bold">{transaction.lapangan.nama}</h2>
                        <p className="text-sm text-ink/60">{transaction.jam_mulai.slice(0, 5)} — {transaction.jam_selesai.slice(0, 5)}</p>
                    </div>
                    <div className="text-left md:text-right">
                        <p className="font-bold">Rp {Number(transaction.total_harga).toLocaleString('id-ID')}</p>
                        <p className="text-xs font-bold uppercase text-coral">{reservationStatus(transaction.status)}</p>
                        <p className="text-xs text-ink/55">Pembayaran: {paymentStatus(transaction.pembayaran?.status)}</p>
                    </div>
                </Link>) : <div className="rounded-3xl bg-white p-10 text-center text-ink/60">Belum ada permainan. <Link className="font-bold text-ink underline" href="/booking">Pesan lapangan pertamamu</Link></div>}
            </div>
        </div>
    </Layout>;
}
