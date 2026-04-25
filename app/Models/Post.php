<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Cviebrock\EloquentSluggable\Sluggable;
use Spatie\Tags\HasTags;
class Post extends Model
{
    //
    use HasFactory;
    use SoftDeletes;
    use Sluggable;
    use HasTags;
    protected $fillable = ['title', 'description', 'user_id', 'slug', 'image'];
    public function user(){
        return $this->belongsTo(User::class);
    }

    public function sluggable(): array
    {
        return [
            'slug' => [
                'source' => 'title'
            ]
        ];
    }
    
    
public function comments(){
    return $this->hasMany(Comment::class);  
}
}