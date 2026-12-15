import { Link, usePage } from '@inertiajs/react';
import { LogOut, Menu, X } from 'lucide-react';
import { useState } from 'react';
import type { User } from '../types';

export default function Layout({ children }: { children: React.ReactNode }) {
    const { auth } = usePage<{ auth: { user?: User } }>().props;
    const [open, setOpen] = useState(false);
    return <div className="min-h-screen bg-paper">
        <header className="site-header">
            <div className="mx-auto flex max-w-7xl items-center justify-between px-5 py-5">
                <Link href="/" className="brand-mark"><span className="brand-symbol">M</span> MILL<span>.</span>PADEL</Link>
                <button className="md:hidden" onClick={() => setOpen(!open)}>{open ? <X /> : <Menu />}</button>
                <nav className={`${open ? 'flex' : 'hidden'} site-nav`}>
                    <a href="/#home">Beranda</a>
                    <a href="/#courts">Lapangan</a>
                    <a href="/#how-it-works">Cara kerja</a>
                    {auth.user ? <>
                        <Link href="/dashboard">Dashboard</Link><Link href="/transactions">Transactions</Link>
                        {auth.user.role === 'admin' && <Link href="/admin/dashboard">Admin</Link>}
                        <Link href="/logout" method="post" as="button" className="nav-cta nav-cta--dark"><LogOut size={15} /> Logout</Link>
                    </> : <><Link href="/login">Masuk</Link><Link href="/register" className="nav-cta">Pesan lapangan <ArrowRightIcon /></Link></>}
                </nav>
            </div>
        </header>
        <main>{children}</main>
        <footer className="site-footer px-5 py-14 text-white"><div className="mx-auto grid max-w-7xl gap-10 md:grid-cols-[1.4fr_1fr_1fr]"><div><div className="brand-mark text-white"><span className="brand-symbol">M</span> MILL<span>.</span>PADEL</div><p className="mt-5 max-w-xs text-sm leading-relaxed text-white/50">Lapangan padel premium untuk pemain yang bermain dengan penuh semangat.</p></div><div><p className="footer-heading">Jelajahi</p><div className="footer-links"><a href="/#courts">Lapangan</a><a href="/#how-it-works">Cara kerja</a><Link href="/booking">Pesan lapangan</Link></div></div><div><p className="footer-heading">Hubungi kami</p><div className="footer-links"><a href="mailto:hello@padel.space">hello@padel.space</a><span>Jakarta, Indonesia</span></div></div></div><div className="mx-auto mt-14 flex max-w-7xl justify-between border-t border-white/10 pt-5 text-xs text-white/35"><span>© {new Date().getFullYear()} MILL PADEL</span><span>Miliki lapangan. Miliki permainanmu.</span></div></footer>
    </div>;
}

function ArrowRightIcon() {
    return <span aria-hidden="true">→</span>;
}
