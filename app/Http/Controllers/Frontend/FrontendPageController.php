<?php

namespace App\Http\Controllers\Frontend;

use App\Enums\Status;
use App\Http\Controllers\FrontendController;
use App\Models\Page;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;

class FrontendPageController extends FrontendController
{
    public function __construct()
    {
        parent::__construct();
        $this->data['site_title'] = setting('site_name');
    }

    public function index($slug)
    {
        $page = Page::where(['slug'=> $slug,'status'=>Status::ACTIVE])->first();
        if (blank($page)) {
            abort(404);
        }

        $this->data['page'] = $page;

        $pageName = 'default';
        if ($page->template_id == 2) {
            $pageName = 'about';
        } else if ($page->template_id == 3) {
            $pageName = 'contact';
        }

        $pageName = 'frontend.page.' . $pageName;

        return view($pageName, $this->data);
    }
    
    public function deactivatePage()
    {
        return view('frontend.account.deactivate');
    }
    public function deactivateAccount(Request $request)
    {
        $request->validate([
            'confirm' => 'required',
            'deactivation_reason' => 'nullable|string|max:1000',
        ]);
    
        $user = Auth::user();
        if ($user->deactivation_status === 'pending') {
            return back()->with('error', 'Deactivation request already submitted.');
        }
    
        $user->update([
            'deactivation_status' => 'pending',
            'deactivation_reason' => $request->deactivation_reason,
            'deactivated_at'      => null,
        ]);
    
        return redirect()->route('account.profile')
            ->with('success', 'Your deactivation request has been submitted. Admin approval pending.');
    }
}
