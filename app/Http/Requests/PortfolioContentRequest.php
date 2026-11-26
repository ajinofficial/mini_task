<?php
namespace App\Http\Requests;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
class PortfolioContentRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()?->role === 'admin'; }
    public function rules(): array {
        if ($this->route('kind') === 'categories') return [
            'name'=>'required|string|max:255', 'slug'=>['nullable','string','max:200','regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',Rule::unique('categories')->ignore($this->route('id'))],
            'description'=>'nullable|string|max:10000','is_active'=>'required|boolean','sort_order'=>'required|integer|min:0|max:100000'];
        return ['title'=>'required|string|max:255','icon'=>'required|string|max:80|regex:/^bi-[a-z0-9-]+$/',
            'short_description'=>'required|string|max:500','description'=>'nullable|string|max:10000','is_active'=>'required|boolean','sort_order'=>'required|integer|min:0|max:100000'];
    }
}
