import { useForm, usePage } from '@inertiajs/react';
import Layout from '../../components/Layout';

type Props = {
    auth: { user: { email: string } };
    flash?: { success?: string | null };
};

export default function VerifyEmail() {
    const form = useForm({});
    const { auth, flash } = usePage<Props>().props;

    return <Layout>
        <div className="auth-page">
            <section className="auth-card">
                <div className="auth-heading">
                    <p>Verifikasi email</p>
                    <h1>Cek inbox kamu.</h1>
                    <span>
                        Tautan verifikasi telah dikirim ke <strong>{auth.user.email}</strong>.
                        Verifikasi email untuk melanjutkan ke dashboard dan membuat reservasi.
                    </span>
                </div>
                {flash?.success && <p role="status" className="rounded-xl bg-lime/30 p-4 text-sm">{flash.success}</p>}
                <p className="text-sm text-ink/60">Tidak menemukan emailnya? Periksa folder spam atau kirim ulang tautan verifikasi.</p>
                <form onSubmit={(event) => {
                    event.preventDefault();
                    form.post('/email/verification-notification');
                }}>
                    <button className="auth-submit" disabled={form.processing}>
                        {form.processing ? 'Mengirim...' : 'Kirim ulang tautan'}
                    </button>
                </form>
            </section>
        </div>
    </Layout>;
}
