export type User = { id: number; nama: string; email: string; role: 'admin' | 'user' };
export type Court = { id: number; nama: string; harga_per_jam: string; status: string };
export type AvailabilityCourt = Court & { slots: string[]; closed?: boolean };
export type Reservation = {
    id: number; tanggal: string; jam_mulai: string; jam_selesai: string;
    total_harga: string; status: string; expires_at: string | null; created_at?: string;
    lapangan: Court; pembayaran?: {
        status: string;
        amount: string;
        payment_method?: string | null;
        payment_gateway_id?: string | null;
        paid_at?: string | null;
    };
    user?: User;
};

declare global {
    interface Window {
        snap?: {
            pay: (
                token: string,
                callbacks?: {
                    onSuccess?: (result: { transaction_id?: string }) => void;
                    onPending?: () => void;
                    onError?: () => void;
                    onClose?: () => void;
                },
            ) => void;
        };
    }
}
