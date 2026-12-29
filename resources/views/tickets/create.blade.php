@extends('layouts.app')

@section('title', 'Buat tiket')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <a href="{{ route('tickets.index') }}" class="small text-decoration-none">← Kembali ke tiket</a>
        <div class="content-card p-4 p-md-5 mt-3">
            <span class="eyebrow">TIKET BARU</span>
            <h1 class="h2 fw-bold mt-2">Ceritakan kendala Anda</h1>
            <p class="text-secondary mb-4">Sertakan detail yang membantu petugas memahami masalah. Jangan tuliskan kata sandi atau kode OTP.</p>
            <form method="POST" action="{{ route('tickets.store') }}" enctype="multipart/form-data">
                @csrf
                <div class="mb-3">
                    <label class="form-label" for="subject">Subjek</label>
                    <input class="form-control" id="subject" name="subject" type="text" value="{{ old('subject') }}" maxlength="160" required>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-sm-6">
                        <label class="form-label" for="category">Kategori</label>
                        <select class="form-select" id="category" name="category" required>
                            <option value="technical">Masalah teknis</option><option value="account">Akun</option><option value="access">Akses</option><option value="billing">Tagihan</option><option value="general">Lainnya</option>
                        </select>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label" for="priority">Prioritas</label>
                        <select class="form-select" id="priority" name="priority" required>
                            <option value="normal">Normal</option><option value="low">Rendah</option><option value="high">Tinggi</option>
                        </select>
                    </div>
                </div>
                <div class="mb-4">
                    <label class="form-label" for="description">Deskripsi</label>
                    <textarea class="form-control" id="description" name="description" rows="7" maxlength="10000" required>{{ old('description') }}</textarea>
                </div>
                <div class="mb-4">
                    <label class="form-label" for="document">Lampirkan dokumen (opsional)</label>
                    <input class="form-control" id="document" name="document" type="file" accept=".pdf,.png,.jpg,.jpeg,.txt,application/pdf,image/png,image/jpeg,text/plain">
                    <div class="form-text">PDF, PNG, JPG, JPEG, atau TXT. Maksimal 10 MB. Dokumen disimpan secara privat.</div>
                </div>
                <button class="btn btn-primary px-4" type="submit">Kirim tiket</button>
            </form>
        </div>
    </div>
</div>
@endsection
