<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;

class PortalController extends Controller
{
    public function profile()
    {
        $employee = Auth::user()->employee;
        if (!$employee) {
            return redirect()->route('dashboard')->with('error', 'Employee HR profile not found.');
        }
        return view('portal.profile', compact('employee'));
    }

    public function updateProfile(Request $request)
    {
        $employee = Auth::user()->employee;
        $user = Auth::user();

        if (!$employee) {
            return redirect()->route('dashboard')->with('error', 'Employee HR profile not found.');
        }

        $request->validate([
            'email' => 'required|email|unique:users,email,' . $user->id,
            'mobile' => 'required|string|max:15',
            'address' => 'required|string',
            'city' => 'required|string',
            'state' => 'required|string',
            'pincode' => 'required|string|max:10',
            'emergency_contact_name' => 'required|string|max:255',
            'emergency_contact_mobile' => 'required|string|max:15',
            'photo' => 'nullable|image|max:2048',
        ]);

        // Upload photo
        $photoPath = $employee->photo;
        if ($request->hasFile('photo')) {
            if ($photoPath) {
                Storage::disk('public')->delete($photoPath);
            }
            $photoPath = $request->file('photo')->store('photos', 'public');
        }

        // Update employee details
        $employee->update([
            'mobile' => $request->mobile,
            'address' => $request->address,
            'city' => $request->city,
            'state' => $request->state,
            'pincode' => $request->pincode,
            'emergency_contact_name' => $request->emergency_contact_name,
            'emergency_contact_mobile' => $request->emergency_contact_mobile,
            'photo' => $photoPath,
        ]);

        // Update user email
        $user->update([
            'email' => $request->email,
        ]);

        return redirect()->route('portal.profile')->with('success', 'Profile updated successfully.');
    }

    public function changePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required|current_password',
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $user = Auth::user();
        $user->update([
            'password' => Hash::make($request->password),
        ]);

        return redirect()->route('portal.profile')->with('success', 'Password changed successfully.');
    }

    public function idCardView()
    {
        $employee = Auth::user()->employee;
        if (!$employee) {
            return redirect()->route('dashboard')->with('error', 'Employee HR profile not found.');
        }

        $employee->load(['user', 'department', 'designation', 'activeIdCard']);
        $activeCard = $employee->activeIdCard;
        $qrCodeDataUri = $activeCard ? \App\Services\EmployeeIdCardService::getCardQrPngDataUri($activeCard, 6, 2) : null;
        $labName = \App\Models\Setting::get('lab_name', 'Barak Pathology Laboratory');
        $labLogo = \App\Models\Setting::get('lab_logo');

        return view('portal.idcard', compact('employee', 'activeCard', 'qrCodeDataUri', 'labName', 'labLogo'));
    }

    public function downloadIdCard()
    {
        $employee = Auth::user()->employee;
        if (!$employee) {
            return redirect()->route('dashboard')->with('error', 'Employee HR profile not found.');
        }

        $activeCard = $employee->activeIdCard;
        if (!$activeCard) {
            // Auto-generate initial card if not present
            $activeCard = \App\Services\EmployeeIdCardService::generateOrReplaceCard($employee->id, null, null, Auth::id());
        }

        return app(\App\Http\Controllers\EmployeeIdCardController::class)->downloadPdf($employee->id);
    }
}
