<?php

namespace Modules\ManagementDiscussion\Entities;

use App\User;
use Illuminate\Database\Eloquent\Model;

class MdDiscussionNote extends Model
{
    protected $table = 'md_discussion_notes';

    protected $guarded = ['id'];

    public function discussion()
    {
        return $this->belongsTo(MdDiscussion::class, 'md_discussion_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
