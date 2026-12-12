<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\RtRwSettingRequest;
use App\Models\RtRwSetting;
use App\Services\UploadStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class RtRwSettingController extends Controller
{
    private const UPLOAD_FIELDS = [
        'signature' => 'signature_path',
        'stamp' => 'stamp_path',
        'logo' => 'logo_path',
    ];

    public function edit(): View
    {
        $settings = RtRwSetting::current();

        return view('admin.settings.edit', compact('settings'));
    }

    public function update(RtRwSettingRequest $request): RedirectResponse
    {
        $settings = RtRwSetting::current();
        $oldPaths = array_filter([
            'signature_path' => $settings->signature_path,
            'stamp_path' => $settings->stamp_path,
            'logo_path' => $settings->logo_path,
        ]);
        $newPaths = [];

        try {
            $newPaths = $this->storeUploads($request);

            DB::transaction(function () use ($request, $settings, $newPaths): void {
                $settings->fill($request->safe()->only([
                    'kelurahan',
                    'kecamatan',
                    'kota',
                    'provinsi',
                    'secretariat_address',
                    'postal_code',
                    'whatsapp',
                    'service_hours',
                    'rt_signer_name',
                    'rt_signer_position',
                    'rw_signer_name',
                    'rw_signer_position',
                    'letter_number_format',
                ]));
                $settings->rt_name = RtRwSetting::RT_NAME;
                $settings->rw_name = RtRwSetting::RW_NAME;

                foreach ($newPaths as $attribute => $path) {
                    $settings->{$attribute} = $path;
                }

                $settings->save();
            });
        } catch (Throwable $exception) {
            $this->deleteFiles(array_values($newPaths));

            throw $exception;
        }

        $this->deleteFiles(array_values(array_intersect_key($oldPaths, $newPaths)));

        return redirect()
            ->route('admin.settings.edit')
            ->with('success', 'Pengaturan RT/RW berhasil disimpan.');
    }

    /**
     * @return array<string, string>
     */
    private function storeUploads(RtRwSettingRequest $request): array
    {
        $paths = [];

        try {
            foreach (self::UPLOAD_FIELDS as $field => $attribute) {
                if (! $request->hasFile($field)) {
                    continue;
                }

                $file = $request->file($field);

                if (! $file instanceof UploadedFile) {
                    throw new RuntimeException("Unable to read the {$field} upload.");
                }

                $path = $file->store('rt-rw/settings', UploadStorage::disk());

                if (! is_string($path)) {
                    throw new RuntimeException("Unable to store the {$field} upload.");
                }

                $paths[$attribute] = $path;
            }
        } catch (Throwable $exception) {
            $this->deleteFiles(array_values($paths));

            throw $exception;
        }

        return $paths;
    }

    /**
     * @param  array<int, string>  $paths
     */
    private function deleteFiles(array $paths): void
    {
        if ($paths !== []) {
            Storage::disk(UploadStorage::disk())->delete($paths);
        }
    }
}
