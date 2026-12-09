<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\LetterTypeRequest;
use App\Models\LetterType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class LetterTypeController extends Controller
{
    public function index(): View
    {
        $letterTypes = LetterType::withCount('letterRequests')
            ->orderBy('name')
            ->paginate(10);

        return view('admin.letter-types.index', compact('letterTypes'));
    }

    public function create(): View
    {
        return view('admin.letter-types.create');
    }

    public function store(LetterTypeRequest $request): RedirectResponse
    {
        LetterType::create($request->validated());
        $this->forgetLetterTypeCache();

        return redirect()
            ->route('admin.letter-types.index')
            ->with('success', 'Jenis surat berhasil ditambahkan.');
    }

    public function edit(LetterType $letterType): View
    {
        return view('admin.letter-types.edit', compact('letterType'));
    }

    public function update(LetterTypeRequest $request, LetterType $letterType): RedirectResponse
    {
        $letterType->update($request->validated());
        $this->forgetLetterTypeCache();

        return redirect()
            ->route('admin.letter-types.index')
            ->with('success', 'Jenis surat berhasil diperbarui.');
    }

    public function destroy(LetterType $letterType): RedirectResponse
    {
        // Jenis surat yang sudah dipakai pengajuan tidak boleh dihapus.
        if ($letterType->letterRequests()->exists()) {
            return redirect()
                ->route('admin.letter-types.index')
                ->with('error', "Jenis surat \"{$letterType->name}\" tidak dapat dihapus karena sudah dipakai pada pengajuan.");
        }

        $letterType->delete();
        $this->forgetLetterTypeCache();

        return redirect()
            ->route('admin.letter-types.index')
            ->with('success', 'Jenis surat berhasil dihapus.');
    }

    private function forgetLetterTypeCache(): void
    {
        Cache::forget('letter-types.options.v2');
        Cache::forget('letter-types.count');
    }
}
