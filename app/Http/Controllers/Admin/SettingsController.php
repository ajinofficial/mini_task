<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\PortfolioImageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;
class SettingsController extends Controller
{
    public function edit() { return view('admin.settings',['settings'=>Setting::values()]); }
    public function update(Request $request, PortfolioImageService $images) {
        $rules=[];
        foreach (config('portfolio.fields') as $key=>$label) $rules[$key]='nullable|string|max:10000';
        $rules['site_name']='required|string|max:100';
        $rules['contact_email']='nullable|email|max:255';
        foreach (['github_url','linkedin_url','instagram_url'] as $key) $rules[$key]='nullable|url:http,https|max:2048';
        foreach (['years_experience','projects_completed'] as $key) $rules[$key]='nullable|integer|min:0|max:100000';
        foreach (config('portfolio.images') as $key=>$label) $rules[$key]='nullable|image|mimes:jpg,jpeg,png,webp|max:2048';
        $data=$request->validate($rules); $new=[]; $old=Setting::values();
        try {
            foreach (config('portfolio.images') as $key=>$label) {
                if ($request->hasFile($key)) $data[$key]=$new[$key]=$images->store($request->file($key));
                else unset($data[$key]);
            }
            DB::transaction(function () use ($data) { foreach ($data as $key=>$value) Setting::updateOrCreate(['key'=>$key],['value'=>$value]); });
        } catch (Throwable $e) { foreach ($new as $path) $images->delete($path); throw new \App\Exceptions\PortfolioWriteException('The settings could not be saved. Please try again.',0,$e); }
        foreach ($new as $key=>$path) $images->delete($old[$key] ?? null);
        return back()->with('success','Website settings updated.');
    }
}
