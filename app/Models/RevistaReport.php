<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RevistaReport extends Model
{
    protected $fillable = [
        'field_user_id',
        'generated_by',
        'period',
        'weapon_ids',
        'weapons_count',
        'pdf_file_id',
        'docx_file_id',
    ];

    protected $casts = [
        'weapon_ids' => 'array',
    ];

    public function fieldUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'field_user_id');
    }

    public function generator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generated_by');
    }

    public function pdfFile(): BelongsTo
    {
        return $this->belongsTo(File::class, 'pdf_file_id');
    }

    public function docxFile(): BelongsTo
    {
        return $this->belongsTo(File::class, 'docx_file_id');
    }
}
