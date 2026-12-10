<x-layouts.admin title="Voucher & Promo Diskon">
    <div class="space-y-5">
        {{-- 4 Kartu KPI Ringkas (Gaya Medlio: 1 Royal Blue + 3 Putih) --}}
        <section class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
            <div style="background: linear-gradient(135deg, #1E64F0 0%, #1552D6 100%);"
                 class="bg-[#1B64F2] rounded-2xl p-4 text-white shadow-lg shadow-blue-600/20 flex flex-col justify-between">
                <div class="flex items-start justify-between gap-3">
                    <span style="color: #FFFFFF !important;" class="text-xs sm:text-sm font-bold">Total Voucher</span>
                    <div class="size-8 rounded-xl bg-white text-[#1B64F2] flex items-center justify-center shadow-xs shrink-0">
                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z"/>
                        </svg>
                    </div>
                </div>
                <div class="mt-2">
                    <p style="color: #FFFFFF !important;" class="text-2xl font-extrabold tabular-nums">{{ $stats['total'] }}</p>
                    <p style="color: #DBEAFE !important;" class="text-[11px] font-medium mt-0.5">Promo umum &amp; personal</p>
                </div>
            </div>

            <div class="card p-4 bg-white flex flex-col justify-between">
                <div class="flex items-start justify-between gap-3">
                    <span class="text-xs sm:text-sm font-bold text-slate-800">Voucher Aktif</span>
                    <div class="size-6 rounded-md bg-emerald-500 text-white flex items-center justify-center shrink-0">
                        <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                        </svg>
                    </div>
                </div>
                <div class="mt-2">
                    <p class="text-2xl font-extrabold text-emerald-600 tabular-nums">{{ $stats['active'] }}</p>
                    <p class="text-[11px] font-medium text-slate-400 mt-0.5">Siap dipakai di APK</p>
                </div>
            </div>

            <div class="card p-4 bg-white flex flex-col justify-between">
                <div class="flex items-start justify-between gap-3">
                    <span class="text-xs sm:text-sm font-bold text-slate-800">Target Personal</span>
                    <div class="size-6 rounded-md bg-[#1B64F2] text-white flex items-center justify-center shrink-0">
                        <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                        </svg>
                    </div>
                </div>
                <div class="mt-2">
                    <p class="text-2xl font-extrabold text-[#1B64F2] tabular-nums">{{ $stats['personal'] }}</p>
                    <p class="text-[11px] font-medium text-slate-400 mt-0.5">Voucher khusus pelanggan</p>
                </div>
            </div>

            <div class="card p-4 bg-white flex flex-col justify-between">
                <div class="flex items-start justify-between gap-3">
                    <span class="text-xs sm:text-sm font-bold text-slate-800">Total Dipakai</span>
                    <div class="size-6 rounded-md bg-amber-500 text-white flex items-center justify-center shrink-0">
                        <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/>
                        </svg>
                    </div>
                </div>
                <div class="mt-2">
                    <p class="text-2xl font-extrabold text-slate-900 tabular-nums">{{ $stats['total_used'] }}</p>
                    <p class="text-[11px] font-medium text-slate-400 mt-0.5">Transaksi pakai voucher</p>
                </div>
            </div>
        </section>

        {{-- Form Buat Voucher Baru --}}
        <section class="card p-5 bg-white">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                <div>
                    <h2 class="text-sm font-extrabold text-slate-900">Buat Voucher Diskon Baru</h2>
                    <p class="text-xs text-slate-400">Tentukan persentase diskon &amp; pilih target pelanggan tertentu (atau kosongkan untuk semua pelanggan).</p>
                </div>
            </div>

            @if ($errors->any())
                <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-700 font-semibold">
                    <ul class="list-disc pl-4 space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('admin.vouchers.store') }}" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-3.5">
                @csrf

                {{-- Input Kode Voucher + Tombol Generate Acak --}}
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Kode Voucher <span class="text-rose-500">*</span></label>
                    <div class="flex gap-1.5">
                        <input type="text" name="code" id="voucher-code-input" value="{{ old('code') }}"
                               placeholder="Misal: DSC20" required
                               class="field-input text-xs font-mono uppercase font-bold py-2">
                        <button type="button" onclick="generateVoucherCode()"
                                class="shrink-0 rounded-xl border border-blue-200 bg-blue-50 px-2.5 py-2 text-[11px] font-bold text-[#1B64F2] hover:bg-[#1B64F2] hover:text-white transition cursor-pointer">
                            Acak
                        </button>
                    </div>
                </div>

                {{-- Nama Promo --}}
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Nama Promo <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" value="{{ old('name') }}"
                           placeholder="Misal: Diskon Pelanggan Setia" required
                           class="field-input text-xs py-2">
                </div>

                {{-- Persentase Diskon --}}
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Diskon (%) <span class="text-rose-500">*</span></label>
                    <input type="number" name="discount_percent" value="{{ old('discount_percent', 10) }}"
                           min="1" max="90" required
                           class="field-input text-xs py-2">
                </div>

                {{-- Target Pelanggan Spesifik --}}
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Target Pelanggan</label>
                    <select name="user_id" class="field-input text-xs py-2 font-medium">
                        <option value="">🌐 Semua Pelanggan (Umum)</option>
                        @foreach ($customers as $customer)
                            <option value="{{ $customer->id }}" @selected(old('user_id') == $customer->id)>
                                👤 {{ $customer->name }} ({{ $customer->email }})
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Minimal Belanja --}}
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Minimal Belanja (Rp)</label>
                    <input type="number" name="min_order" value="{{ old('min_order', 0) }}"
                           min="0" step="1000" placeholder="0 (tanpa minimal)"
                           class="field-input text-xs py-2">
                </div>

                {{-- Maksimal Potongan --}}
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Maks. Potongan (Rp, Opsional)</label>
                    <input type="number" name="max_discount" value="{{ old('max_discount') }}"
                           min="0" step="1000" placeholder="Kosongkan jika tanpa batas"
                           class="field-input text-xs py-2">
                </div>

                {{-- Kuota Pemakaian --}}
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Kuota Pemakaian <span class="text-rose-500">*</span></label>
                    <input type="number" name="quota" value="{{ old('quota', 10) }}"
                           min="1" required
                           class="field-input text-xs py-2">
                </div>

                {{-- Berlaku Sampai --}}
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Berlaku Sampai (Opsional)</label>
                    <input type="datetime-local" name="expires_at" value="{{ old('expires_at') }}"
                           class="field-input text-xs py-2">
                </div>

                <div class="md:col-span-2 lg:col-span-4 flex justify-end pt-1">
                    <button type="submit"
                            style="color: #FFFFFF !important;"
                            class="inline-flex items-center gap-2 rounded-xl bg-[#1B64F2] px-5 py-2.5 text-xs font-extrabold text-white shadow-md shadow-blue-600/20 hover:bg-blue-700 transition cursor-pointer">
                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                        </svg>
                        <span>Simpan &amp; Terbitkan Voucher</span>
                    </button>
                </div>
            </form>
        </section>

        {{-- Daftar Voucher Promo --}}
        <section class="card bg-white overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h2 class="text-sm font-extrabold text-slate-900">Daftar Voucher Terdaftar</h2>
                    <p class="text-xs text-slate-400">Voucher aktif langsung muncul otomatis di aplikasi mobile pelanggan sesuai targetnya.</p>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-slate-500 uppercase text-[10px] font-extrabold tracking-wider border-b border-slate-100">
                        <tr>
                            <th class="px-4 py-3">Kode &amp; Nama Promo</th>
                            <th class="px-4 py-3">Diskon</th>
                            <th class="px-4 py-3">Target Pelanggan</th>
                            <th class="px-4 py-3">Syarat &amp; Kuota</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($vouchers as $voucher)
                            @php
                                $isExpired = $voucher->expires_at !== null && $voucher->expires_at->isPast();
                                $isExhausted = $voucher->used_count >= $voucher->quota;
                            @endphp
                            <tr class="hover:bg-slate-50/70 transition">
                                <td class="px-4 py-3">
                                    <span class="inline-flex items-center rounded-lg bg-blue-50 border border-blue-200 px-2.5 py-1 font-mono text-xs font-extrabold text-[#1B64F2]">
                                        {{ $voucher->code }}
                                    </span>
                                    <p class="font-bold text-slate-800 mt-1">{{ $voucher->name }}</p>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <span class="text-base font-extrabold text-emerald-600">{{ $voucher->discount_percent }}%</span>
                                    @if ($voucher->max_discount)
                                        <p class="text-[11px] text-slate-400">Maks Rp {{ number_format((float) $voucher->max_discount, 0, ',', '.') }}</p>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    @if ($voucher->targetUser)
                                        <span class="inline-flex items-center gap-1 rounded-full bg-purple-50 border border-purple-200 px-2.5 py-0.5 text-[11px] font-bold text-purple-700">
                                            👤 {{ $voucher->targetUser->name }}
                                        </span>
                                        <p class="text-[10px] text-slate-400 mt-0.5">{{ $voucher->targetUser->email }}</p>
                                    @else
                                        <span class="inline-flex items-center gap-1 rounded-full bg-slate-100 border border-slate-200 px-2.5 py-0.5 text-[11px] font-bold text-slate-600">
                                            🌐 Semua Pelanggan
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <p class="font-bold text-slate-700">Kuota: {{ $voucher->used_count }} / {{ $voucher->quota }}</p>
                                    <p class="text-[11px] text-slate-400">
                                        Min. Rp {{ number_format((float) $voucher->min_order, 0, ',', '.') }}
                                        @if ($voucher->expires_at)
                                            · s/d {{ $voucher->expires_at->translatedFormat('d M Y H:i') }}
                                        @endif
                                    </p>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    @if (! $voucher->is_active)
                                        <span class="rounded-full bg-slate-100 border border-slate-200 px-2.5 py-0.5 text-[10px] font-extrabold text-slate-500">NONAKTIF</span>
                                    @elseif ($isExpired)
                                        <span class="rounded-full bg-amber-50 border border-amber-200 px-2.5 py-0.5 text-[10px] font-extrabold text-amber-700">KADALUARSA</span>
                                    @elseif ($isExhausted)
                                        <span class="rounded-full bg-rose-50 border border-rose-200 px-2.5 py-0.5 text-[10px] font-extrabold text-rose-700">KUOTA HABIS</span>
                                    @else
                                        <span class="rounded-full bg-emerald-50 border border-emerald-200 px-2.5 py-0.5 text-[10px] font-extrabold text-emerald-700">AKTIF</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <form method="POST" action="{{ route('admin.vouchers.toggle', $voucher) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit"
                                                    class="rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-[11px] font-bold text-slate-700 hover:bg-slate-100 transition cursor-pointer">
                                                {{ $voucher->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.vouchers.destroy', $voucher) }}"
                                              onsubmit="return confirm('Hapus voucher {{ $voucher->code }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1 text-[11px] font-bold text-rose-600 hover:bg-rose-600 hover:text-white transition cursor-pointer">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-12 text-center text-slate-400">
                                    Belum ada voucher promo. Buat voucher pertama Anda lewat form di atas!
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($vouchers->hasPages())
                <div class="px-5 py-3 border-t border-slate-100">
                    {{ $vouchers->links() }}
                </div>
            @endif
        </section>
    </div>

    <script>
        // Helper untuk membuat kode voucher unik secara acak (contoh: DSC-4821)
        function generateVoucherCode() {
            const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
            let suffix = '';
            for (let i = 0; i < 5; i++) {
                suffix += chars.charAt(Math.floor(Math.random() * chars.length));
            }
            document.getElementById('voucher-code-input').value = 'DSC-' + suffix;
        }
    </script>
</x-layouts.admin>
