<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\{Controller,PortfolioController};
use App\Http\Requests\PortfolioProjectRequest;
use App\Models\{Project,Category,ProjectImage};
use App\Services\{PortfolioProjectService,PortfolioImageService};
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
class ProjectController extends Controller
{
    public function index(Request $request) {
        $projects = Project::with('category')->when($request->filled('q'),fn ($q)=>$q->where('title','like','%'.$request->query('q').'%'))->when($request->filled('category_id'),fn ($q)=>$q->where('category_id',$request->query('category_id')))->when($request->filled('status'),fn ($q)=>$q->where('status',$request->query('status')))->latest()->paginate(12)->withQueryString();
        return view('admin.projects.index',compact('projects')+['categories'=>Category::orderBy('name')->get()]);
    }
    public function create() { return view('admin.projects.form',['project'=>new Project(['status'=>'draft','sort_order'=>0]),'categories'=>Category::orderBy('name')->get()]); }
    public function store(PortfolioProjectRequest $request, PortfolioProjectService $service) {
        $service->save($request->validated()+['user_id'=>$request->user()->id]);
        return redirect()->route('admin.projects.index')->with('success','Project created.');
    }
    public function edit(Project $project) { return view('admin.projects.form',['project'=>$project->load('images'),'categories'=>Category::orderBy('name')->get()]); }
    public function show(Project $project) { return redirect()->route('admin.projects.preview',$project); }
    public function update(PortfolioProjectRequest $request, Project $project, PortfolioProjectService $service) {
        $service->save($request->validated(),$project);
        return redirect()->route('admin.projects.edit',$project)->with('success','Project updated.');
    }
    public function destroy(Project $project, PortfolioProjectService $service) {
        $service->delete($project); return back()->with('success','Project deleted.');
    }
    public function status(Request $request, Project $project) {
        $data = $request->validate(['status'=>['required',Rule::in(['draft','published'])]]);
        $project->update($data+['published_at'=>$data['status']==='published' ? now() : null]);
        return back()->with('success','Publication status updated.');
    }
    public function preview(Project $project, PortfolioController $public) { return response($public->detail($project,true))->header('Cache-Control','private, no-store')->header('X-Robots-Tag','noindex, nofollow'); }
    public function removeImage(ProjectImage $image, PortfolioImageService $service) {
        $path=$image->image_path; $image->delete(); $service->delete($path);
        return back()->with('success','Gallery image removed.');
    }
}
