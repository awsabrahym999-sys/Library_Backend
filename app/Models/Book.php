<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Book extends Model
{
    protected $fillable = ['title','author','stock','category_id','price','description',
    'title_ar',
'title_en',
'description_ar',
'description_en',];
    public function category(){
        return $this->belongsTo(Category::class);
    }
    public function orders()
{
    return $this->belongsToMany(
        Order::class, 'order_items'
    )->withPivot('return_date')
     ->withTimestamps();
}public function favoritedBy()
{
    return $this->belongsToMany(User::class, 'favorites')
                ->withTimestamps();
}
}
