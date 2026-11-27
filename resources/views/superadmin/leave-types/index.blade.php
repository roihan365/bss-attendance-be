<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="font-bold text-xl text-slate-800 leading-tight">
                {{ __('Jenis Izin & Alur Persetujuan Dinamis') }}
            </h2>
            <p class="text-xs text-slate-500 mt-1">Tentukan siapa saja yang wajib menyetujui pada Tingkat 1, Tingkat 2, Tingkat 3, dst. untuk setiap jenis izin</p>
        </div>
    </x-slot>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Form Tambah Jenis Izin + Step Builder --}}
        <div>
            <x-card title="Tambah Jenis Izin" description="Susun tingkat persetujuan (Step 1, Step 2, ...)">
                <form method="POST" action="{{ route('superadmin.leave-types.store') }}" class="space-y-4"
                    x-data="stepBuilder([{ approver_type: 'direct_supervisor', position_id: '', employee_id: '' }])">
                    @csrf

                    <div>
                        <label for="code" class="block text-xs font-semibold text-slate-700 mb-1">Kode *</label>
                        <input type="text" name="code" id="code" value="{{ old('code') }}" placeholder="Contoh: CUTI_KHUSUS" required class="w-full text-xs rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 uppercase" />
                    </div>

                    <div>
                        <label for="name" class="block text-xs font-semibold text-slate-700 mb-1">Nama Jenis Izin *</label>
                        <input type="text" name="name" id="name" value="{{ old('name') }}" placeholder="Contoh: Cuti Melahirkan" required class="w-full text-xs rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500" />
                    </div>

                    <label class="flex items-center gap-2 text-xs text-slate-700">
                        <input type="checkbox" name="requires_attachment" value="1" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500" />
                        Wajib lampirkan bukti (misal: Surat Dokter)
                    </label>

                    {{-- Dynamic Approval Steps --}}
                    <div class="pt-2 border-t border-slate-100 space-y-2.5">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-slate-800">Alur Persetujuan</span>
                            <button type="button" @click="addStep()" class="text-[11px] font-semibold text-indigo-600 hover:text-indigo-800">
                                + Tambah Tingkat
                            </button>
                        </div>

                        <template x-for="(step, idx) in steps" :key="idx">
                            <div class="p-3 rounded-xl border border-slate-200 bg-slate-50/70 space-y-2">
                                <div class="flex items-center justify-between">
                                    <span class="text-[11px] font-bold text-indigo-700" x-text="'Tingkat ' + (idx + 1)"></span>
                                    <button type="button" x-show="steps.length > 1" @click="removeStep(idx)" class="text-[11px] text-rose-500 hover:text-rose-700 font-medium">
                                        Hapus
                                    </button>
                                </div>

                                <select :name="`steps[${idx}][approver_type]`" x-model="step.approver_type" class="w-full text-xs rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500">
                                    @foreach ($approverTypes as $val => $label)
                                        <option value="{{ $val }}">{{ $label }}</option>
                                    @endforeach
                                </select>

                                <div x-show="step.approver_type === 'position'">
                                    <select :name="`steps[${idx}][position_id]`" x-model="step.position_id" class="w-full text-xs rounded-lg border-slate-300">
                                        <option value="">Pilih Jabatan...</option>
                                        @foreach ($positions as $pos)
                                            <option value="{{ $pos->id }}">{{ $pos->name }} (Level {{ $pos->level }})</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div x-show="step.approver_type === 'employee'">
                                    <select :name="`steps[${idx}][employee_id]`" x-model="step.employee_id" class="w-full text-xs rounded-lg border-slate-300">
                                        <option value="">Pilih Karyawan...</option>
                                        @foreach ($employees as $emp)
                                            <option value="{{ $emp->id }}">{{ $emp->full_name }} {{ $emp->position ? "({$emp->position->name})" : '' }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </template>
                    </div>

                    <button type="submit" class="w-full py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-xl shadow-sm transition">
                        Simpan Jenis Izin
                    </button>
                </form>
            </x-card>
        </div>

        {{-- Daftar & Edit Alur Persetujuan --}}
        <div class="lg:col-span-2">
            <x-card title="Daftar Jenis Ketidakhadiran & Rute Approval" description="Atur ulang siapa saja yang menyetujui di setiap tingkat">
                <div class="space-y-4">
                    @forelse ($leaveTypes as $type)
                        @php
                            $initialSteps = $type->approvalSteps->map(fn ($s) => [
                                'approver_type' => $s->approver_type,
                                'position_id' => $s->position_id ? (string) $s->position_id : '',
                                'employee_id' => $s->employee_id ? (string) $s->employee_id : '',
                            ])->values()->all();
                            if (empty($initialSteps)) {
                                $initialSteps = [['approver_type' => 'direct_supervisor', 'position_id' => '', 'employee_id' => '']];
                            }
                        @endphp

                        <div x-data="{ editing: false, ...stepBuilder(@js($initialSteps)) }" class="p-4 rounded-xl border border-slate-200/80 bg-slate-50/40">
                            <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                                <div class="space-y-2">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <x-badge variant="primary">{{ $type->code }}</x-badge>
                                        <h4 class="font-semibold text-sm text-slate-800">{{ $type->name }}</h4>
                                        @if ($type->requires_attachment)
                                            <x-badge variant="warning">Wajib Lampiran</x-badge>
                                        @endif
                                        @if (! $type->is_active)
                                            <x-badge variant="neutral">Nonaktif</x-badge>
                                        @endif
                                    </div>

                                    {{-- Visualisasi Alur Tingkat 1 -> 2 -> 3 --}}
                                    <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
                                        @forelse ($type->approvalSteps as $st)
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg bg-white border border-slate-200 text-slate-700 font-medium">
                                                <span class="text-indigo-600 font-bold">T{{ $st->step_level }}:</span>
                                                {{ $approverTypes[$st->approver_type] ?? $st->approver_type }}
                                                @if ($st->approver_type === 'position' && $st->position)
                                                    ({{ $st->position->name }})
                                                @elseif ($st->approver_type === 'employee' && $st->employee)
                                                    ({{ $st->employee->full_name }})
                                                @endif
                                            </span>
                                            @if (! $loop->last)
                                                <span class="text-slate-400">&rarr;</span>
                                            @endif
                                        @empty
                                            <span class="text-slate-400">{{ $type->approval_levels }} tingkat (otomatis hierarki)</span>
                                        @endforelse
                                    </div>

                                    <div class="text-[10px] text-slate-400">
                                        Total Pengajuan: <strong>{{ $type->leave_requests_count }}</strong>
                                    </div>
                                </div>

                                <div class="flex items-center gap-2 shrink-0">
                                    <button type="button" @click="editing = !editing" class="px-3 py-1.5 bg-white border border-slate-200 hover:border-indigo-300 text-slate-700 text-xs font-medium rounded-lg transition">
                                        <span x-text="editing ? 'Tutup' : 'Atur Alur'"></span>
                                    </button>
                                    @if ($type->leave_requests_count === 0)
                                        <form id="del-lt-{{ $type->id }}" action="{{ route('superadmin.leave-types.destroy', $type) }}" method="POST" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="button" onclick="confirmDelete('del-lt-{{ $type->id }}', 'Hapus jenis izin {{ $type->name }}?')" class="px-3 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs font-medium rounded-lg transition">
                                                Hapus
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </div>

                            {{-- Form Edit Alur --}}
                            <form x-show="editing" x-transition method="POST" action="{{ route('superadmin.leave-types.update', $type) }}" class="mt-4 pt-4 border-t border-slate-200 space-y-3">
                                @csrf
                                @method('PUT')

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Nama Jenis Izin</label>
                                        <input type="text" name="name" value="{{ $type->name }}" required class="w-full text-xs rounded-xl border-slate-300" />
                                    </div>
                                    <div class="flex items-end gap-4 pb-1.5">
                                        <label class="flex items-center gap-1.5 text-xs text-slate-700">
                                            <input type="checkbox" name="requires_attachment" value="1" {{ $type->requires_attachment ? 'checked' : '' }} class="rounded border-slate-300 text-indigo-600" />
                                            Wajib Lampiran
                                        </label>
                                        <label class="flex items-center gap-1.5 text-xs text-slate-700">
                                            <input type="checkbox" name="is_active" value="1" {{ $type->is_active ? 'checked' : '' }} class="rounded border-slate-300 text-indigo-600" />
                                            Aktif
                                        </label>
                                    </div>
                                </div>

                                <div class="space-y-2">
                                    <div class="flex items-center justify-between">
                                        <span class="text-[11px] font-bold text-slate-700">Tingkat Persetujuan</span>
                                        <button type="button" @click="addStep()" class="text-[11px] font-semibold text-indigo-600 hover:text-indigo-800">
                                            + Tambah Tingkat
                                        </button>
                                    </div>

                                    <template x-for="(step, idx) in steps" :key="idx">
                                        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 p-2.5 rounded-xl bg-white border border-slate-200">
                                            <span class="text-[11px] font-bold text-indigo-700 shrink-0 w-16" x-text="'Tingkat ' + (idx + 1)"></span>

                                            <select :name="`steps[${idx}][approver_type]`" x-model="step.approver_type" class="flex-1 text-xs rounded-lg border-slate-300">
                                                @foreach ($approverTypes as $val => $label)
                                                    <option value="{{ $val }}">{{ $label }}</option>
                                                @endforeach
                                            </select>

                                            <select x-show="step.approver_type === 'position'" :name="`steps[${idx}][position_id]`" x-model="step.position_id" class="flex-1 text-xs rounded-lg border-slate-300">
                                                <option value="">Pilih Jabatan...</option>
                                                @foreach ($positions as $pos)
                                                    <option value="{{ $pos->id }}">{{ $pos->name }}</option>
                                                @endforeach
                                            </select>

                                            <select x-show="step.approver_type === 'employee'" :name="`steps[${idx}][employee_id]`" x-model="step.employee_id" class="flex-1 text-xs rounded-lg border-slate-300">
                                                <option value="">Pilih Karyawan...</option>
                                                @foreach ($employees as $emp)
                                                    <option value="{{ $emp->id }}">{{ $emp->full_name }}</option>
                                                @endforeach
                                            </select>

                                            <button type="button" x-show="steps.length > 1" @click="removeStep(idx)" class="text-[11px] text-rose-500 hover:text-rose-700 font-semibold px-2">
                                                Hapus
                                            </button>
                                        </div>
                                    </template>
                                </div>

                                <div class="flex justify-end">
                                    <button type="submit" class="px-4 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-lg transition">
                                        Simpan Perubahan
                                    </button>
                                </div>
                            </form>
                        </div>
                    @empty
                        <div class="py-8 text-center text-xs text-slate-400">Belum ada jenis izin.</div>
                    @endforelse
                </div>
            </x-card>
        </div>
    </div>

    @push('scripts')
        <script>
            function stepBuilder(initialSteps) {
                return {
                    steps: initialSteps && initialSteps.length ? initialSteps : [{ approver_type: 'direct_supervisor', position_id: '', employee_id: '' }],
                    addStep() {
                        this.steps.push({ approver_type: 'hr', position_id: '', employee_id: '' });
                    },
                    removeStep(index) {
                        if (this.steps.length > 1) {
                            this.steps.splice(index, 1);
                        }
                    }
                }
            }
        </script>
    @endpush
</x-app-layout>
