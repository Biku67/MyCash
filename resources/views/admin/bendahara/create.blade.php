<x-app-layout>
@section('page-title', 'Tambah Bendahara')

<div class="max-w-3xl mx-auto space-y-6">
    <!-- Breadcrumb & Header -->
    <div class="flex items-center justify-between">
        <div>
            <div class="flex items-center gap-2 text-xs text-slate-400 mb-1">
                <a href="{{ route('admin.bendahara.index') }}" class="hover:text-slate-900 transition-colors">Kelola Bendahara</a>
                <span>/</span>
                <span class="text-slate-700 font-medium">Tambah Baru</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 font-heading tracking-tight">Tambah Bendahara</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">Buat akun bendahara baru dan tentukan penugasan kelasnya.</p>
        </div>
        <a href="{{ route('admin.bendahara.index') }}" class="py-2 px-3 text-xs font-semibold text-slate-600 bg-white border border-slate-200 rounded-xl hover:bg-slate-50 hover:text-slate-900 transition-colors shadow-sm inline-flex items-center gap-1.5">
            <span class="material-symbols-outlined text-base">arrow_back</span>
            <span>Kembali</span>
        </a>
    </div>

    <!-- Form Card -->
    <div class="card p-6 sm:p-7 border border-slate-200/80 rounded-2xl shadow-sm">
        <form method="POST" action="{{ route('admin.bendahara.store') }}" class="space-y-5">
            @csrf

            <!-- Section 1: Profil & Identitas -->
            <div>
                <h3 class="text-sm font-bold text-slate-900 font-heading mb-3.5 flex items-center gap-2">
                    <span class="material-symbols-outlined text-teal-600 text-lg">badge</span>
                    <span>Data Bendahara</span>
                </h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="name" class="block text-xs font-semibold text-slate-700 mb-1.5">Nama Lengkap <span class="text-rose-500">*</span></label>
                        <input type="text" id="name" name="name" value="{{ old('name') }}" required class="input-clean w-full px-3.5 py-2.5 text-xs sm:text-sm font-medium text-slate-800 bg-white border border-slate-200 rounded-xl" placeholder="Contoh: Muhammad Ilham">
                        @error('name') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="nis" class="block text-xs font-semibold text-slate-700 mb-1.5">NIS / NIP</label>
                        <input type="text" id="nis" name="nis" value="{{ old('nis') }}" class="input-clean w-full px-3.5 py-2.5 text-xs sm:text-sm font-mono text-slate-800 bg-white border border-slate-200 rounded-xl" placeholder="Nomor Induk Siswa/Pegawai">
                        @error('nis') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="no_hp" class="block text-xs font-semibold text-slate-700 mb-1.5">No. Handphone / WhatsApp</label>
                        <input type="text" id="no_hp" name="no_hp" value="{{ old('no_hp') }}" class="input-clean w-full px-3.5 py-2.5 text-xs sm:text-sm font-medium text-slate-800 bg-white border border-slate-200 rounded-xl" placeholder="08xxxxxxxxxx">
                        @error('no_hp') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="kode_kelas" class="block text-xs font-semibold text-slate-700 mb-1.5">Pilih Kelas <span class="text-rose-500">*</span></label>
                        <select id="kode_kelas" name="kode_kelas" required class="ui search selection dropdown input-clean w-full">
                            <option value="">-- Pilih Kelas --</option>
                            @foreach($kelasList as $kelas)
                                <option value="{{ $kelas->kode_kelas }}" {{ old('kode_kelas') === $kelas->kode_kelas ? 'selected' : '' }}>
                                    {{ $kelas->nama_kelas }} ({{ $kelas->kode_kelas }})
                                </option>
                            @endforeach
                        </select>
                        @error('kode_kelas') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            <div class="border-t border-slate-100 my-4"></div>

            <!-- Section 2: Kredensial Login -->
            <div>
                <h3 class="text-sm font-bold text-slate-900 font-heading mb-3.5 flex items-center gap-2">
                    <span class="material-symbols-outlined text-teal-600 text-lg">lock</span>
                    <span>Kredensial Akun Login</span>
                </h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="sm:col-span-2">
                        <label for="email" class="block text-xs font-semibold text-slate-700 mb-1.5">Alamat Email <span class="text-rose-500">*</span></label>
                        <input type="email" id="email" name="email" value="{{ old('email') }}" required class="input-clean w-full px-3.5 py-2.5 text-xs sm:text-sm font-medium text-slate-800 bg-white border border-slate-200 rounded-xl" placeholder="bendahara@sekolah.sch.id">
                        @error('email') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="password" class="block text-xs font-semibold text-slate-700 mb-1.5">Password <span class="text-rose-500">*</span></label>
                        <input type="password" id="password" name="password" required minlength="8" class="input-clean w-full px-3.5 py-2.5 text-xs sm:text-sm font-medium text-slate-800 bg-white border border-slate-200 rounded-xl" placeholder="Minimal 8 karakter">
                        @error('password') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="password_confirmation" class="block text-xs font-semibold text-slate-700 mb-1.5">Konfirmasi Password <span class="text-rose-500">*</span></label>
                        <input type="password" id="password_confirmation" name="password_confirmation" required minlength="8" class="input-clean w-full px-3.5 py-2.5 text-xs sm:text-sm font-medium text-slate-800 bg-white border border-slate-200 rounded-xl" placeholder="Ketik ulang password">
                    </div>
                </div>
            </div>

            <!-- Form Actions -->
            <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100 mt-6">
                <a href="{{ route('admin.bendahara.index') }}" class="px-4 py-2.5 border border-slate-200 rounded-xl text-xs sm:text-sm font-semibold text-slate-600 hover:bg-slate-50 hover:text-slate-900 transition-colors">Batal</a>
                <button type="submit" class="btn-navy py-2.5 px-6 text-xs sm:text-sm font-bold rounded-xl shadow-sm inline-flex items-center gap-2">
                    <span class="material-symbols-outlined text-base">save</span>
                    <span>Simpan Bendahara</span>
                </button>
            </div>
        </form>
    </div>
</div>
</x-app-layout>
