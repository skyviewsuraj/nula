<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;

class AccountDeactivationController extends Controller
{
    public function index()
    {
        $users = User::whereNotNull('deactivation_status')
                    ->whereIn('deactivation_status', ['pending', 'approved'])
                    ->latest()
                    ->get();
    
        return view('admin.account-deactivation.index', compact('users'));
    }

    
    public function approve(User $user)
    {
        $user->update([
            'is_active' => 0,                    
            'deactivated_at' => now(),           
            'deactivation_status' => 'approved',  
        ]);
    
        return response()->json([
            'status' => true,
            'message' => 'Account deactivation approved successfully'
        ]);
    }

}
