<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Ajukan Permintaan Ruang — Paket A</title>
</head>
<body>
    <h1>Ajukan Permintaan Ruang (Paket A)</h1>
    <p><a href="{{ route('permintaan.index') }}">Kembali ke Daftar Permintaan</a></p>

    @if ($errors->any())
        <ul>
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif

    <form method="POST" action="{{ route('permintaan.store') }}">
        @csrf
        <p>
            <label for="ruang_id">Ruang</label><br>
            <select id="ruang_id" name="ruang_id" required>
                <option value="">-- Pilih Ruang --</option>
                @foreach ($ruangs as $ruang)
                    <option value="{{ $ruang->id }}" @selected((string) old('ruang_id') === (string) $ruang->id)>
                        {{ $ruang->kode }} — {{ $ruang->nama }}
                    </option>
                @endforeach
            </select>
            @error('ruang_id')
                <br><span>{{ $message }}</span>
            @enderror
        </p>

        <p>
            <label for="catatan">Catatan Pemohon (maksimal 200 karakter)</label><br>
            <textarea id="catatan" name="catatan" rows="3" cols="40" maxlength="200" required>{{ old('catatan') }}</textarea>
            @error('catatan')
                <br><span>{{ $message }}</span>
            @enderror
        </p>

        <button type="submit">Kirim Permintaan</button>
    </form>
</body>
</html>
