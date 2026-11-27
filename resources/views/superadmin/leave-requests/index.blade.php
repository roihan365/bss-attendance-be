<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="font-bold text-xl text-slate-800 leading-tight">
                {{ __('Persetujuan Izin, Sakit & Cuti') }}
            </h2>
            <p class="text-xs text-slate-500 mt-1">Pantau dan proses pengajuan ketidakhadiran seluruh divisi</p>
        </div>

        <form method="GET" action="{{ route('superadmin.leave-requests.index') }}" class="flex flex-wrap items-center gap-2">
            <select name="division_id" onchange="this.form.submit()" class="text-xs rounded-xl border-slate-300 py-1.5 pl-3 pr-8">
                <option value="">Semua Divisi</option>
                @foreach ($divisions as $div)
                    <option value="{{ $div->id }}" {{ request('division_id') == $div->id ? 'selected' : '' }}>{{ $div->name }}</option>
                @endforeach
            </select>
            <select name="status" onchange="this.form.submit()" class="text-xs rounded-xl border-slate-300 py-1.5 pl-3 pr-8">
                <option value="">Semua Status</option>
                <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Menunggu</option>
                <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>Disetujui</option>
                <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>Ditolak</option>
            </select>
        </form>
    </x-slot>

    <x-card title="Daftar Pengajuan Ketidakhadiran" description="Terdapat {{ $pendingCount }} pengajuan yang masih menunggu persetujuan">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
                <thead class="text-[11px] uppercase tracking-wider text-slate-400 bg-slate-50 border-b border-slate-100">
                    <tr>
                        <th class="py-3 px-4">Karyawan</th>
                        <th class="py-3 px-4">Jenis & Tanggal</th>
                        <th class="py-3 px-4">Alasan & Bukti</th>
                        <th class="py-3 px-4">Hierarki Approval</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($leaveRequests as $item)
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="py-3.5 px-4">
                                <div class="font-semibold text-slate-800">{{ $item->user?->name }}</div>
                                <div class="text-[10px] text-slate-400">{{ $item->user?->employee?->division?->name ?? '-' }} &bull; {{ $item->user?->employee?->position?->name ?? 'Staff' }}</div>
                            </td>
                            <td class="py-3.5 px-4">
                                <x-badge variant="primary">{{ $item->leaveType?->name }}</x-badge>
                                <div class="mt-1 font-mono text-[11px] text-slate-700">
                                    {{ $item->start_date->format('d M Y') }} - {{ $item->end_date->format('d M Y') }}
                                </div>
                                <div class="text-[10px] text-slate-400">{{ $item->total_days }} hari</div>
                            </td>
                            <td class="py-3.5 px-4 max-w-xs">
                                <p class="text-slate-700 line-clamp-2">{{ $item->reason }}</p>
                                @if ($media = $item->getFirstMedia('attachment'))
                                    <a href="{{ $media->getUrl() }}" target="_blank" class="inline-flex items-center gap-1 mt-1 text-[11px] font-semibold text-indigo-600 hover:underline">
                                        Lihat Lampiran ({{ $media->file_name }})
                                    </a>
                                @endif
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="space-y-1">
                                    @foreach ($item->approvals as $app)
                                        <div class="flex items-center gap-1.5 text-[11px]">
                                            <span class="w-4 h-4 rounded-full flex items-center justify-center text-[9px] font-bold
                                                {{ $app->status === 'approved' ? 'bg-emerald-100 text-emerald-700' : ($app->status === 'rejected' ? 'bg-rose-100 text-rose-700' : 'bg-slate-100 text-slate-600') }}">
                                                {{ $app->step_level }}
                                            </span>
                                            <span class="truncate max-w-[140px]">{{ $app->approver?->name }}</span>
                                            <span class="text-[10px] text-slate-400">({{ $app->status }})</span>
                                        </div>
                                    @endforeach
                                </div>
                            </td>
                            <td class="py-3.5 px-4">
                                @if ($item->status === 'approved')
                                    <x-badge variant="success">Disetujui</x-badge>
                                @elseif ($item->status === 'rejected')
                                    <x-badge variant="danger">Ditolak</x-badge>
                                @elseif ($item->status === 'cancelled')
                                    <x-badge variant="neutral">Dibatalkan</x-badge>
                                @else
                                    <x-badge variant="warning">Pending (Tahap {{ $item->current_step }})</x-badge>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-right">
                                @if ($item->status === 'pending' && $item->user_id !== auth()->id())
                                    <div class="inline-flex items-center gap-1.5">
                                        <form id="sa-approve-{{ $item->id }}" method="POST" action="{{ route('superadmin.leave-requests.process', $item) }}">
                                            @csrf
                                            <input type="hidden" name="action" value="approve" />
                                            <input type="hidden" name="notes" id="sa-approve-notes-{{ $item->id }}" value="" />
                                            <button type="button" onclick="confirmLeaveAction('sa-approve-{{ $item->id }}', 'sa-approve-notes-{{ $item->id }}', 'approve', '{{ $item->user?->name }}')" class="px-2.5 py-1.5 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 rounded-lg font-semibold transition">
                                                Setujui
                                            </button>
                                        </form>
                                        <form id="sa-reject-{{ $item->id }}" method="POST" action="{{ route('superadmin.leave-requests.process', $item) }}">
                                            @csrf
                                            <input type="hidden" name="action" value="reject" />
                                            <input type="hidden" name="notes" id="sa-reject-notes-{{ $item->id }}" value="" />
                                            <button type="button" onclick="confirmLeaveAction('sa-reject-{{ $item->id }}', 'sa-reject-notes-{{ $item->id }}', 'reject', '{{ $item->user?->name }}')" class="px-2.5 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-600 rounded-lg font-semibold transition">
                                                Tolak
                                            </button>
                                        </form>
                                    </div>
                                @else
                                    <span class="text-[11px] text-slate-400">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-10 text-center text-slate-400">Belum ada pengajuan izin.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($leaveRequests->hasPages())
            <div class="mt-4">{{ $leaveRequests->links() }}</div>
        @endif
    </x-card>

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
