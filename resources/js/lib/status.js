export function statusLabel(status) {
    return { connected: 'Terhubung', connecting: 'Menghubungkan', disconnected: 'Terputus' }[status] || status;
}

export function statusClass(status) {
    return (
        {
            connected: 'bg-emerald-50 text-emerald-700',
            connecting: 'bg-amber-50 text-amber-700',
            disconnected: 'bg-slate-100 text-slate-500',
        }[status] || 'bg-slate-100 text-slate-500'
    );
}

export function dotClass(status) {
    return (
        {
            connected: 'bg-emerald-500',
            connecting: 'bg-amber-500',
            disconnected: 'bg-slate-400',
        }[status] || 'bg-slate-400'
    );
}
