<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\{Project,Category,Service,ContactMessage};
class DashboardController extends Controller
{
    public function __invoke() {
        return view('admin.dashboard',[
            'stats'=>['Total projects'=>Project::count(),'Published projects'=>Project::published()->count(),'Draft projects'=>Project::where('status','draft')->count(),'Categories'=>Category::count(),'Services'=>Service::count(),'Total enquiries'=>ContactMessage::count(),'Unread enquiries'=>ContactMessage::where('is_read',false)->count()],
            'projects'=>Project::with('category')->latest()->limit(5)->get(), 'messages'=>ContactMessage::latest()->limit(5)->get(),
        ]);
    }
}
