<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Task extends Model implements HasMedia
{
    use InteractsWithMedia;
    protected $guarded=[];

    protected static function booted()    {
        static::deleting(function ($task) {
            $task->withdrawRequests()->delete();
            $task->taskAnswers()->delete();
            $task->submissions()->delete();
            $task->favorites()->delete();
        });
    }


    public function withdrawRequests()
    {
        return $this->morphMany(WithdrawRequest::class, 'source');
    }

    public function user()
    {
        return $this->belongsTo(User::class,'user_id');
    }

    public function country()
    {
        return $this->belongsTo(Country::class,'country_id');
    }

    public function social()
    {
        return $this->belongsTo(Social::class,'social_id');
    }

    public function ServiceName()
    {
        return $this->belongsTo(ServiceName::class,'service_name_id');
    }

    public function ageRange()
    {
        return $this->belongsTo(AgeRange::class,'ageRange_id');
    }

    public function favorites()
    {
        return $this->hasMany(Favourite::class);
    }

    public function taskAnswers()
    {
        return $this->hasMany(TaskAnswer::class);
    }

    public function correctSubmissions()
    {
        return $this->hasMany(SubmissionTask::class)->where('status', 'completed');
    }

    public function submissions()
    {
        return $this->hasMany(SubmissionTask::class);
    }
}
