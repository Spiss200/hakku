<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreEvidenceRequest;
use App\Models\DisputeCase;
use App\Models\Evidence;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EvidenceController extends Controller
{
    public function store(StoreEvidenceRequest $request, string $caseNumber): RedirectResponse
    {
        $case = DisputeCase::query()->where('case_number', $caseNumber)->firstOrFail();
        Gate::authorize('update', $case);

        $data = $request->validated();
        $filePath = null;
        $originalName = null;
        $mime = null;

        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $originalName = $file->getClientOriginalName();
            $mime = $file->getClientMimeType();
            $hashedName = Str::random(40).'.'.($file->extension() ?: 'bin');
            $filePath = $file->storeAs("evidence/{$case->id}", $hashedName, 'local');
        }

        Evidence::query()->create([
            'dispute_case_id' => $case->id,
            'user_id' => $request->user()->id,
            'kind' => $data['kind'],
            'title' => $data['title'],
            'original_filename' => $originalName,
            'mime_type' => $mime,
            'file_path' => $filePath,
            'raw_text' => $data['raw_text'] ?? null,
            'masked_text' => $data['raw_text'] ?? null,
        ]);

        return redirect()
            ->route('cases.show', $case->case_number)
            ->with('success', "Bukti '{$data['title']}' berhasil ditambahkan.");
    }

    public function download(string $caseNumber, Evidence $evidence): StreamedResponse
    {
        $case = DisputeCase::query()->where('case_number', $caseNumber)->firstOrFail();
        Gate::authorize('downloadEvidence', $case);

        abort_unless((int) $evidence->dispute_case_id === (int) $case->id, 404);
        abort_unless(! empty($evidence->file_path) && Storage::disk('local')->exists($evidence->file_path), 404);

        $downloadName = $evidence->original_filename ?: basename($evidence->file_path);

        return Storage::disk('local')->download($evidence->file_path, $downloadName);
    }
}
