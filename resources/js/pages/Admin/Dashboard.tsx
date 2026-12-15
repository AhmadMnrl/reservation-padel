import { Link } from '@inertiajs/react';
import AdminLayout from '../../components/AdminLayout';

type DashboardStats = {
    courts: number;
    reservations: number;
    pending: number;
    awaiting_approval: number;
    approved: number;
    revenue: number;
};

export default function Dashboard({ stats }: { stats: DashboardStats; recent: unknown[] }) {
    const cards: [string, number | string, string][] = [
        ['Lapangan', stats.courts, 'lapangan terdaftar'],
        ['Reservasi', stats.reservations, 'sepanjang waktu'],
        ['Menunggu bayar', stats.pending, 'belum dibayar'],
        ['Menunggu approval', stats.awaiting_approval, 'pembayaran terverifikasi'],
        ['Disetujui', stats.approved, 'siap dimainkan'],
        ['Pendapatan', `Rp ${Number(stats.revenue).toLocaleString('id-ID')}`, 'pembayaran terverifikasi'],
    ];

    return <AdminLayout>
        <div className="admin-page-heading"><div><p className="admin-eyebrow">Selamat datang</p><h2>Ringkasan admin.</h2><span>Kelola lapangan, jadwal tutup, dan persetujuan reservasi dari sini.</span></div></div>
        <div className="admin-stat-grid">{cards.map(([label, value, detail]) => <div className="admin-stat-card" key={label}><p>{label}</p><strong>{value}</strong><span>{detail}</span></div>)}</div>
        <nav className="admin-quick-links">
            <Link href="/admin/courts">Kelola lapangan <span>→</span></Link>
            <Link href="/admin/reservations">Setujui reservasi <span>→</span></Link>
            <Link href="/admin/schedules">Atur hari libur <span>→</span></Link>
        </nav>
    </AdminLayout>;
}
