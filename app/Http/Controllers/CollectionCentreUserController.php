<?php

namespace App\Http\Controllers;

use App\Models\CollectionCentre;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class CollectionCentreUserController extends Controller
{
    private function manage(): void { abort_unless(auth()->user()->hasPermission('collection_centres.manage'), 403); }
    public function index(Request $request)
    {
        $this->manage();
        $perPage = in_array((int) $request->input('per_page', 15), [10, 15, 25, 50], true) ? (int) $request->input('per_page', 15) : 15;
        $query = User::with('collectionCentre')->where('account_type', 'collection_centre');
        if ($request->filled('q')) {
            $term = trim($request->input('q'));
            $query->where(fn($q) => $q->where('name', 'like', "%{$term}%")->orWhere('employee_id', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%")->orWhere('mobile', 'like', "%{$term}%"));
        }
        if ($request->filled('status') && in_array($request->status, ['active', 'inactive'], true)) $query->where('status', $request->status);
        if ($request->filled('collection_centre_id')) $query->where('collection_centre_id', $request->integer('collection_centre_id'));
        $users = $query->latest()->paginate($perPage)->withQueryString();
        return view('collection_centres.users', [
            'users' => $users,
            'centres' => CollectionCentre::where('is_active', true)->orderBy('name')->get(),
            'totalUsers' => User::where('account_type', 'collection_centre')->count(),
            'activeUsers' => User::where('account_type', 'collection_centre')->where('status', 'active')->count(),
            'inactiveUsers' => User::where('account_type', 'collection_centre')->where('status', '!=', 'active')->count(),
            'assignedCentres' => User::where('account_type', 'collection_centre')->whereNotNull('collection_centre_id')->distinct('collection_centre_id')->count('collection_centre_id'),
            'perPage' => $perPage,
        ]);
    }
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
        abort_unless(CollectionCentre::whereKey($data['collection_centre_id'])->where('is_active', true)->exists(), 422, 'The selected centre is inactive.');
        if ($data['password'] ?? null) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }
        $user->update($data);
        if ($user->status !== 'active' && Schema::hasTable('sessions')) {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }
        return back()->with('success', 'Collection centre user updated.');
    }
    public function toggle(User $user)
    {
        $this->manage();
        abort_unless($user->isCollectionCentreUser(), 404);
        $newStatus = $user->status === 'active' ? 'inactive' : 'active';
        $user->update(['status' => $newStatus]);
        if ($newStatus !== 'active' && Schema::hasTable('sessions')) {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }
        return back()->with('success', 'User status updated.');
    }
}
