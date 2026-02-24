<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Models\City;
use App\Models\Country;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasName;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Permission\Traits\HasRoles;
use Spatie\Translatable\HasTranslations;

class User extends Authenticatable implements HasMedia ,FilamentUser,HasName
{
    use HasRoles,HasFactory, Notifiable , HasTranslations, InteractsWithMedia ,HasApiTokens;


    protected $guarded = [
    ];
    protected $hidden = [
        'password',
        'remember_token',
        'otp'
    ];
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'otp_created_at' => 'datetime',
    ];
    public function tickets()
    {
        return $this->hasMany(Ticket::class);
    }
    public function withdrawRequests()
    {
        return $this->morphMany(WithdrawRequest::class, 'source');
    }
    public function getFilamentName(): string
    {
        return "{$this->username}";
    }
    public function canAccessPanel(\Filament\Panel $panel): bool
    {
        return $this->hasAnyRole(['admin', 'superadmin']); // Allow only admins
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            $model->uuid = (string) Str::uuid();
        });
    }
    public function country()
    {
        return $this->belongsTo(Country::class);
    }

    public function wallet()
    {
        return $this->hasOne(Wallet::class);

    }

    public function city()
    {
        return $this->belongsTo(City::class);
    }



    public function services()
    {
        return $this->hasMany(Service::class,'celebrity_id');
    }
    public function getUserAvatar($type = "thumb")
    {
        $avatarUrl = $this->getFirstMediaUrl('avatar', $type);
        return $avatarUrl ?: config('app.default_image_avatar');
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('avatar')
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

    public function socialLinks()
    {
        return $this->hasMany(SocialLinkUser::class);
    }



}
