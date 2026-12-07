<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\User;

class CandidateNote extends Model
{
    use HasFactory;

    protected $fillable = ['candidate_id', 'added_by', 'note'];

    public function candidate()
    {
        return $this->belongsTo(Candidate::class);
    }

    public function adder()
    {
        return $this->belongsTo(User::class, 'added_by');
    }
}
