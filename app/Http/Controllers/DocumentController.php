<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDocumentRequest;
use App\Models\Document;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Document sharing (Member 4).
 * Files live on the private "local" disk (storage/app/private) with random names,
 * so they can only be reached through download() below, which requires login.
 */
class DocumentController extends Controller
{
    public function index(Request $request): View
    {
        $q = $request->validate(['q' => ['nullable', 'string', 'max:100']])['q'] ?? null;

        $documents = Document::with('uploader') // eager load: no N+1 queries
            ->when($q, fn ($query, $q) => $query->where('title', 'ilike', "%{$q}%"))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('documents.index', ['documents' => $documents, 'q' => $q ?? '']);
    }

    public function create(): View
    {
        return view('documents.create', [
            'allowed' => Document::ALLOWED_EXTENSIONS,
            'maxMb' => Document::MAX_KB / 1024,
        ]);
    }

    public function store(StoreDocumentRequest $request): RedirectResponse
    {
        $file = $request->file('file');

        $document = $request->user()->documents()->create([
            'title' => $request->validated('title'),
            'description' => $request->validated('description'),
            'original_name' => $file->getClientOriginalName(),
            'stored_path' => $file->store('documents'), // random file name on the private disk
            'mime_type' => $file->getMimeType(),
            'size' => $file->getSize(),
        ]);

        Log::info('Document uploaded', ['document_id' => $document->id, 'user_id' => $request->user()->id, 'size' => $document->size]);

        return redirect()->route('documents.index')->with('status', 'Document uploaded.');
    }

    public function download(Request $request, Document $document): StreamedResponse
    {
        Gate::authorize('view', $document);
        abort_unless(Storage::exists($document->stored_path), 404, 'The file is missing.');

        Log::info('Document downloaded', ['document_id' => $document->id, 'user_id' => $request->user()->id]);

        return Storage::download($document->stored_path, $document->original_name);
    }

    public function destroy(Request $request, Document $document): RedirectResponse
    {
        Gate::authorize('delete', $document); // owner or admin

        $document->delete(); // the model's "deleted" event removes the file from disk

        Log::info('Document deleted', ['document_id' => $document->id, 'user_id' => $request->user()->id]);

        return back()->with('status', 'Document deleted.');
    }
}
