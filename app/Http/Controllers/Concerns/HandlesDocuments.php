<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Document;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * "Add more" document rows: documents[i][title] + documents[i][file].
 * Files go to the private disk; they are only served through admin.documents.download.
 */
trait HandlesDocuments
{
    protected function documentRules(): array
    {
        return [
            'documents' => 'nullable|array|max:20',
            'documents.*.title' => 'nullable|string|max:150',
            'documents.*.file' => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp,doc,docx,xls,xlsx|max:' . config('crm.upload.document_max_kb'),
        ];
    }

    protected function documentMessages(): array
    {
        return [
            'documents.*.file.mimes' => __('Documents must be PDF, Word, Excel, JPG, PNG or WEBP files.'),
            'documents.*.file.max' => __('A document is too large. Maximum size is :mb MB.', ['mb' => round(config('crm.upload.document_max_kb') / 1024)]),
        ];
    }

    /** Saves the uploaded rows; a row without a title is named after its file. Returns how many were saved. */
    protected function saveDocuments(Request $request, Model $owner): int
    {
        $alias = array_search(get_class($owner), Document::OWNERS, true);
        $count = 0;
        foreach ((array) $request->input('documents', []) as $i => $row) {
            $file = $request->file("documents.$i.file");
            if (! $file || ! $file->isValid()) continue;
            $ext = strtolower($file->getClientOriginalExtension());
            if (! in_array($ext, ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'doc', 'docx', 'xls', 'xlsx'], true)) continue; // second line of defence
            $title = trim((string) ($row['title'] ?? '')) ?: Str::limit(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME), 150, '');
            $path = $file->storeAs("documents/$alias/{$owner->id}", Str::random(24) . '.' . $ext, 'private');
            Document::create([
                'documentable_type' => $alias, 'documentable_id' => $owner->id, 'title' => $title, 'disk' => 'private', 'path' => $path,
                'original_name' => Str::limit($file->getClientOriginalName(), 250, ''), 'mime' => $file->getMimeType(),
                'size' => $file->getSize(), 'uploaded_by' => $request->user()->id,
            ]);
            $count++;
        }

        return $count;
    }
}
