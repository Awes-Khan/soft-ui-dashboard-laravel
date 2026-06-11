<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AdminUserController extends Controller
{
    public function index(Request $request)
    {
        $this->authorizeSuperAdmin();
        $admins = Admin::orderByRaw("CASE WHEN role='super_admin' THEN 0 ELSE 1 END")
            ->orderBy('id', 'asc')
            ->paginate(10);
        return view('admin.admins.index', compact('admins'));
    }


    public function create()
    {
        $this->authorizeSuperAdmin();
        return view('admin.admins.partials.create_modal');
    }

    public function store(Request $request)
    {
        $this->authorizeSuperAdmin();
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:admins,email',
            'password' => 'required|string|min:8|confirmed',
        ]);
        $admin = new Admin();
        $admin->name = $data['name'];
        $admin->email = $data['email'];
        $admin->password = Hash::make($data['password']);
        $admin->role = 'admin';
        $admin->save();
        return redirect('admins/admins')->with('success', 'Sub-admin created');
    }



    public function edit($id)
    {
        $this->authorizeSuperAdmin();
        $admin = Admin::findOrFail($id);
        if ($admin->isSuperAdmin()) {
            abort(403, 'Cannot edit super admin');
        }
        return view('admin.admins.partials.edit_modal', compact('admin'));
    }

    public function update(Request $request, $id)
    {
        $this->authorizeSuperAdmin();
        $admin = Admin::findOrFail($id);
        if ($admin->isSuperAdmin()) {
            return redirect('admins/admins')->with('error', 'Cannot edit super admin');
        }
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:admins,email,' . $admin->id,
            'password' => 'nullable|string|min:8|confirmed',
        ]);
        $admin->name = $data['name'];
        $admin->email = $data['email'];
        if (!empty($data['password'])) {
            $admin->password = Hash::make($data['password']);
        }
        $admin->save();
        return redirect('admins/admins')->with('success', 'Sub-admin updated');
    }

    public function destroy($id)
    {
        $this->authorizeSuperAdmin();
        $admin = Admin::findOrFail($id);
        if ($admin->isSuperAdmin()) {
            return back()->with('error', 'Cannot delete super admin');
        }
        $admin->delete();
        return back()->with('success', 'Sub-admin deleted');
    }

    private function authorizeSuperAdmin(): void
    {
        $user = auth('admin')->user();
        if (!$user || !$user->isSuperAdmin()) {
            abort(403, 'Forbidden');
        }
    }
}
