<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth,Hash,RateLimiter};
use Illuminate\Validation\{ValidationException,Rules\Password};
class AuthController extends Controller
{
    public function form() { return view('admin.login'); }
    public function login(Request $request) {
        $data = $request->validate(['email'=>'required|email','password'=>'required|string','remember'=>'sometimes|boolean']);
        $key = 'portfolio-login:'.hash('sha256',strtolower($data['email']).'|'.$request->ip());
        if (RateLimiter::tooManyAttempts($key,5)) throw ValidationException::withMessages(['email'=>'Too many attempts. Try again in '.RateLimiter::availableIn($key).' seconds.']);
        if (!Auth::attempt(['email'=>$data['email'],'password'=>$data['password'],'role'=>'admin'],$request->boolean('remember'))) {
            RateLimiter::hit($key,60);
            throw ValidationException::withMessages(['email'=>'The supplied credentials are incorrect.']);
        }
        RateLimiter::clear($key); $request->session()->regenerate();
        return redirect()->intended(route('admin.dashboard'));
    }
    public function logout(Request $request) {
        Auth::logout(); $request->session()->invalidate(); $request->session()->regenerateToken();
        return redirect()->route('admin.login');
    }
    public function passwordForm() { return view('admin.password'); }
    public function password(Request $request) {
        $data = $request->validate(['current_password'=>'required|current_password','password'=>['required','confirmed',Password::min(12)->mixedCase()->numbers()]]);
        $request->user()->forceFill(['password'=>Hash::make($data['password']),'remember_token'=>null])->save();
        $request->session()->regenerate();
        return back()->with('success','Password changed.');
    }
}
