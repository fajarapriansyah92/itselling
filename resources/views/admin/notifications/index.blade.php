<x-layouts.admin title="Pusat Notifikasi">
    <div class="space-y-4">
        {{-- Compact Filter & Actions Bar --}}
        <div class="card bg-white p-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div class="flex flex-wrap items-center gap-1.5">
                @php
                    $tabs = [
                        'all' => ['label' => 'Semua', 'count' => $counts['all']],
                        'unread' => ['label' => 'Belum Dibaca', 'count' => $counts['unread']],
                        'read' => ['label' => 'Sudah Dibaca', 'count' => $counts['read']],
                    ];
                @endphp
                @foreach ($tabs as $key => $tab)
                    <a href="{{ route('admin.notifications.index', ['filter' => $key]) }}"
                       @class([
                           'inline-flex items-center gap-1.5 rounded-xl px-3 py-1.5 text-xs font-bold transition',
                           'bg-[#1B64F2] text-white shadow-sm' => $filter === $key,
                           'bg-slate-100 text-slate-600 hover:bg-slate-200/70 hover:text-slate-900' => $filter !== $key,
                       ])
                       @if ($filter === $key) style="color: #FFFFFF !important;" @endif>
                        <span>{{ $tab['label'] }}</span>
                        <span @class([
                            'rounded-full px-1.5 py-0.5 text-[10px] font-extrabold tabular-nums',
                            'bg-white/20 text-white' => $filter === $key,
                            'bg-white text-slate-700' => $filter !== $key,
                        ])>{{ $tab['count'] }}</span>
                    </a>
                @endforeach
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if ($counts['unread'] > 0)
                    <div id="page-mark-all-container">
                        <button type="button" id="page-btn-mark-all-read"
                                class="inline-flex items-center gap-1.5 rounded-xl border border-blue-200 bg-blue-50 px-3 py-1.5 text-xs font-bold text-[#1B64F2] hover:bg-[#1B64F2] hover:text-white transition cursor-pointer">
                            <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                            <span>Tandai Semua Dibaca</span>
                        </button>
                    </div>
                @endif

                @if ($counts['read'] > 0)
                    <form method="POST" action="{{ route('admin.notifications.clear-read') }}"
                          onsubmit="return confirm('Hapus semua notifikasi yang sudah dibaca?')">
                        @csrf
                        <button type="submit"
                                class="inline-flex items-center gap-1.5 rounded-xl border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-bold text-rose-600 hover:bg-rose-600 hover:text-white transition cursor-pointer">
                            <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                            </svg>
                            <span>Bersihkan Dibaca</span>
                        </button>
                    </form>
                @endif
            </div>
        </div>

        {{-- Compact Notification List inside Single Clean Card --}}
        <div class="card bg-white overflow-hidden divide-y divide-slate-100" id="page-notif-list">
            @forelse ($notifications as $notif)
                <div @class([
                    'page-notif-item flex items-center gap-3 px-4 py-3 transition hover:bg-slate-50/80',
                    'bg-blue-50/50 is-page-unread' => $notif->read_at === null,
                ])>
                    {{-- Compact Type Icon --}}
                    <div @class([
                        'size-9 shrink-0 rounded-xl flex items-center justify-center border',
                        'bg-amber-50 text-amber-600 border-amber-200' => $notif->type === 'new_order',
                        'bg-emerald-50 text-emerald-600 border-emerald-200' => $notif->type === 'payment',
                        'bg-purple-50 text-purple-600 border-purple-200' => $notif->type === 'order_received',
                        'bg-blue-50 text-[#1B64F2] border-blue-200' => $notif->type === 'order_chat',
                        'bg-slate-100 text-slate-600 border-slate-200' => ! in_array($notif->type, ['new_order', 'payment', 'order_received', 'order_chat']),
                    ])>
                        @if ($notif->type === 'new_order')
                            <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                        @elseif ($notif->type === 'payment')
                            <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        @elseif ($notif->type === 'order_chat')
                            <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
                        @elseif ($notif->type === 'order_received')
                            <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/></svg>
                        @else
                            <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                        @endif
                    </div>

                    {{-- Compact Content --}}
                    <div class="flex-1 min-w-0">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <p class="font-bold text-slate-900 text-xs sm:text-sm truncate">{{ $notif->title }}</p>
                            @if ($notif->read_at === null)
                                <span class="page-unread-pill inline-flex items-center rounded-full bg-[#1B64F2] px-1.5 py-0.5 text-[9px] font-extrabold uppercase tracking-wider text-white" style="color: #FFFFFF !important;">Baru</span>
                            @endif
                            <span class="text-[11px] text-slate-400 font-medium">· {{ $notif->created_at->diffForHumans() }}</span>
                        </div>
                        <p class="text-xs text-slate-600 mt-0.5 line-clamp-1">{{ $notif->message }}</p>
                    </div>

                    {{-- Compact Right Actions --}}
                    <div class="flex shrink-0 items-center gap-1.5">
                        @if ($notif->type === 'order_received')
                            <a href="{{ route('admin.notifications.read', $notif) }}"
                               class="inline-flex items-center gap-1 rounded-lg bg-amber-500 px-2.5 py-1.5 text-xs font-bold text-white hover:bg-amber-600 transition"
                               style="color: #FFFFFF !important;">
                                <span>Selesaikan</span>
                                <span>&rarr;</span>
                            </a>
                        @elseif ($notif->link)
                            <a href="{{ route('admin.notifications.read', $notif) }}"
                               class="inline-flex items-center gap-1 rounded-lg border border-blue-200 bg-white px-2.5 py-1 text-xs font-bold text-[#1B64F2] hover:bg-[#1B64F2] hover:text-white transition">
                                <span>Buka</span>
                                <span>&rarr;</span>
                            </a>
                        @endif

                        <form method="POST" action="{{ route('admin.notifications.destroy', $notif) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" title="Hapus notifikasi"
                                    class="inline-flex items-center justify-center size-7 rounded-lg text-slate-400 hover:bg-rose-50 hover:text-rose-600 transition cursor-pointer">
                                <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="flex flex-col items-center justify-center py-14 text-center px-4">
                    <div class="size-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mb-3">
                        <svg class="size-6" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" /></svg>
                    </div>
                    <p class="font-bold text-slate-800 text-sm">
                        @if ($filter === 'unread')
                            Semua Notifikasi Sudah Dibaca
                        @elseif ($filter === 'read')
                            Belum Ada Notifikasi yang Dibaca
                        @else
                            Belum Ada Notifikasi
                        @endif
                    </p>
                    <p class="text-xs text-slate-500 mt-1 max-w-sm">Notifikasi baru akan muncul di sini setiap kali ada pesanan baru, pembayaran masuk, atau obrolan pelanggan.</p>
                </div>
            @endforelse
        </div>

        @if ($notifications->hasPages())
            <div class="pt-1">
                {{ $notifications->links() }}
            </div>
        @endif
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const pageMarkAllBtn = document.getElementById('page-btn-mark-all-read');
            if (pageMarkAllBtn) {
                pageMarkAllBtn.addEventListener('click', async function () {
                    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                    pageMarkAllBtn.disabled = true;
                    pageMarkAllBtn.innerHTML = '<span>Memproses...</span>';

                    try {
                        const response = await fetch("{{ route('admin.notifications.read-all') }}", {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                                'X-Requested-With': 'XMLHttpRequest'
                            }
                        });

                        if (response.ok) {
                            window.location.reload();
                        } else {
                            window.location.href = "{{ route('admin.notifications.read-all') }}";
                        }
                    } catch (err) {
                        window.location.href = "{{ route('admin.notifications.read-all') }}";
                    }
                });
            }
        });
    </script>
</x-layouts.admin>
