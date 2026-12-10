<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\LetterTypeRequest;
use App\Models\LetterType;
use Illuminate\Http\RedirectResponse;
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

        return redirect()
            ->route('admin.letter-types.index')
            ->with('success', 'Jenis surat berhasil diperbarui.');
    }

    public function toggleStatus(LetterType $letterType): RedirectResponse
    {
        $letterType->update(['is_active' => ! $letterType->is_active]);

        $status = $letterType->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()
            ->route('admin.letter-types.index')
            ->with('success', "Jenis surat berhasil {$status}.");
    }

    public function destroy(LetterType $letterType): RedirectResponse
    {
        if ($letterType->letterRequests()->exists()) {
            return redirect()
                ->route('admin.letter-types.index')
                ->with('error', "Jenis surat \"{$letterType->name}\" sudah memiliki pengajuan. Nonaktifkan jenis surat ini, jangan menghapusnya.");
        }

        $letterType->delete();

        return redirect()
            ->route('admin.letter-types.index')
            ->with('success', 'Jenis surat berhasil dihapus.');
    }
}
