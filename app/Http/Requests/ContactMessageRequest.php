<?php
namespace App\Http\Requests;
use Illuminate\Foundation\Http\FormRequest;
class ContactMessageRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array { return ['name'=>'required|string|max:100','email'=>'required|email|max:255','phone'=>'nullable|string|max:30','subject'=>'required|string|max:200','message'=>'required|string|min:10|max:10000']; }
}
