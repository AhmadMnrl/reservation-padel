import { Link } from '@inertiajs/react';
import { ArrowRight, CalendarCheck2, MapPin } from 'lucide-react';
import CourtVisual from '../../components/CourtVisual';
import Layout from '../../components/Layout';
import type { Court } from '../../types';

export default function Courts({ courts }: { courts: Court[] }) {
    return <Layout>
        <div className="courts-page">
            <section className="courts-hero">
                <div className="courts-hero-glow" />
                <div className="mx-auto max-w-7xl px-5 py-20 md:py-28">
                    <p className="section-label"><span />Ruang bermainmu</p>
                    <h1 className="courts-hero-title">Pilih lapangan.<br /><span>Mulai pertandingan.</span></h1>
                    <p className="max-w-xl text-sm leading-7 text-white/55">Jelajahi lapangan yang tersedia, lihat detailnya, lalu pilih waktu bermain yang paling pas untuk timmu.</p>
                    <div className="courts-hero-meta"><span><MapPin size={15} /> Jakarta, Indonesia</span><span><CalendarCheck2 size={15} /> Jadwal dapat dicek langsung</span></div>
                </div>
            </section>
            <section className="mx-auto max-w-7xl px-5 py-16 md:py-20">
                <div className="courts-list-heading"><div><p className="admin-eyebrow">Daftar lapangan</p><h2>{courts.length} lapangan siap dijelajahi.</h2></div><p>Pilih satu lapangan untuk melihat detail dan melanjutkan booking.</p></div>
                {courts.length ? <div className="court-card-grid courts-list-grid">
                    {courts.map((court, index) => <article className={`court-card court-card--${index + 1}`} key={court.id}>
                        <Link href={`/courts/${court.id}`} className="court-card-visual courts-list-visual">
                            <CourtVisual compact number={String(index + 1).padStart(2, '0')} />
                            <span className="availability-badge"><span /> Booking dibuka</span>
                            <span className="court-index">{String(index + 1).padStart(2, '0')}</span>
                        </Link>
                        <div className="court-card-content">
                            <div><h3>{court.nama}</h3><p>Lapangan padel premium · Jakarta</p></div>
                            <div className="court-price">Rp {Number(court.harga_per_jam).toLocaleString('id-ID')}<small>/jam</small></div>
                        </div>
                        <div className="court-card-actions">
                            <Link href={`/courts/${court.id}`}>Detail lapangan <ArrowRight size={15} /></Link>
                            <Link href={`/booking?lapangan_id=${court.id}`} className="court-book">Pilih jadwal</Link>
                        </div>
                    </article>)}
                </div> : <div className="court-empty">Belum ada lapangan aktif untuk dipesan.</div>}
            </section>
        </div>
    </Layout>;
}
