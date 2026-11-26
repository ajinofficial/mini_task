<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Http\Requests\PortfolioContentRequest;
use App\Models\{Category,Service};
use Illuminate\Http\Request;
use Illuminate\Support\Str;
class ContentController extends Controller
{
    private function model(string $kind): string { return $kind === 'categories' ? Category::class : Service::class; }
    public function index(Request $request, string $kind) {
        $class=$this->model($kind); $query=$class::query();
        if ($kind==='categories') $query->withCount('projects');
        $records=$query->when($request->filled('q'),fn ($q)=>$q->where($kind==='categories'?'name':'title','like','%'.$request->query('q').'%'))->orderBy('sort_order')->paginate(12)->withQueryString();
        return view('admin.content.index',compact('records','kind'));
    }
    public function create(string $kind) { $class=$this->model($kind); return view('admin.content.form',['kind'=>$kind,'record'=>new $class(['is_active'=>true,'sort_order'=>0,'icon'=>'bi-code-slash'])]); }
    public function edit(int $id, string $kind) { $class=$this->model($kind); return view('admin.content.form',['kind'=>$kind,'record'=>$class::findOrFail($id)]); }
    public function store(PortfolioContentRequest $request, string $kind) { return $this->save($request,$kind); }
    public function update(PortfolioContentRequest $request, int $id, string $kind) { return $this->save($request,$kind,$id); }
    private function save(PortfolioContentRequest $request, string $kind, ?int $id=null) {
        $class=$this->model($kind); $record=$id ? $class::findOrFail($id) : new $class; $data=$request->validated();
        if ($kind==='categories' && empty($data['slug'])) {
            $base=Str::slug($data['name']) ?: 'category'; $data['slug']=$base; $i=2;
            while (Category::where('slug',$data['slug'])->when($id,fn ($q)=>$q->whereKeyNot($id))->exists()) $data['slug']=$base.'-'.$i++;
        }
        $record->fill($data)->save();
        return redirect()->route('admin.'.$kind.'.index')->with('success','Content saved.');
    }
    public function destroy(int $id, string $kind) {
        $class=$this->model($kind); $record=$class::findOrFail($id);
        if ($kind==='categories' && $record->projects()->exists()) return back()->with('error','Reassign this category’s projects before deleting it.');
        $record->delete(); return back()->with('success','Content deleted.');
    }
}
