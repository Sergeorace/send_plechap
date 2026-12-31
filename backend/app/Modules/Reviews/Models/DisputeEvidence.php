<?php

namespace App\Modules\Reviews\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DisputeEvidence extends Model
{
    // « evidence » est indénombrable pour le pluraliseur Laravel.
    protected $table = 'dispute_evidences';

    protected $fillable = ['dispute_id', 'uploaded_by', 'file_path', 'type'];

    public function dispute(): BelongsTo
    {
        return $this->belongsTo(Dispute::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
