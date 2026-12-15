import { router, useForm } from '@inertiajs/react';
import { Pencil, Plus, Search, Trash2, X } from 'lucide-react';
import { useMemo, useState } from 'react';
import AdminLayout from '../../components/AdminLayout';
import FieldError from '../../components/FieldError';
import type { Court } from '../../types';

const initialCourt = { nama: '', harga_per_jam: '', status: 'aktif' };

export default function Courts({ courts }: { courts: Court[] }) {
    const form = useForm(initialCourt);
    const editForm = useForm(initialCourt);
    const [editingCourt, setEditingCourt] = useState<Court | null>(null);
    const [search, setSearch] = useState('');
    const filteredCourts = useMemo(() => courts.filter((court) => `${court.nama} ${court.status}`.toLowerCase().includes(search.trim().toLowerCase())), [courts, search]);

    const startEditing = (court: Court) => {
        setEditingCourt(court);
        editForm.setData({ nama: court.nama, harga_per_jam: court.harga_per_jam, status: court.status });
        editForm.clearErrors();
    };

    return <AdminLayout>
        <div className="admin-page-heading">
            <div><p className="admin-eyebrow">Inventaris</p><h2>Kelola lapangan.</h2><span>Ubah harga dan status langsung, serta cari lapangan dalam daftar.</span></div>
        </div>
        <form className="admin-form-card" onSubmit={(event) => {
            event.preventDefault();
            form.post('/admin/courts', { onSuccess: () => form.reset() });
        }}>
            <label><span className="admin-field-label">Nama lapangan</span><input className="field" placeholder="Contoh: Court A" value={form.data.nama} onChange={(event) => form.setData('nama', event.target.value)} /><FieldError message={form.errors.nama} /></label>
            <label><span className="admin-field-label">Harga per jam</span><input className="field" placeholder="Harga per jam" type="number" min="0" max="9999999999" step="1" value={form.data.harga_per_jam} onChange={(event) => form.setData('harga_per_jam', event.target.value)} /><FieldError message={form.errors.harga_per_jam} /></label>
            <label><span className="admin-field-label">Status</span><select className="field" value={form.data.status} onChange={(event) => form.setData('status', event.target.value)}><option value="aktif">Aktif</option><option value="nonaktif">Nonaktif</option></select></label>
            <button className="admin-primary-button" disabled={form.processing}><Plus size={16} /> Tambah lapangan</button>
        </form>

        {editingCourt && <form className="admin-edit-card" onSubmit={(event) => {
            event.preventDefault();
            editForm.put(`/admin/courts/${editingCourt.id}`, { onSuccess: () => setEditingCourt(null) });
        }}>
            <div className="admin-edit-heading"><div><p className="admin-eyebrow">Edit lapangan</p><strong>{editingCourt.nama}</strong></div><button type="button" className="admin-icon-button" aria-label="Tutup form edit" onClick={() => setEditingCourt(null)}><X size={18} /></button></div>
            <div className="admin-edit-fields">
                <label><span className="admin-field-label">Nama lapangan</span><input className="field" value={editForm.data.nama} onChange={(event) => editForm.setData('nama', event.target.value)} /><FieldError message={editForm.errors.nama} /></label>
                <label><span className="admin-field-label">Harga per jam</span><input className="field" type="number" min="0" max="9999999999" step="1" value={editForm.data.harga_per_jam} onChange={(event) => editForm.setData('harga_per_jam', event.target.value)} /><FieldError message={editForm.errors.harga_per_jam} /></label>
                <label><span className="admin-field-label">Status</span><select className="field" value={editForm.data.status} onChange={(event) => editForm.setData('status', event.target.value)}><option value="aktif">Aktif</option><option value="nonaktif">Nonaktif</option></select></label>
            </div>
            <div className="admin-edit-actions"><button type="button" className="admin-secondary-button" onClick={() => setEditingCourt(null)}>Batal</button><button className="admin-primary-button" disabled={editForm.processing}>Simpan perubahan</button></div>
        </form>}

        <div className="admin-toolbar">
            <label className="admin-search"><Search size={16} /><span className="sr-only">Cari lapangan</span><input value={search} onChange={(event) => setSearch(event.target.value)} placeholder="Cari nama atau status lapangan..." /></label>
            <span className="admin-result-count">{filteredCourts.length} dari {courts.length} lapangan</span>
        </div>
        <div className="admin-table admin-table--scroll">
            <table>
                <thead><tr><th>Lapangan</th><th>Harga / jam</th><th>Status</th><th>Aksi</th></tr></thead>
                <tbody>
                    {filteredCourts.map((court) => <tr key={court.id}>
                        <td><b>{court.nama}</b><small className="admin-table-subtext">ID #{court.id}</small></td>
                        <td>Rp {Number(court.harga_per_jam).toLocaleString('id-ID')}</td>
                        <td><span className={`admin-status-pill admin-status-pill--${court.status}`}>{court.status === 'aktif' ? 'Aktif' : 'Nonaktif'}</span></td>
                        <td><div className="admin-row-actions"><button className="admin-secondary-button" type="button" onClick={() => startEditing(court)}><Pencil size={14} /> Edit</button><button className="admin-danger-button" type="button" onClick={() => {
                            if (window.confirm(`Hapus ${court.nama}?`)) router.delete(`/admin/courts/${court.id}`);
                        }}><Trash2 size={14} /> Hapus</button></div></td>
                    </tr>)}
                    {!filteredCourts.length && <tr><td colSpan={4} className="admin-empty">Tidak ada lapangan yang cocok dengan pencarian.</td></tr>}
                </tbody>
            </table>
        </div>
    </AdminLayout>;
}
