import { Link } from '@inertiajs/react';
import {
    ArrowDownRight,
    ArrowRight,
    CalendarDays,
    Check,
    ChevronDown,
    CircleCheck,
    Clock3,
    CreditCard,
    Menu,
    ShieldCheck,
    Sparkles,
    X,
} from 'lucide-react';
import { useState } from 'react';
import Layout from '../components/Layout';
import CourtVisual from '../components/CourtVisual';
import type { Court } from '../types';

function SectionLabel({ children }: { children: string }) {
    return <p className="section-label"><span />{children}</p>;
}

export default function Home({ courts = [] }: { courts?: Court[] }) {
    const [menuOpen, setMenuOpen] = useState(false);

    return (
        <Layout>
            <div className="landing-page">
                <section className="hero-section" id="home">
                    <div className="hero-grid" />
                    <div className="hero-orb hero-orb--cyan" />
                    <div className="hero-orb hero-orb--violet" />
                    <div className="mx-auto grid min-h-[calc(100vh-88px)] max-w-7xl items-center gap-8 px-5 pb-16 pt-16 lg:grid-cols-[.9fr_1.1fr] lg:gap-0 lg:pt-8">
                        <div className="hero-content relative z-10 max-w-2xl">
                            <SectionLabel>Pengalaman padel premium</SectionLabel>
                            <h1 className="hero-title">
                                Miliki <span>lapangannya.</span><br />
                                Kuasai <em>permainannya.</em>
                            </h1>
                            <p className="hero-copy">
                                Permainanmu layak mendapatkan lapangan terbaik. Temukan lapangan premium, cek ketersediaan,
                                dan pesan pertandingan berikutnya dalam beberapa klik.
                            </p>
                            <div className="flex flex-wrap items-center gap-4">
                                <Link href="/courts" className="button button--lime">Lihat lapangan <ArrowRight size={17} /></Link>
                                <a href="#how-it-works" className="button button--ghost">Cara kerja <ArrowDownRight size={17} /></a>
                            </div>
                            <div className="hero-meta">
                                <span><CircleCheck size={15} /> Pemesanan real-time</span>
                                <span><CircleCheck size={15} /> Pembayaran aman</span>
                                <span><CircleCheck size={15} /> Persetujuan oleh admin</span>
                            </div>
                        </div>
                        <div className="hero-art relative z-[1]">
                            <CourtVisual />
                            <div className="hero-stat hero-stat--top"><span className="hero-stat-dot" /> 07–23 <small>jadwal bermain</small></div>
                            <div className="hero-stat hero-stat--bottom"><span className="font-display text-2xl font-bold text-lime">01</span><small>lapangan premium<br />cek slot tersedia</small></div>
                        </div>
                    </div>
                    <div className="hero-scroll"><span>scroll to explore</span><ChevronDown size={16} /></div>
                </section>

                <section className="ticker-bar">
                    <div className="ticker-track">
                        {['MAIN KAPAN SAJA', 'PESAN DALAM DETIK', 'KUASAI LAPANGAN', 'MILL PADEL'].map((item) => <span key={item}>{item}<b>✳</b></span>)}
                        {['MAIN KAPAN SAJA', 'PESAN DALAM DETIK', 'KUASAI LAPANGAN', 'MILL PADEL'].map((item) => <span key={`repeat-${item}`}>{item}<b>✳</b></span>)}
                    </div>
                </section>

                <section className="section-light px-5 py-24 md:py-32" id="courts">
                    <div className="mx-auto max-w-7xl">
                        <div className="section-heading-row">
                            <div>
                                <SectionLabel>Daftar lapangan</SectionLabel>
                                <h2 className="section-title">Temukan<br /><span>lapangan terbaikmu.</span></h2>
                            </div>
                            <p className="section-intro">Setiap pertandingan dimulai dari lapangan yang tepat. Jelajahi ruang premium kami dan temukan tempat bermain berikutnya.</p>
                        </div>
                        <div className="court-card-grid">
                            {courts.map((court, index) => (
                                <article className={`court-card court-card--${index + 1}`} key={court.id}>
                                    <Link href={`/courts/${court.id}`} className="court-card-visual">
                                        <CourtVisual compact number={String(index + 1).padStart(2, '0')} />
                                        <span className="availability-badge"><span /> Cek jadwal</span>
                                        <span className="court-index">{String(index + 1).padStart(2, '0')}</span>
                                    </Link>
                                    <div className="court-card-content">
                                        <div><h3>{court.nama}</h3><p>Lapangan padel premium · Jakarta</p></div>
                                        <div className="court-price">Rp {Number(court.harga_per_jam).toLocaleString('id-ID')}<small>/jam</small></div>
                                    </div>
                                    <div className="court-card-actions">
                                        <Link href={`/courts/${court.id}`}>Lihat lapangan <ArrowRight size={15} /></Link>
                                        <Link href="/booking" className="court-book">Pesan sekarang</Link>
                                    </div>
                                </article>
                            ))}
                        </div>
                        <div className="mt-10 flex justify-center"><Link href="/courts" className="button button--dark">Lihat semua lapangan <ArrowRight size={17} /></Link></div>
                    </div>
                </section>

                <section className="benefits-section px-5 py-24 md:py-32">
                    <div className="mx-auto max-w-7xl">
                        <div className="max-w-2xl"><SectionLabel>Kenapa MILL PADEL</SectionLabel><h2 className="section-title text-white">Lebih dari<br /><span>sekadar lapangan.</span></h2></div>
                        <div className="benefit-grid">
                            {[
                                [Sparkles, '01', 'Lapangan premium', 'Nikmati lapangan berkualitas dan fasilitas nyaman untuk permainan terbaikmu.'],
                                [CalendarDays, '02', 'Ketersediaan real-time', 'Temukan slot kosong tanpa khawatir bentrok dengan pemain lain.'],
                                [CreditCard, '03', 'Pembayaran aman', 'Bayar dengan aman melalui Midtrans dan checkout yang terpercaya.'],
                                [ShieldCheck, '04', 'Persetujuan admin', 'Reservasi disetujui admin setelah pembayaran terverifikasi.'],
                            ].map(([Icon, number, title, copy]) => {
                                const BenefitIcon = Icon as typeof Sparkles;
                                return <div className="benefit-item" key={title as string}><div className="benefit-top"><BenefitIcon size={22} /><span>{number as string}</span></div><h3>{title as string}</h3><p>{copy as string}</p></div>;
                            })}
                        </div>
                    </div>
                </section>

                <section className="steps-section px-5 py-24 md:py-32" id="how-it-works">
                    <div className="mx-auto max-w-7xl">
                        <div className="section-heading-row"><div><SectionLabel>Panduan bermain</SectionLabel><h2 className="section-title">Pertandingan berikutnya,<br /><span>empat langkah saja.</span></h2></div><p className="section-intro">Dari memilih lapangan hingga menginjakkan kaki ke area bermain, kami membuat setiap momen terasa mudah.</p></div>
                        <div className="steps-grid">
                            {[
                                ['01', 'Pilih lapangan', 'Jelajahi lapangan padel premium untuk setiap jenis pertandingan.'],
                                ['02', 'Pilih waktu', 'Tentukan tanggal dan slot bermain yang tersedia.'],
                                ['03', 'Lakukan pembayaran', 'Selesaikan pembayaran dengan aman melalui Midtrans.'],
                                ['04', 'Persetujuan admin', 'Admin menyetujui reservasi setelah pembayaran terverifikasi.'],
                            ].map(([number, title, copy]) => <div className="step-item" key={number}><span className="step-number">{number}</span><div className="step-line" /><h3>{title}</h3><p>{copy}</p></div>)}
                        </div>
                    </div>
                </section>

                <section className="cinematic-section">
                    <div className="cinematic-lines" />
                    <div className="mx-auto flex min-h-[580px] max-w-7xl items-end px-5 py-20"><div className="max-w-2xl"><SectionLabel>Di sinilah permainan dimulai</SectionLabel><h2 className="cinematic-title">Bawa<br /><span>permainan terbaikmu.</span></h2><p className="mt-6 max-w-md text-base leading-relaxed text-white/65">Lampu menyala. Lapangan siap. Yang kurang hanya pertandingan berikutnya.</p></div><div className="cinematic-fact"><span>BERMAIN DENGAN NIAT</span><strong>01</strong></div></div>
                </section>

                <section className="final-cta px-5 py-24 md:py-32">
                    <div className="mx-auto flex max-w-7xl flex-col items-start justify-between gap-10 md:flex-row md:items-end"><div><SectionLabel>Siap bermain</SectionLabel><h2 className="section-title">Siap menguasai<br /><span>lapangan?</span></h2><p className="mt-6 max-w-md text-ink/60">Pertandingan berikutnya hanya berjarak satu pemesanan.</p></div><Link href="/booking" className="button button--dark button--large">Pesan lapangan <ArrowRight size={18} /></Link></div>
                </section>
            </div>
        </Layout>
    );
}
