<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="font-bold text-xl text-slate-800 leading-tight">
                {{ $canViewAll ? __('Persetujuan & Monitoring Izin (HR)') : __('Izin & Persetujuan Divisi') }}
            </h2>
            <p class="text-xs text-slate-500 mt-1">
                {{ $canViewAll ? 'Pantau pengajuan izin lintas divisi, verifikasi tahap HR, dan ajukan izin pribadi Anda' : 'Kelola persetujuan izin bawahan sekaligus ajukan izin pribadi Anda ke atasan' }}
            </p>
        </div>

        <x-badge variant="primary">{{ $canViewAll ? 'Lintas Divisi (HR)' : (Auth::user()->employee?->division?->name ?? 'Divisi') }}</x-badge>
    </x-slot>

    <div x-data="{ tab: 'pending' }" class="space-y-6">
        {{-- Tabs Navigation --}}
        <div class="flex flex-wrap gap-2 bg-white p-1.5 rounded-2xl border border-slate-200/80 shadow-xs w-fit">
            <button type="button" @click="tab = 'pending'" :class="tab === 'pending' ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'" class="px-4 py-2 rounded-xl text-xs font-semibold transition flex items-center gap-2">
                Menunggu Persetujuan Saya
                @if ($pendingApprovals->count() > 0)
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] bg-amber-400 text-slate-900 font-bold">{{ $pendingApprovals->count() }}</span>
                @endif
            </button>
            <button type="button" @click="tab = 'upcoming'" :class="tab === 'upcoming' ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'" class="px-4 py-2 rounded-xl text-xs font-semibold transition flex items-center gap-2">
                Menunggu Tahap Sebelumnya
                @if ($upcomingApprovals->count() > 0)
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] bg-slate-200 text-slate-700 font-bold">{{ $upcomingApprovals->count() }}</span>
                @endif
            </button>
            <button type="button" @click="tab = 'division'" :class="tab === 'division' ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'" class="px-4 py-2 rounded-xl text-xs font-semibold transition">
                {{ $canViewAll ? 'Semua Riwayat Izin' : 'Riwayat Divisi' }}
            </button>
            <button type="button" @click="tab = 'mine'" :class="tab === 'mine' ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'" class="px-4 py-2 rounded-xl text-xs font-semibold transition">
                Pengajuan Izin Saya
            </button>
        </div>

        {{-- Tab 1: Menunggu Persetujuan --}}
        <div x-show="tab === 'pending'" x-transition>
            <x-card title="Antrean Persetujuan Anda" description="Pengajuan izin yang saat ini berada pada giliran keputusan Anda">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs text-slate-600">
                        <thead class="text-[11px] uppercase tracking-wider text-slate-400 bg-slate-50 border-b border-slate-100">
                            <tr>
                                <th class="py-3 px-4">Karyawan</th>
                                <th class="py-3 px-4">Jenis & Tanggal</th>
                                <th class="py-3 px-4">Alasan & Bukti</th>
                                <th class="py-3 px-4">Tahap</th>
                                <th class="py-3 px-4 text-right">Keputusan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($pendingApprovals as $item)
                                <tr class="hover:bg-slate-50/70 transition">
                                    <td class="py-3.5 px-4">
                                        <div class="font-semibold text-slate-800">{{ $item->user?->employee?->full_name ?? $item->user?->name }}</div>
                                        <div class="text-[10px] text-slate-400">{{ $item->user?->employee?->division?->name ?? '-' }} &bull; {{ $item->user?->employee?->position?->name ?? 'Staff' }}</div>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <x-badge variant="primary">{{ $item->leaveType?->name }}</x-badge>
                                        <div class="mt-1 font-mono text-[11px]">{{ $item->start_date->format('d M Y') }} - {{ $item->end_date->format('d M Y') }} ({{ $item->total_days }} hari)</div>
                                    </td>
                                    <td class="py-3.5 px-4 max-w-xs">
                                        <p class="text-slate-700">{{ $item->reason }}</p>
                                        @if ($media = $item->getFirstMedia('attachment'))
                                            <a href="{{ $media->getUrl() }}" target="_blank" class="inline-block mt-1 text-[11px] font-semibold text-indigo-600 hover:underline">
                                                Lihat Lampiran
                                            </a>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <x-badge variant="warning">Tingkat {{ $item->current_step }}</x-badge>
                                    </td>
                                    <td class="py-3.5 px-4 text-right">
                                        <div class="inline-flex items-center gap-1.5">
                                            <form id="adm-approve-{{ $item->id }}" method="POST" action="{{ route('admin.leave-requests.process', $item) }}">
                                                @csrf
                                                <input type="hidden" name="action" value="approve" />
                                                <input type="hidden" name="notes" id="adm-approve-notes-{{ $item->id }}" value="" />
                                                <button type="button" onclick="confirmLeaveAction('adm-approve-{{ $item->id }}', 'adm-approve-notes-{{ $item->id }}', 'approve', '{{ $item->user?->name }}')" class="px-3 py-1.5 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 rounded-lg font-semibold transition">
                                                    Setujui
                                                </button>
                                            </form>
                                            <form id="adm-reject-{{ $item->id }}" method="POST" action="{{ route('admin.leave-requests.process', $item) }}">
                                                @csrf
                                                <input type="hidden" name="action" value="reject" />
                                                <input type="hidden" name="notes" id="adm-reject-notes-{{ $item->id }}" value="" />
                                                <button type="button" onclick="confirmLeaveAction('adm-reject-{{ $item->id }}', 'adm-reject-notes-{{ $item->id }}', 'reject', '{{ $item->user?->name }}')" class="px-3 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-600 rounded-lg font-semibold transition">
                                                    Tolak
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-10 text-center text-slate-400">Tidak ada pengajuan yang menunggu persetujuan Anda saat ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-card>
        </div>

        {{-- Tab 2: Menunggu Tahap Sebelumnya --}}
        <div x-show="tab === 'upcoming'" x-transition style="display: none;">
            <x-card title="Menunggu Persetujuan Tahap Sebelumnya" description="Pengajuan berjenjang yang akan masuk ke antrean Anda setelah tahap sebelumnya menyetujui">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs text-slate-600">
                        <thead class="text-[11px] uppercase tracking-wider text-slate-400 bg-slate-50 border-b border-slate-100">
                            <tr>
                                <th class="py-3 px-4">Karyawan</th>
                                <th class="py-3 px-4">Jenis & Tanggal</th>
                                <th class="py-3 px-4">Alasan</th>
                                <th class="py-3 px-4">Posisi Tahap Saat Ini</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($upcomingApprovals as $item)
                                <tr>
                                    <td class="py-3 px-4">
                                        <div class="font-semibold text-slate-800">{{ $item->user?->employee?->full_name ?? $item->user?->name }}</div>
                                        <div class="text-[10px] text-slate-400">{{ $item->user?->employee?->division?->name ?? '-' }}</div>
                                    </td>
                                    <td class="py-3 px-4">
                                        <x-badge variant="primary">{{ $item->leaveType?->name }}</x-badge>
                                        <span class="ml-1 font-mono text-[11px]">{{ $item->start_date->format('d M') }} - {{ $item->end_date->format('d M Y') }}</span>
                                    </td>
                                    <td class="py-3 px-4">{{ $item->reason }}</td>
                                    <td class="py-3 px-4">
                                        <div class="space-y-1">
                                            @foreach ($item->approvals as $app)
                                                <div class="flex items-center gap-1.5 text-[11px]">
                                                    <span class="font-bold text-indigo-600">T{{ $app->step_level }}:</span>
                                                    <span>{{ $app->approver?->employee?->full_name ?? $app->approver?->name }}</span>
                                                    <span class="text-[10px] text-slate-400">({{ $app->status }})</span>
                                                </div>
                                            @endforeach
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="py-8 text-center text-slate-400">Tidak ada pengajuan yang sedang menunggu tahap sebelumnya.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-card>
        </div>

        {{-- Tab 3: Riwayat Divisi / Semua Divisi --}}
        <div x-show="tab === 'division'" x-transition style="display: none;">
            <x-card :title="$canViewAll ? 'Semua Riwayat Izin Karyawan' : 'Riwayat Izin Karyawan Divisi'" :description="$canViewAll ? 'Seluruh pengajuan izin lintas divisi' : 'Seluruh pengajuan izin pada divisi Anda'">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs text-slate-600">
                        <thead class="text-[11px] uppercase tracking-wider text-slate-400 bg-slate-50 border-b border-slate-100">
                            <tr>
                                <th class="py-3 px-4">Karyawan</th>
                                <th class="py-3 px-4">Jenis & Tanggal</th>
                                <th class="py-3 px-4">Alasan</th>
                                <th class="py-3 px-4">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($divisionRequests as $item)
                                <tr>
                                    <td class="py-3 px-4">
                                        <div class="font-semibold text-slate-800">{{ $item->user?->employee?->full_name ?? $item->user?->name }}</div>
                                        <div class="text-[10px] text-slate-400">{{ $item->user?->employee?->division?->name ?? '-' }} &bull; {{ $item->user?->employee?->position?->name ?? '-' }}</div>
                                    </td>
                                    <td class="py-3 px-4">
                                        <x-badge variant="primary">{{ $item->leaveType?->name }}</x-badge>
                                        <span class="ml-1 font-mono text-[11px]">{{ $item->start_date->format('d M') }} - {{ $item->end_date->format('d M Y') }}</span>
                                    </td>
                                    <td class="py-3 px-4">{{ $item->reason }}</td>
                                    <td class="py-3 px-4">
                                        @if ($item->status === 'approved') <x-badge variant="success">Disetujui</x-badge>
                                        @elseif ($item->status === 'rejected') <x-badge variant="danger">Ditolak</x-badge>
                                        @else <x-badge variant="warning">Pending (T{{ $item->current_step }})</x-badge>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="py-8 text-center text-slate-400">Belum ada riwayat izin.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($divisionRequests->hasPages())
                    <div class="mt-4">{{ $divisionRequests->links() }}</div>
                @endif
            </x-card>
        </div>

        {{-- Tab 4: Pengajuan Izin Saya --}}
        <div x-show="tab === 'mine'" x-transition style="display: none;">
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <x-card title="Ajukan Izin Saya" description="Pengajuan Anda akan diteruskan ke {{ Auth::user()->employee?->supervisor1?->full_name ?? 'Atasan / HR' }}">
                    <form method="POST" action="{{ route('admin.leave-requests.store') }}" enctype="multipart/form-data" class="space-y-4">
                        @csrf
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Jenis Izin *</label>
                            <select name="leave_type_id" required class="w-full text-xs rounded-xl border-slate-300">
                                @foreach ($leaveTypes as $lt)
                                    <option value="{{ $lt->id }}">{{ $lt->name }} {{ $lt->requires_attachment ? '(Wajib Lampiran)' : '' }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Mulai *</label>
                                <input type="date" name="start_date" required class="w-full text-xs rounded-xl border-slate-300" />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Selesai *</label>
                                <input type="date" name="end_date" required class="w-full text-xs rounded-xl border-slate-300" />
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Alasan *</label>
                            <textarea name="reason" rows="3" required class="w-full text-xs rounded-xl border-slate-300" placeholder="Jelaskan alasan ketidakhadiran..."></textarea>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Bukti Lampiran (JPG/PNG/PDF)</label>
                            <input type="file" name="attachment" accept=".jpg,.jpeg,.png,.pdf" class="w-full text-xs text-slate-500" />
                        </div>
                        <button type="submit" class="w-full py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-xl transition">
                            Kirim Pengajuan
                        </button>
                    </form>
                </x-card>

                <div class="lg:col-span-2">
                    <x-card title="Riwayat Pengajuan Saya" description="Daftar izin yang pernah Anda ajukan">
                        <div class="space-y-3">
                            @forelse ($myRequests as $my)
                                <div class="p-3.5 rounded-xl border border-slate-100 bg-slate-50/50 flex items-center justify-between gap-3">
                                    <div>
                                        <div class="flex items-center gap-2">
                                            <x-badge variant="primary">{{ $my->leaveType?->name }}</x-badge>
                                            <span class="text-xs font-mono text-slate-700">{{ $my->start_date->format('d M Y') }} - {{ $my->end_date->format('d M Y') }}</span>
                                        </div>
                                        <p class="text-xs text-slate-600 mt-1">{{ $my->reason }}</p>
                                    </div>
                                    <div>
                                        @if ($my->status === 'approved') <x-badge variant="success">Disetujui</x-badge>
                                        @elseif ($my->status === 'rejected') <x-badge variant="danger">Ditolak</x-badge>
                                        @else <x-badge variant="warning">Menunggu (Tahap {{ $my->current_step }})</x-badge>
                                        @endif
                                    </div>
                                </div>
                            @empty
                                <p class="py-8 text-center text-xs text-slate-400">Anda belum pernah mengajukan izin.</p>
                            @endforelse
                        </div>
                    </x-card>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            function confirmLeaveAction(formId, notesInputId, action, employeeName) {
                const isApprove = action === 'approve';
                Swal.fire({
                    title: isApprove ? `Setujui izin ${employeeName}?` : `Tolak izin ${employeeName}?`,
                    input: 'textarea',
                    inputLabel: isApprove ? 'Catatan persetujuan (opsional)' : 'Alasan penolakan',
                    inputPlaceholder: 'Tuliskan catatan...',
                    icon: isApprove ? 'question' : 'warning',
                    showCancelButton: true,
                    confirmButtonColor: isApprove ? '#10b981' : '#ef4444',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: isApprove ? 'Ya, Setujui' : 'Ya, Tolak',
                    cancelButtonText: 'Batal',
                    reverseButtons: true
                }).then((result) => {
                    if (result.isConfirmed) {
                        document.getElementById(notesInputId).value = result.value || '';
                        document.getElementById(formId).submit();
                    }
                });
            }
        </script>
    @endpush
</x-app-layout>
