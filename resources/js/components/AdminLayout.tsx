import { Link, usePage } from '@inertiajs/react';
import { BarChart3, CalendarDays, CalendarOff, LayoutDashboard, Menu, Trophy, X } from 'lucide-react';
import { useEffect, useState } from 'react';
import type { User } from '../types';

type AdminPageProps = {
    auth: { user: User };
    errors?: Record<string, string>;
    flash?: { error?: string | null; success?: string | null };
};

type Notice = { kind: 'error' | 'success'; message: string };

const links = [
    { href: '/admin/dashboard', label: 'Ringkasan', icon: LayoutDashboard },
    { href: '/admin/courts', label: 'Lapangan', icon: Trophy },
    { href: '/admin/schedules', label: 'Jadwal tutup', icon: CalendarOff },
    { href: '/admin/reservations', label: 'Reservasi', icon: CalendarDays },
    { href: '/admin/reports', label: 'Laporan', icon: BarChart3 },
];

export default function AdminLayout({ children }: { children: React.ReactNode }) {
    const { auth, errors, flash } = usePage<AdminPageProps>().props;
    const [open, setOpen] = useState(false);
    const [notice, setNotice] = useState<Notice | null>(null);
    const firstError = Object.values(errors ?? {}).find(Boolean);

    useEffect(() => {
        const message = flash?.error ?? firstError ?? flash?.success;
        if (!message) {
            setNotice(null);
            return;
        }

        setNotice({
            kind: flash?.error || firstError ? 'error' : 'success',
            message,
        });

        const timeout = window.setTimeout(() => setNotice(null), 5000);
        return () => window.clearTimeout(timeout);
    }, [firstError, flash?.error, flash?.success]);

    return <div className="admin-shell">
        {notice && <div
            className={`fixed right-4 top-4 z-[100] flex max-w-md items-start gap-3 rounded-xl border bg-white p-4 text-sm shadow-xl ${notice.kind === 'error' ? 'border-red-200 text-red-800' : 'border-green-200 text-green-800'}`}
            role={notice.kind === 'error' ? 'alert' : 'status'}
            aria-live={notice.kind === 'error' ? 'assertive' : 'polite'}
        >
            <p className="flex-1">{notice.message}</p>
            <button type="button" className="shrink-0" aria-label="Tutup notifikasi" onClick={() => setNotice(null)}><X size={16} /></button>
        </div>}
        <aside className={`admin-sidebar ${open ? 'admin-sidebar--open' : ''}`}>
            <div className="admin-brand"><span className="brand-symbol">M</span><span>MILL<span>.</span>PADEL</span><small>PUSAT KONTROL</small></div>
            <div className="admin-profile"><div className="admin-avatar">{auth.user.nama.slice(0, 1).toUpperCase()}</div><div><strong>{auth.user.nama}</strong><span>Administrator</span></div></div>
            <nav className="admin-nav">{links.map(({ href, label, icon: Icon }) => <Link href={href} key={href} className={window.location.pathname === href ? 'admin-nav__active' : ''}><Icon size={17} />{label}</Link>)}</nav>
            <div className="admin-sidebar-bottom"><Link href="/logout" method="post" as="button">Keluar</Link></div>
        </aside>
        <div className="admin-main"><header className="admin-topbar"><button className="admin-menu-button" onClick={() => setOpen(!open)}>{open ? <X /> : <Menu />}</button><div><p>MILL PADEL / ADMIN</p><h1>Pusat kontrol</h1></div><span className="admin-role-pill">AKSES ADMIN</span></header><main className="admin-content">{children}</main></div>
    </div>;
}
