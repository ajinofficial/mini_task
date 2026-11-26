<?php
namespace App\Http\Controllers;
use App\Http\Requests\ContactMessageRequest;
use App\Models\{Project,Category,Service,Setting,ContactMessage};
use Illuminate\Http\Request;
class PortfolioController extends Controller
{
    public function index(Request $request) {
        $projects = Project::published()->with('category')->when($request->filled('category'), fn ($q) => $q->whereHas('category', fn ($c) => $c->where('slug',$request->query('category'))))->orderBy('sort_order')->latest()->paginate(9)->withQueryString();
        return view('portfolio.home', ['projects'=>$projects,'categories'=>Category::where('is_active',true)->orderBy('sort_order')->get(),'services'=>Service::where('is_active',true)->orderBy('sort_order')->get(),'settings'=>Setting::values()]);
    }
    public function show(string $slug) {
        $project = Project::published()->with(['category','images'])->where('slug',$slug)->firstOrFail();
        return $this->detail($project);
    }
    public function detail(Project $project, bool $preview = false) {
        $project->loadMissing(['category','images']);
        return view('portfolio.show', ['project'=>$project,'preview'=>$preview,'settings'=>Setting::values(),'related'=>Project::published()->with('category')->where('category_id',$project->category_id)->whereKeyNot($project->id)->limit(3)->get()]);
    }
    public function contact(ContactMessageRequest $request) {
        ContactMessage::create($request->validated());
        if ($request->expectsJson()) return response()->json(['message'=>'Thank you. Your enquiry has been received.'],201);
        return redirect(route('home').'#contact')->with('success','Thank you. Your enquiry has been received.');
    }
}
