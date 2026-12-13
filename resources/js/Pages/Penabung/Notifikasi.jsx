import React from 'react';
import { Head, Link, router } from '@inertiajs/react';
import PenabungLayout from '@/Layouts/PenabungLayout';
import { Bell, CheckCheck, ExternalLink, Info } from 'lucide-react';

export default function Notifikasi({ notifications = [] }) {
    const hasUnread = notifications.some((n) => !n.read_at);

    const handleMarkAllRead = () => {
        router.post('/notifikasi/baca-semua');
    };

    const handleMarkRead = (id) => {
        router.post(`/notifikasi/${id}/baca`, {}, { preserveScroll: true });
    };

    return (
        <PenabungLayout>
            <Head title="Notifikasi - YuKurban" />

            <div className="max-w-2xl mx-auto space-y-6">
                <div className="flex items-center justify-between border-b border-border pb-3">
                    <div>
                        <h1 className="text-xl sm:text-2xl font-bold text-green-900">Notifikasi</h1>
                        <p className="text-xs text-muted mt-0.5">Pemberitahuan tabungan, pesanan, dan pengumuman kurban</p>
                    </div>
                    {hasUnread && (
                        <button
                            type="button"
                            onClick={handleMarkAllRead}
                            className="inline-flex items-center gap-1.5 px-3 py-2 rounded-btn bg-green-50 text-green-700 font-semibold text-xs hover:bg-green-100 transition-colors"
                        >
                            <CheckCheck className="w-4 h-4" />
                            <span>Tandai Semua Dibaca</span>
                        </button>
                    )}
                </div>

                {notifications.length === 0 ? (
                    <div className="bg-white border border-border rounded-card p-10 text-center shadow-sm space-y-2">
                        <div className="w-12 h-12 rounded-full bg-green-50 text-green-600 flex items-center justify-center mx-auto">
                            <Bell className="w-6 h-6" />
                        </div>
                        <h3 className="text-sm font-bold text-text">Belum Ada Notifikasi</h3>
                        <p className="text-xs text-muted max-w-sm mx-auto">
                            Pembaruan status tagihan, reservasi hewan, dan pelaksanaan kurban Anda akan muncul di sini.
                        </p>
                        <Link
                            href="/pengumuman"
                            className="mt-2 inline-flex items-center gap-1 text-xs font-semibold text-green-600 hover:text-green-700 underline"
                        >
                            Lihat Pengumuman Musim Kurban →
                        </Link>
                    </div>
                ) : (
                    <div className="bg-white border border-border rounded-card divide-y divide-border overflow-hidden shadow-sm">
                        {notifications.map((item) => {
                            const isUnread = !item.read_at;
                            return (
                                <div
                                    key={item.id}
                                    className={`p-4 flex items-start gap-3 transition-colors ${
                                        isUnread ? 'bg-green-50/40' : 'bg-white'
                                    }`}
                                >
                                    <div className={`w-9 h-9 rounded-full flex items-center justify-center flex-shrink-0 ${
                                        isUnread ? 'bg-green-100 text-green-700' : 'bg-surface text-muted'
                                    }`}>
                                        <Info className="w-4 h-4" />
                                    </div>
                                    <div className="flex-1 min-w-0 space-y-1">
                                        <div className="flex items-center justify-between gap-2">
                                            <h4 className="text-xs font-bold text-text">{item.title}</h4>
                                            <span className="text-[10px] text-muted whitespace-nowrap">{item.created_at}</span>
                                        </div>
                                        {item.body && (
                                            <p className="text-xs text-muted leading-relaxed">{item.body}</p>
                                        )}
                                        <div className="flex items-center gap-3 pt-1">
                                            {item.url && (
                                                <Link
                                                    href={item.url}
                                                    className="inline-flex items-center gap-1 text-[11px] font-semibold text-green-600 hover:underline"
                                                >
                                                    <span>Lihat Detail</span>
                                                    <ExternalLink className="w-3 h-3" />
                                                </Link>
                                            )}
                                            {isUnread && (
                                                <button
                                                    type="button"
                                                    onClick={() => handleMarkRead(item.id)}
                                                    className="text-[11px] font-semibold text-muted hover:text-green-700"
                                                >
                                                    Tandai dibaca
                                                </button>
                                            )}
                                        </div>
                                    </div>
                                </div>
                            );
                        })}
                    </div>
                )}
            </div>
        </PenabungLayout>
    );
}
