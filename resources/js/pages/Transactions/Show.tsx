import { router, useForm, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import Layout from '../../components/Layout';
import { formatDateTime, formatSchedule } from '../../lib/dates';
import type { Reservation } from '../../types';
type PageProps = { flash?: { snap_token?: string; error?: string } };

const reservationStatus = (status: string) => ({
    pending_payment: 'Menunggu pembayaran',
    menunggu_persetujuan: 'Menunggu persetujuan admin',
    disetujui: 'Disetujui',
    selesai: 'Selesai',
    expired: 'Kedaluwarsa',
    dibatalkan: 'Dibatalkan',
}[status] ?? status);

const paymentStatus = (status?: string) => ({
    pending: 'Menunggu pembayaran',
    paid: 'Berhasil',
    expired: 'Kedaluwarsa',
    failed: 'Gagal',
    refunded: 'Dikembalikan',
}[status ?? ''] ?? 'Belum tersedia');

const paymentMethod = (method?: string | null) => ({
    qris: 'QRIS',
    bank_transfer: 'Transfer bank / Virtual Account',
    gopay: 'GoPay',
    shopeepay: 'ShopeePay',
    credit_card: 'Kartu kredit',
    cstore: 'Gerai retail',
    akulaku: 'Akulaku',
}[method ?? ''] ?? method ?? 'Belum tercatat');

export default function Show({ transaction }: { transaction: Reservation }) {
    const pay = useForm({});
    const { flash } = usePage<PageProps>().props;
    const [paymentMessage, setPaymentMessage] = useState('');

    const watchPaymentStatus = (initialMessage = 'Menunggu verifikasi pembayaran dari Midtrans.') => {
        setPaymentMessage(initialMessage);
        let attempts = 0;
        let timer: number | undefined;
        const checkStatus = () => {
            attempts += 1;
            fetch(`/transactions/${transaction.id}/status`, { headers: { Accept: 'application/json' } })
                .then(response => response.json() as Promise<{ reservation_status: string; payment_status: string | null }>)
                .then(status => {
                    if (status.reservation_status === 'menunggu_persetujuan' || status.reservation_status === 'disetujui' || status.payment_status === 'paid') {
                        if (timer) window.clearInterval(timer);
                        router.reload();
                    } else if (['expired', 'dibatalkan'].includes(status.reservation_status)) {
                        if (timer) window.clearInterval(timer);
                        setPaymentMessage('Pembayaran tidak dapat diselesaikan untuk reservasi ini.');
                    }
                })
                .catch(() => undefined);
            if (attempts >= 30) {
                if (timer) window.clearInterval(timer);
                setPaymentMessage('Status pembayaran belum tersinkron. Jangan membayar ulang; muat ulang halaman atau hubungi admin jika status belum berubah.');
            }
        };
        checkStatus();
        timer = window.setInterval(checkStatus, 2000);
    };

    const syncPaymentStatus = (transactionId: string) => {
        const csrfToken = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '';
        if (!csrfToken) {
            watchPaymentStatus('Token keamanan tidak ditemukan. Muat ulang halaman; status pembayaran tetap menunggu verifikasi Midtrans.');
            return;
        }

        fetch(`/transactions/${transaction.id}/sync-status`, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            body: JSON.stringify({ transaction_id: transactionId }),
        })
            .then(response => {
                if (response.status === 419) {
                    throw new Error('Sesi keamanan berakhir. Muat ulang halaman untuk memperbarui status; jangan membayar ulang.');
                }
                if (!response.ok) throw new Error('Status Midtrans belum dapat diverifikasi.');
                return response.json() as Promise<{ reservation_status: string; payment_status: string | null }>;
            })
            .then(status => {
                if (status.payment_status === 'paid') {
                    router.reload();
                } else {
                    watchPaymentStatus();
                }
            })
            .catch((error: unknown) => watchPaymentStatus(
                error instanceof Error ? error.message : 'Status Midtrans belum dapat diverifikasi.',
            ));
    };

    useEffect(() => {
        if (!flash?.snap_token) return;
        if (!window.snap) {
            setPaymentMessage('Pembayaran belum siap dimuat. Muat ulang halaman lalu coba lagi.');
            return;
        }
        window.snap.pay(flash.snap_token, {
            onSuccess: result => {
                if (result.transaction_id) {
                    syncPaymentStatus(result.transaction_id);
                } else {
                    watchPaymentStatus();
                }
            },
            onPending: () => {
                setPaymentMessage('Pembayaran sedang diproses. Status akan diperbarui setelah pembayaran terverifikasi.');
                watchPaymentStatus();
            },
            onError: () => setPaymentMessage('Pembayaran gagal diproses. Silakan coba lagi.'),
            onClose: () => setPaymentMessage('Jendela pembayaran ditutup. Kamu dapat melanjutkan pembayaran kapan saja.'),
        });
    }, [flash?.snap_token]);

    return <Layout>
        <div className="mx-auto max-w-3xl px-5 py-16">
            <p className="text-sm font-bold uppercase tracking-widest text-coral">Detail transaksi #{transaction.id}</p>
            <h1 className="mt-2 font-display text-5xl font-bold">{transaction.lapangan.nama}</h1>
            <div className="mt-8 space-y-5">
                <section className="rounded-[2rem] bg-white p-7 md:p-9">
                    <h2 className="font-display text-2xl font-bold">Jadwal reservasi</h2>
                    <div className="mt-5 grid gap-5 md:grid-cols-2">
                        <div><p className="label">Waktu bermain</p><p className="value">{formatSchedule(transaction.tanggal, transaction.jam_mulai, transaction.jam_selesai)}</p></div>
                        <div><p className="label">Status reservasi</p><p className="value text-coral">{reservationStatus(transaction.status)}</p></div>
                        <div><p className="label">Dipesan pada</p><p className="value">{formatDateTime(transaction.created_at)}</p></div>
                        <div><p className="label">ID reservasi</p><p className="value">#{transaction.id}</p></div>
                    </div>
                </section>
                
                <section className="rounded-[2rem] bg-white p-7 md:p-9">
                    <h2 className="font-display text-2xl font-bold">Informasi pembayaran</h2>
                    <div className="mt-5 grid gap-5 md:grid-cols-2">
                        <div><p className="label">Status pembayaran</p><p className="value">{paymentStatus(transaction.pembayaran?.status)}</p></div>
                        <div><p className="label">Nominal pembayaran</p><p className="value">Rp {Number(transaction.pembayaran?.amount ?? transaction.total_harga).toLocaleString('id-ID')}</p></div>
                        <div><p className="label">Metode pembayaran</p><p className="value">{paymentMethod(transaction.pembayaran?.payment_method)}</p></div>
                        <div><p className="label">Waktu pembayaran</p><p className="value">{formatDateTime(transaction.pembayaran?.paid_at)}</p></div>
                        {transaction.pembayaran?.payment_gateway_id && <div className="md:col-span-2"><p className="label">ID transaksi Midtrans</p><p className="value break-all">{transaction.pembayaran.payment_gateway_id}</p></div>}
                    </div>
                </section>

                {paymentMessage && <p className="rounded-xl bg-coral/10 p-4 text-sm text-coral">{paymentMessage}</p>}
                {transaction.status === 'pending_payment' && <button onClick={() => pay.post(`/transactions/${transaction.id}/pay`)} className="w-full rounded-full bg-lime py-4 font-bold">{pay.processing ? 'Membuka pembayaran...' : 'Lanjut ke pembayaran'}</button>}
            </div>
        </div>
    </Layout>;
}
