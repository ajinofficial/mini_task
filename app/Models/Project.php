<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Project extends Model
{
    protected $fillable = ['user_id','category_id','title','slug','short_description','description','challenges','solutions','features','results','client_name','technologies','project_url','thumbnail','status','is_featured','sort_order','seo_title','seo_description','published_at'];
    protected $casts = ['technologies'=>'array','is_featured'=>'boolean','published_at'=>'datetime'];
    public function user() { return $this->belongsTo(User::class); }
    public function category() { return $this->belongsTo(Category::class); }
    public function images() { return $this->hasMany(ProjectImage::class)->orderBy('sort_order'); }
    public function scopePublished($query) { return $query->where('status', 'published'); }
    public function getImageUrlAttribute(): string { return $this->thumbnail ? asset('storage/'.$this->thumbnail) : asset('images/project-placeholder.svg'); }
}
