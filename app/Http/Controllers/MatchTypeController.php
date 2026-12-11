<?php

namespace App\Http\Controllers;

use App\Models\MatchType;
use Illuminate\Http\Request;

class MatchTypeController extends Controller
{
    public function index()
    {
        $this->authorizeMatchTypeManagement();

        $matchTypes = MatchType::orderByDesc('created_at')->get();

        return view('match-types.index', compact('matchTypes'));
    }

    public function store(Request $request)
    {
        $this->authorizeMatchTypeManagement();

        $validated = $request->validate([
            'type' => 'required|in:tournament,friendly',
            'tournament_name' => 'required_if:type,tournament|nullable|string|max:255',
        ], [
            'type.required' => 'Pilih jenis pertandingan.',
            'type.in' => 'Jenis pertandingan tidak valid.',
            'tournament_name.required_if' => 'Nama turnamen wajib diisi untuk jenis Turnamen.',
            'tournament_name.max' => 'Nama turnamen maksimal 255 karakter.',
        ]);

        MatchType::create([
            'type' => $validated['type'],
            'tournament_name' => $validated['type'] === 'tournament'
                ? $validated['tournament_name']
                : null,
        ]);

        return redirect()
            ->route('match-types.index')
            ->with('success', 'Jenis pertandingan berhasil ditambahkan.');
    }

    public function destroy(MatchType $matchType)
    {
        $this->authorizeMatchTypeManagement();
        $matchType->delete();

        return redirect()
            ->route('match-types.index')
            ->with('success', 'Jenis pertandingan berhasil dihapus. Jadwal terkait tetap tersimpan tanpa jenis pertandingan.');
    }

    private function authorizeMatchTypeManagement(): void
    {
        abort_unless(
            in_array(auth()->user()->role, ['Admin', 'Super Admin'], true),
            403
        );
    }
}
