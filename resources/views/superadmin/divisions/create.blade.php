<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="font-bold text-xl text-slate-800 leading-tight">
                {{ __('Tambah Divisi Baru') }}
            </h2>
            <p class="text-xs text-slate-500 mt-1">Daftarkan unit kerja / departemen baru dalam struktur perusahaan</p>
        </div>

        <a href="{{ route('superadmin.divisions.index') }}" class="text-xs font-medium text-slate-500 hover:text-slate-800 transition">
            &larr; Kembali ke Daftar Divisi
        </a>
    </x-slot>

    <div class="max-w-2xl">
        <x-card title="Form Divisi Baru" description="Isi data divisi dengan lengkap">
            <form method="POST" action="{{ route('superadmin.divisions.store') }}" class="space-y-4">
                @csrf

                <div>
                    <label for="code" class="block text-xs font-semibold text-slate-700 mb-1">Kode Divisi *</label>
                    <input type="text" name="code" id="code" value="{{ old('code') }}" placeholder="Contoh: IT, HRD, OPR" required class="w-full text-xs rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 uppercase" />
                    @error('code')
                        <p class="text-rose-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="name" class="block text-xs font-semibold text-slate-700 mb-1">Nama Divisi *</label>
                    <input type="text" name="name" id="name" value="{{ old('name') }}" placeholder="Contoh: Teknologi Informasi & Sistem" required class="w-full text-xs rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500" />
                    @error('name')
                        <p class="text-rose-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="description" class="block text-xs font-semibold text-slate-700 mb-1">Deskripsi Divisi</label>
                    <textarea name="description" id="description" rows="3" placeholder="Uraian tanggung jawab atau keterangan divisi..." class="w-full text-xs rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500">{{ old('description') }}</textarea>
                    @error('description')
                        <p class="text-rose-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                    <a href="{{ route('superadmin.divisions.index') }}" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-medium rounded-xl transition">
                        Batal
                    </a>
                    <button type="submit" class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-xl shadow-sm transition">
                        Simpan Divisi
                    </button>
                </div>
            </form>
        </x-card>
    </div>
</x-app-layout>
