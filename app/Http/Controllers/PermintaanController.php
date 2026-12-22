<?php

namespace App\Http\Controllers;

use App\Models\Permintaan;
use App\Models\Ruang;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PermintaanController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $permintaans = Permintaan::with(['user', 'ruang'])
            ->when(! $user->isAdmin(), fn ($query) => $query->where('user_id', $user->id))
            ->orderBy('kode')
            ->get();

        return view('permintaan.index', compact('permintaans'));
    }

    public function create(): View
    {
        $ruangs = Ruang::orderBy('kode')->get();

        return view('permintaan.create', compact('ruangs'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ruang_id' => ['required', 'integer', 'exists:ruangs,id'],
            'catatan' => ['required', 'string', 'max:200'],
        ], [
            'ruang_id.required' => 'Ruang wajib dipilih.',
            'ruang_id.exists' => 'Ruang yang dipilih tidak ditemukan.',
            'catatan.required' => 'Catatan pemohon wajib diisi.',
            'catatan.max' => 'Catatan pemohon maksimal 200 karakter.',
        ]);

        // user_id, status awal, dan kode ditetapkan di server (tidak percaya input form)
        $permintaan = Permintaan::create([
            'kode' => Permintaan::kodeBerikutnya(),
            'user_id' => $request->user()->id,
            'ruang_id' => $data['ruang_id'],
            'catatan' => $data['catatan'],
            'status' => Permintaan::STATUS_MENUNGGU,
            'catatan_admin' => null,
        ]);

        return redirect()
            ->route('permintaan.index')
            ->with('status', "Permintaan {$permintaan->kode} berhasil dikirim.");
    }

    public function show(Request $request, Permintaan $permintaan): View
    {
        $user = $request->user();

        if (! $user->isAdmin() && $permintaan->user_id !== $user->id) {
            abort(403, 'Anda tidak berhak mengakses detail permintaan ini.');
        }

        $permintaan->load(['user', 'ruang']);

        return view('permintaan.show', compact('permintaan'));
    }

    public function batal(Request $request, Permintaan $permintaan): RedirectResponse
    {
        if ($permintaan->user_id !== $request->user()->id) {
            abort(403, 'Anda hanya dapat membatalkan permintaan milik sendiri.');
        }

        if (! $permintaan->isMenunggu()) {
            return redirect()
                ->route('permintaan.show', $permintaan)
                ->withErrors(['status' => 'Hanya permintaan berstatus menunggu yang dapat dibatalkan.']);
        }

        $permintaan->update([
            'status' => Permintaan::STATUS_DIBATALKAN,
        ]);

        return redirect()
            ->route('permintaan.index')
            ->with('status', "Permintaan {$permintaan->kode} telah dibatalkan.");
    }

    public function putusan(Request $request, Permintaan $permintaan): RedirectResponse
    {
        Gate::authorize('kelola-permintaan');

        if (! $permintaan->isMenunggu()) {
            return redirect()
                ->route('permintaan.show', $permintaan)
                ->withErrors(['status' => 'Permintaan yang sudah final tidak dapat diputuskan ulang.']);
        }

        $data = $request->validate([
            'status' => ['required', 'in:disetujui,ditolak'],
            'catatan_admin' => ['required', 'string', 'max:200'],
        ], [
            'status.required' => 'Keputusan wajib dipilih.',
            'status.in' => 'Keputusan harus disetujui atau ditolak.',
            'catatan_admin.required' => 'Catatan keputusan admin wajib diisi.',
            'catatan_admin.max' => 'Catatan keputusan admin maksimal 200 karakter.',
        ]);

        $permintaan->update([
            'status' => $data['status'],
            'catatan_admin' => $data['catatan_admin'],
        ]);

        return redirect()
            ->route('permintaan.show', $permintaan)
            ->with('status', "Keputusan untuk {$permintaan->kode} berhasil disimpan ({$data['status']}).");
    }
}
