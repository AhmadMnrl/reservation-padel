import { Link } from '@inertiajs/react';
import { ArrowLeft, ArrowRight, CalendarCheck2, Clock3, MapPin, ShieldCheck } from 'lucide-react';
import CourtVisual from '../../components/CourtVisual';
import Layout from '../../components/Layout';
import type { Court } from '../../types';

export default function Show({ court }: { court: Court }) {
    return <Layout>
        <div className="court-detail-page">
            <div className="mx-auto max-w-7xl px-5 pb-20 pt-10">
                <Link href="/courts" className="court-back-link"><ArrowLeft size={15} /> Semua lapangan</Link>
                <div className="court-detail-grid">
                    <div className="court-detail-art"><CourtVisual number={String(court.id).padStart(2, '0')} /><div className="court-detail-orb"><span /> Lapangan aktif</div></div>
                    <div className="court-detail-copy">
                        <p className="section-label"><span />Detail lapangan</p>
                        <h1>{court.nama}<span>.</span></h1>
                        <p className="court-detail-description">Lapangan padel premium untuk reli seru, latihan rutin, dan pertandingan bersama teman. Pilih jadwal yang tersedia untuk mengamankan waktu bermainmu.</p>
                        <div className="court-detail-price"><span>Mulai dari</span><strong>Rp {Number(court.harga_per_jam).toLocaleString('id-ID')}</strong><small>per jam</small></div>
                        <div className="court-detail-facts"><span><MapPin size={16} /> Jakarta, Indonesia</span><span><Clock3 size={16} /> Slot booking 07.00–23.00</span><span><ShieldCheck size={16} /> Pembayaran aman</span></div>
                        <Link href={`/booking?lapangan_id=${court.id}`} className="button button--lime court-detail-cta">Pilih jadwal lapangan <ArrowRight size={17} /></Link>
                        <div className="court-detail-note"><CalendarCheck2 size={17} /><span>Hari libur atau jadwal khusus akan mengikuti pengaturan admin.</span></div>
                    </div>
                </div>
            </div>
        </div>
    </Layout>;
}
