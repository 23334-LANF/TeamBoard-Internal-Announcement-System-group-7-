<?php

namespace App\Models;

use Database\Factories\DocumentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Number;

class Document extends Model
{
    /** @use HasFactory<DocumentFactory> */
    use HasFactory;

    /** Allowed upload types. Used by the form request and shown on the upload page. */
    public const ALLOWED_EXTENSIONS = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'png', 'jpg'];

    /** Maximum upload size in kilobytes (10 MB). */
    public const MAX_KB = 10240;

    // NOT user_id: the uploader is always the logged-in user
    protected $fillable = ['title', 'description', 'original_name', 'stored_path', 'mime_type', 'size'];

    protected static function booted(): void
    {
        // Remove the file from disk whenever the row is deleted
        static::deleted(fn (Document $document) => Storage::delete($document->stored_path));
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function readableSize(): string
    {
        return Number::fileSize($this->size, precision: 1);
    }

    public function extension(): string
    {
        return strtoupper(pathinfo($this->original_name, PATHINFO_EXTENSION));
    }
}
