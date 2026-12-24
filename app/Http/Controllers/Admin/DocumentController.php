<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\HandlesDocuments;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Document;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/** Titled private documents of tenants, agreements and buildings (Building Management module) */
class DocumentController extends Controller
{
    use HandlesDocuments;

    public function store(Request $request)
    {
        $data = $request->validate([
            'owner_type' => ['required', Rule::in(array_keys(Document::OWNERS))],
            'owner_id' => ['required', 'string', 'regex:/^[a-z]{10}$/'], // the owner's unique_id
        ] + $this->documentRules(), $this->documentMessages());
        $owner = Document::OWNERS[$data['owner_type']]::where('unique_id', $data['owner_id'])->firstOrFail();

        $count = $this->saveDocuments($request, $owner);
        if ($count) ActivityLog::record('documents_uploaded', $owner, $count . ' document(s) uploaded');

        return back()->with($count ? 'success' : 'warning', $count ? __(':count document(s) uploaded.', ['count' => $count]) : __('Choose at least one file.'));
    }

    public function download(Request $request, Document $document)
    {
        abort_unless(Storage::disk($document->disk)->exists($document->path), 404);
        $name = $document->title . '.' . pathinfo((string) $document->path, PATHINFO_EXTENSION);

        // images and PDFs open in the browser; ?download=1 saves the file
        return $request->boolean('download')
            ? Storage::disk($document->disk)->download($document->path, $name)
            : Storage::disk($document->disk)->response($document->path, $name);
    }

    public function update(Request $request, Document $document)
    {
        $document->update($request->validate(['title' => 'required|string|max:150']));

        return back()->with('success', __('Saved.'));
    }

    public function destroy(Document $document)
    {
        ActivityLog::record('document_deleted', $document->documentable, 'Deleted document ' . $document->title);
        $document->delete();

        return back()->with('success', __('File deleted.'));
    }
}
