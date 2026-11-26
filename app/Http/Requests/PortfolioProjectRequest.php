<?php
namespace App\Http\Requests;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
class PortfolioProjectRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()?->role === 'admin'; }
    public function rules(): array {
        return [
            'title'=>'required|string|max:255', 'slug'=>['nullable','string','max:200','regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',Rule::unique('projects')->ignore($this->route('project'))],
            'category_id'=>'required|exists:categories,id','short_description'=>'required|string|max:500',
            'description'=>'required|string|max:50000','challenges'=>'nullable|string|max:50000','solutions'=>'nullable|string|max:50000',
            'features'=>'nullable|string|max:50000','results'=>'nullable|string|max:50000','client_name'=>'nullable|string|max:255',
            'technologies'=>'nullable|string|max:1000','project_url'=>'nullable|url:http,https|max:2048',
            'thumbnail'=>'nullable|image|mimes:jpeg,jpg,png,webp|max:2048',
            'gallery'=>'nullable|array|max:12','gallery.*'=>'image|mimes:jpeg,jpg,png,webp|max:2048',
            'status'=>['required',Rule::in(['draft','published'])], 'is_featured'=>'sometimes|boolean','sort_order'=>'required|integer|min:0|max:100000',
            'seo_title'=>'nullable|string|max:255','seo_description'=>'nullable|string|max:500',
        ];
    }
}
