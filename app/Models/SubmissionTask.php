<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class SubmissionTask extends Model implements HasMedia
{
    use InteractsWithMedia;
    protected $guarded=[];
    public function task()
    {
        return $this->belongsTo(Task::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);

    }

    public function taskAnswer()
    {
        return $this->belongsTo(TaskAnswer::class, 'answer_id');
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('submittedTask_img')
            ->singleFile();
    }

    public function registerMediaConversions(Media $media = null): void
    {
        $this
            ->addMediaConversion('tiny')
            ->fit(Fit::Max, 120, 120)
            ->width(120)
            ->format('webp')
            ->nonQueued();

        $this
            ->addMediaConversion('thumb')
            ->fit(Fit::Max, 350, 1000)
            ->width(350)
            ->format('webp')
            ->nonQueued();

        $this
            ->addMediaConversion('original')
            ->fit(Fit::Max, 1200, 10000)
            ->width(1200)
            ->format('webp')
            ->nonQueued();

    }
    public function correctAnswer()
    {
        return $this->hasOne(TaskAnswer::class, 'task_id', 'task_id')
            ->where('correct', true);
    }
}
