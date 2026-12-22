<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Daftar Permintaan Ruang — Paket A</title>
</head>
<body>
    <h1>Daftar Permintaan Ruang (Paket A)</h1>
    <p>Masuk sebagai <strong>{{ auth()->user()->name }}</strong> ({{ auth()->user()->role }})</p>
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit">Keluar</button>
    </form>

    <p><a href="{{ route('permintaan.create') }}">Ajukan Permintaan Ruang</a></p>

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
        <thead>
            <tr>
                <th>Kode</th>
                @if (auth()->user()->isAdmin())
                    <th>Pemohon</th>
                @endif
                <th>Ruang</th>
                <th>Catatan Pemohon</th>
                <th>Status</th>
                <th>Catatan Admin</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($permintaans as $permintaan)
                <tr>
                    <td>{{ $permintaan->kode }}</td>
                    @if (auth()->user()->isAdmin())
                        <td>{{ $permintaan->user->name }}</td>
                    @endif
                    <td>{{ $permintaan->ruang->kode }} — {{ $permintaan->ruang->nama }}</td>
                    <td>{{ $permintaan->catatan }}</td>
                    <td>{{ $permintaan->status }}</td>
                    <td>{{ $permintaan->catatan_admin ?? '-' }}</td>
                    <td>
                        <a href="{{ route('permintaan.show', $permintaan) }}">Detail</a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ auth()->user()->isAdmin() ? 7 : 6 }}">Belum ada permintaan ruang.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
