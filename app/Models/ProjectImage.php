<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ProjectImage extends Model
{
    protected $fillable = ['image_path','alt_text','sort_order'];
    public function project() { return $this->belongsTo(Project::class); }
}
