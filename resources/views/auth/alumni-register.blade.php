@extends('layouts.auth_public')

@section('title', 'Pendaftaran Akun Alumni')
@section('max-width', '780px')

@section('content')
    <div class="card-head">
        <span class="card-badge"><i class="fas fa-user-graduate"></i> Khusus Alumni UINSSC</span>
        <h1>Daftar Akun Alumni SIPALA</h1>
        <p>Ajukan aktivasi akun layanan alumni dengan mengunggah bukti kelulusan. Admin akan memverifikasi data Anda sebelum akun dapat digunakan.</p>
    </div>

    @if($errors->any())
        <div class="alert-box alert-error" role="alert">
            <i class="fas fa-circle-exclamation"></i>
            <div>{{ $errors->first() }}</div>
        </div>
    @elseif(request()->query('upload_error') === 'too_large')
        @php
            $rawSize = request()->query('size');
            $rawLimit = request()->query('limit');
            $sizeLabel = is_numeric($rawSize) ? number_format((float) $rawSize, 1, ',', '.') . ' MB' : null;
            $limitNum = is_numeric($rawLimit) ? (float) $rawLimit : 40.0;
            $limitLabel = fmod($limitNum, 1.0) === 0.0
                ? number_format($limitNum, 0, ',', '.') . ' MB'
                : number_format($limitNum, 1, ',', '.') . ' MB';
        @endphp
        <div class="alert-box alert-error" role="alert">
            <i class="fas fa-circle-exclamation"></i>
            <div>
                <strong>Gagal Mengunggah Berkas:</strong>
                @if($sizeLabel)
                    Ukuran berkas yang dikirim ({{ $sizeLabel }}) melebihi batas maksimal server ({{ $limitLabel }}).
                @else
                    Ukuran berkas melebihi batas maksimal server ({{ $limitLabel }}).
                @endif
                Unggah berkas PDF, JPG, JPEG, atau PNG dengan ukuran maksimal 2 MB.
            </div>
        </div>
    @endif

    <form id="alumniRegisterForm" method="POST" action="{{ route('alumni.register.submit') }}" enctype="multipart/form-data">
        @csrf

        <div class="form-grid">
            <div class="form-group">
                <label class="form-label" for="nim">NIM Saat Kuliah <span class="required">*</span></label>
                <input type="text" id="nim" name="nim" class="form-input @error('nim') is-invalid @enderror"
                    value="{{ old('nim') }}" placeholder="Contoh: 2108102029" required autofocus>
                @error('nim')<div class="field-error">{{ $message }}</div>@enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="nama">Nama Lengkap (Sesuai Ijazah) <span class="required">*</span></label>
                <input type="text" id="nama" name="nama" class="form-input @error('nama') is-invalid @enderror"
                    value="{{ old('nama') }}" placeholder="Masukkan nama lengkap" required>
                @error('nama')<div class="field-error">{{ $message }}</div>@enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="program_study_id">Program Studi <span class="required">*</span></label>
                @php
                    $levelGroups = [
                        'S1'  => 'Program Sarjana (S1)',
                        'PJJ' => 'Program Pendidikan Jarak Jauh (PJJ)',
                        'PPG' => 'Program Profesi (PPG)',
                        'S2'  => 'Program Magister (S2)',
                        'S3'  => 'Program Doktoral (S3)',
                    ];
                    $groupedProdi = $programStudies->groupBy('level');
                @endphp
                <select id="program_study_id" name="program_study_id" class="form-select @error('program_study_id') is-invalid @enderror" required>
                    <option value="">-- Pilih Program Studi --</option>
                    @foreach($levelGroups as $levelKey => $levelLabel)
                        @if($groupedProdi->has($levelKey))
                            <optgroup label="{{ $levelLabel }}">
                                @foreach($groupedProdi->get($levelKey) as $prodi)
                                    <option value="{{ $prodi->id }}" {{ old('program_study_id') == $prodi->id ? 'selected' : '' }}>
                                        Prodi {{ $prodi->name }} ({{ $prodi->level }})
                                    </option>
                                @endforeach
                            </optgroup>
                        @endif
                    @endforeach
                </select>
                @error('program_study_id')<div class="field-error">{{ $message }}</div>@enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="tahun_lulus">Tahun Lulus / Wisuda <span class="required">*</span></label>
                <input type="number" id="tahun_lulus" name="tahun_lulus" class="form-input @error('tahun_lulus') is-invalid @enderror"
                    value="{{ old('tahun_lulus') }}" min="1970" max="{{ date('Y') }}" placeholder="Contoh: 2024" required>
                @error('tahun_lulus')<div class="field-error">{{ $message }}</div>@enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="email">Email Pribadi Aktif <span class="required">*</span></label>
                <input type="email" id="email" name="email" class="form-input @error('email') is-invalid @enderror"
                    value="{{ old('email') }}" placeholder="nama@email.com" required>
                <div class="form-hint">Digunakan untuk login dan menerima notifikasi verifikasi/reset sandi.</div>
                @error('email')<div class="field-error">{{ $message }}</div>@enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="no_hp">Nomor HP / WhatsApp Aktif <span class="required">*</span></label>
                <input type="text" id="no_hp" name="no_hp" class="form-input @error('no_hp') is-invalid @enderror"
                    value="{{ old('no_hp') }}" placeholder="08xxxxxxxxxx" required>
                @error('no_hp')<div class="field-error">{{ $message }}</div>@enderror
            </div>

            <div class="form-group col-span-2">
                <label class="form-label" for="proof_file">Bukti Kelulusan (Ijazah / SKL / Transkrip Nilai) <span class="required">*</span></label>
                <div class="upload-box" id="alumniUploadBox">
                    <input type="file" id="proof_file" name="proof_file" accept=".pdf,.jpg,.jpeg,.png" required onchange="validateAlumniProofFile(this)">
                    <div class="form-hint">Format: PDF, JPG, JPEG, atau PNG (maksimal 2 MB). Berkas disimpan aman secara privat hanya untuk verifikasi Admin.</div>
                </div>
                <div id="alumniProofError" class="field-error" role="alert" style="display: none;"></div>
                @error('proof_file')<div class="field-error">{{ $message }}</div>@enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="password">Kata Sandi Akun <span class="required">*</span></label>
                <div class="input-wrapper">
                    <input type="password" id="password" name="password" class="form-input @error('password') is-invalid @enderror"
                        style="padding-right: 42px;" placeholder="Minimal 8 karakter" required autocomplete="new-password">
                    <button type="button" class="toggle-password" onclick="toggleVis('password', this)" tabindex="-1">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
                @error('password')<div class="field-error">{{ $message }}</div>@enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="password_confirmation">Konfirmasi Kata Sandi <span class="required">*</span></label>
                <div class="input-wrapper">
                    <input type="password" id="password_confirmation" name="password_confirmation" class="form-input"
                        style="padding-right: 42px;" placeholder="Ulangi kata sandi" required autocomplete="new-password">
                    <button type="button" class="toggle-password" onclick="toggleVis('password_confirmation', this)" tabindex="-1">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
            </div>
        </div>

        <button type="submit" class="btn-submit" style="margin-top: 22px;">
            <i class="fas fa-paper-plane"></i> Kirim Pendaftaran Alumni
        </button>
    </form>

    <div class="foot-links">
        <span>Sudah mendaftar? <a href="{{ route('alumni.status') }}">Cek Status Verifikasi</a></span>
        <span>Sudah punya akun aktif? <a href="{{ route('login') }}">Masuk ke SIPALA</a></span>
    </div>
@endsection

@push('scripts')
<script>
    function toggleVis(id, btn) {
        const input = document.getElementById(id);
        const icon = btn.querySelector('i');
        if (input.type === 'password') {
            input.type = 'text';
            icon.classList.replace('fa-eye', 'fa-eye-slash');
        } else {
            input.type = 'password';
            icon.classList.replace('fa-eye-slash', 'fa-eye');
        }
    }

    function formatAlumniFileSize(bytes) {
        if (bytes >= 1048576) return (bytes / 1048576).toFixed(1).replace('.', ',') + ' MB';
        if (bytes >= 1024) return Math.round(bytes / 1024) + ' KB';
        return bytes + ' B';
    }

    function validateAlumniProofFile(input) {
        const allowedExts = ['pdf', 'jpg', 'jpeg', 'png'];
        const maxBytes = 2 * 1024 * 1024;
        const errEl = document.getElementById('alumniProofError');
        const boxEl = document.getElementById('alumniUploadBox');

        if (!input.files || input.files.length === 0) {
            errEl.style.display = 'none';
            errEl.textContent = '';
            boxEl.style.borderColor = '';
            return true;
        }

        const file = input.files[0];
        const ext = file.name.includes('.') ? file.name.split('.').pop().trim().toLowerCase() : '';
        const extLabel = ext ? `.${ext}` : 'tanpa ekstensi';
        const badFormat = !ext || !allowedExts.includes(ext);
        const tooBig = file.size > maxBytes;
        let msg = '';

        if (badFormat && tooBig) {
            msg = `Dilarang mengunggah berkas "${file.name}" (${extLabel}) — hanya boleh PDF, JPG, JPEG, atau PNG, dan ukurannya ${formatAlumniFileSize(file.size)} melebihi batas maksimal 2 MB.`;
        } else if (badFormat) {
            msg = `Dilarang mengunggah berkas "${file.name}" (${extLabel}). Format yang diizinkan hanya: PDF, JPG, JPEG, atau PNG.`;
        } else if (tooBig) {
            msg = `Ukuran berkas "${file.name}" (${formatAlumniFileSize(file.size)}) melebihi batas maksimal 2 MB.`;
        }

        if (msg) {
            input.value = '';
            boxEl.style.borderColor = '#D8463B';
            errEl.textContent = msg;
            errEl.style.display = 'block';
            return false;
        }

        errEl.style.display = 'none';
        errEl.textContent = '';
        boxEl.style.borderColor = '';
        return true;
    }

    const alumniForm = document.getElementById('alumniRegisterForm');
    if (alumniForm) {
        alumniForm.addEventListener('submit', function(e) {
            const proofInput = document.getElementById('proof_file');
            if (proofInput && !validateAlumniProofFile(proofInput)) {
                e.preventDefault();
            }
        });
    }
</script>
@endpush

