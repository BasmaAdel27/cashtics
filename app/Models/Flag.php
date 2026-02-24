<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Flag extends Model
{
    protected $guarded=[];

    public function submissionTask()
    {
        return $this->belongsTo(SubmissionTask::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
