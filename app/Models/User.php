<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable,HasApiTokens;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'phone',
        'password',
        'email',
    ];
    public function orders()
{
    return $this->hasMany(Order::class);
}

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
  protected $hidden = [
    'password',
    'remember_token',
    'otp',
    'otp_expires_at',
    'otp_attempts',
];
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
{
    return [
        'otp_expires_at' => 'datetime',
        'phone_verified_at' => 'datetime',
    ];
}
 
    public function favorites()
{
    return $this->belongsToMany(Book::class, 'favorites')
                ->withTimestamps();
}
}
