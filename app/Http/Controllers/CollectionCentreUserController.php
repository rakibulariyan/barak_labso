<?php

namespace App\Http\Controllers;

use App\Models\CollectionCentre;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class CollectionCentreUserController extends Controller
{
    private function manage(): void { abort_unless(auth()->user()->hasPermission('collection_centres.manage'), 403); }
    public function index() { $this->manage(); return view('collection_centres.users', ['users' => User::with('collectionCentre')->where('account_type', 'collection_centre')->latest()->paginate(15), 'centres' => CollectionCentre::where('is_active', true)->orderBy('name')->get()]); }
    public function store(Request $request)
    {
        $this->manage();
        $data = $request->validate(['name' => 'required|string|max:255', 'email' => 'nullable|email|unique:users,email', 'mobile' => 'nullable|string|max:30', 'collection_centre_id' => 'required|exists:collection_centres,id', 'password' => 'required|string|min:8|confirmed', 'status' => 'required|in:active,inactive']);
        abort_unless(CollectionCentre::whereKey($data['collection_centre_id'])->where('is_active', true)->exists(), 422, 'The selected centre is inactive.');
        $data['employee_id'] = 'CC-' . strtoupper(str()->random(8)); $data['account_type'] = 'collection_centre'; $data['password'] = Hash::make($data['password']);
        User::create($data); return back()->with('success', 'Collection centre user created. Login ID: '.$data['employee_id']);
    }
    public function update(Request $request, User $user)
    {
        $this->manage(); abort_unless($user->isCollectionCentreUser(), 404);
        $data = $request->validate(['name' => 'required|string|max:255', 'email' => ['nullable','email',Rule::unique('users','email')->ignore($user->id)], 'mobile' => 'nullable|string|max:30', 'collection_centre_id' => 'required|exists:collection_centres,id', 'status' => 'required|in:active,inactive', 'password' => 'nullable|string|min:8|confirmed']);
        if ($data['password'] ?? null) $data['password'] = Hash::make($data['password']); else unset($data['password']);
        $user->update($data); return back()->with('success', 'Collection centre user updated.');
    }
    public function toggle(User $user) { $this->manage(); abort_unless($user->isCollectionCentreUser(), 404); $user->update(['status' => $user->status === 'active' ? 'inactive' : 'active']); return back()->with('success', 'User status updated.'); }
}
