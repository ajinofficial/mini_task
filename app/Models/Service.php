<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Service extends Model
{
    protected $fillable = ['title','icon','short_description','description','is_active','sort_order'];
    protected $casts = ['is_active'=>'boolean'];
}
