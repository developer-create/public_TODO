<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\User;

class CandidateDocument extends Model
{
    use HasFactory;

    protected $fillable = ['candidate_id', 'document_name', 'file_path', 'uploaded_by'];

    public function candidate()
    {
        return $this->belongsTo(Candidate::class);
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
