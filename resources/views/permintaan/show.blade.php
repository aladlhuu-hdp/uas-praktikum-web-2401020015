<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Detail Permintaan {{ $permintaan->kode }} — Paket A</title>
</head>
<body>
    <h1>Detail Permintaan {{ $permintaan->kode }} (Paket A)</h1>
    <p><a href="{{ route('permintaan.index') }}">Kembali ke Daftar Permintaan</a></p>

    @if (session('status'))
        <p>{{ session('status') }}</p>
    @endif

    @if ($errors->any())
        <ul>
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif

    <table border="1" cellpadding="6" cellspacing="0">
        <tr>
            <th>Kode</th>
            <td>{{ $permintaan->kode }}</td>
        </tr>
        <tr>
            <th>Pemohon</th>
            <td>{{ $permintaan->user->name }}</td>
        </tr>
        <tr>
            <th>Ruang</th>
            <td>{{ $permintaan->ruang->kode }} — {{ $permintaan->ruang->nama }}</td>
        </tr>
        <tr>
            <th>Catatan Pemohon</th>
            <td>{{ $permintaan->catatan }}</td>
        </tr>
        <tr>
            <th>Status</th>
            <td>{{ $permintaan->status }}</td>
        </tr>
        <tr>
            <th>Catatan Admin</th>
            <td>{{ $permintaan->catatan_admin ?? '-' }}</td>
        </tr>
    </table>

    @if ($permintaan->isMenunggu() && $permintaan->user_id === auth()->id())
        <h2>Batalkan Permintaan</h2>
        <form method="POST" action="{{ route('permintaan.batal', $permintaan) }}">
            @csrf
            @method('PATCH')
            <button type="submit">Batalkan Permintaan</button>
        </form>
    @endif

    @can('kelola-permintaan')
        @if ($permintaan->isMenunggu())
            <h2>Keputusan Admin</h2>
            <form method="POST" action="{{ route('permintaan.putusan', $permintaan) }}">
                @csrf
                @method('PATCH')
                <p>
                    Keputusan:<br>
                    <label>
                        <input type="radio" name="status" value="disetujui" @checked(old('status') === 'disetujui') required>
                        disetujui
                    </label><br>
                    <label>
                        <input type="radio" name="status" value="ditolak" @checked(old('status') === 'ditolak') required>
                        ditolak
                    </label>
                </p>
                <p>
                    <label for="catatan_admin">Catatan Keputusan Admin (maksimal 200 karakter)</label><br>
                    <textarea id="catatan_admin" name="catatan_admin" rows="3" cols="40" maxlength="200" required>{{ old('catatan_admin') }}</textarea>
                </p>
                <button type="submit">Simpan Keputusan</button>
            </form>
        @else
            <p><strong>Putusan sudah final ({{ $permintaan->status }}) dan tidak dapat diproses ulang.</strong></p>
        @endif
    @endcan
</body>
</html>
