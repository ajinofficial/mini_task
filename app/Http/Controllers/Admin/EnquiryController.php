<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use Illuminate\Http\Request;
class EnquiryController extends Controller
{
    public function index(Request $request) {
        $messages=ContactMessage::when($request->filled('q'),fn ($q)=>$q->where(fn ($q)=>$q->where('name','like','%'.$request->query('q').'%')->orWhere('email','like','%'.$request->query('q').'%')->orWhere('subject','like','%'.$request->query('q').'%')))->latest()->paginate(15)->withQueryString();
        return view('admin.enquiries',compact('messages'));
    }
    public function show(ContactMessage $message) { $message->update(['is_read'=>true]); return view('admin.enquiry',compact('message')); }
    public function status(Request $request, ContactMessage $message) { $message->update($request->validate(['is_read'=>'required|boolean'])); return back()->with('success','Enquiry status updated.'); }
    public function destroy(ContactMessage $message) { $message->delete(); return redirect()->route('admin.enquiries.index')->with('success','Enquiry deleted.'); }
}
