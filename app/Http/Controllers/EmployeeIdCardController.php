<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\EmployeeIdCard;
use App\Models\Setting;
use App\Services\EmployeeIdCardService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EmployeeIdCardController extends Controller
{
    /**
     * Generate or replace an ID card for an employee.
     */
    public function generate(Request $request, $employeeId)
    {
        $this->authorize('employees.edit');

        $request->validate([
            'issue_date' => 'nullable|date',
            'expiry_date' => 'nullable|date|after:issue_date',
        ]);

        $card = EmployeeIdCardService::generateOrReplaceCard(
            $employeeId,
            $request->issue_date,
            $request->expiry_date,
            Auth::id()
        );

        $employee = $card->employee;
        return redirect()->back()->with('success', "Employee ID Card for '{$employee->full_name}' ({$employee->user->employee_id}) generated successfully.");
    }

    /**
     * Regenerate the secure QR verification token.
     */
    public function regenerateQr(Request $request, $id)
    {
        $this->authorize('employees.edit');

        $card = EmployeeIdCardService::regenerateQrToken($id, Auth::id());
        $employee = $card->employee;

        return redirect()->back()->with('success', "QR verification token for {$employee->full_name} ({$employee->user->employee_id}) has been regenerated and secured.");
    }

    /**
     * Revoke an active ID card.
     */
    public function revoke(Request $request, $id)
    {
        $this->authorize('employees.edit');

        $request->validate([
            'reason' => 'required|string|min:5|max:255',
        ]);

        $card = EmployeeIdCardService::revokeCard($id, Auth::id(), $request->reason);
        $employee = $card->employee;

        return redirect()->back()->with('success', "ID Card for {$employee->full_name} ({$employee->user->employee_id}) has been revoked.");
    }

    /**
     * Download or stream the CR80 Portrait PDF ID Card (Front & Back) for a specific employee.
     */
    public function downloadPdf($id)
    {
        // 1. Resolve Employee and their active ID Card
        $employee = Employee::with([
            'user',
            'department',
            'designation',
            'activeIdCard'
        ])->find($id);

        if ($employee) {
            $card = $employee->activeIdCard;
            if (!$card) {
                $card = EmployeeIdCardService::generateOrReplaceCard($employee->id, null, null, Auth::id());
            }
        } else {
            // Fallback if $id was passed as the EmployeeIdCard record ID directly
            $card = EmployeeIdCard::with([
                'employee.user',
                'employee.department',
                'employee.designation'
            ])->findOrFail($id);
            $employee = $card->employee;
        }

        // A card can outlive a soft-deleted employee: never dereference a null employee.
        if (!$employee) {
            abort(404, 'Employee not found for this ID card.');
        }

        // 2. Authorization check: Admin with employees.view or employee downloading their own card
        if (!Auth::user()->can('employees.view')) {
            $authEmployee = Auth::user()->employee;
            if (!$authEmployee || $authEmployee->id !== $employee->id) {
                abort(403, 'Unauthorized access to ID Card.');
            }
        }

        // Ensure relations are loaded
        $employee->loadMissing(['user', 'department', 'designation']);

        $qrCodeDataUri = EmployeeIdCardService::getCardQrPngDataUri($card, 6, 2);
        $labName = Setting::get('lab_name', 'Barak Pathology Laboratory');
        $labAddress = Setting::get('lab_address', 'Silchar, Assam');
        $labPhone = Setting::get('lab_phone', '+91 3842 222333');
        $labEmail = Setting::get('lab_email', 'contact@barakpathlab.com');
        $labLogo = Setting::get('lab_logo');

        // CR80 standard physical dimensions: 53.98mm x 85.60mm (Portrait) in PostScript points: [0, 0, 153.01, 242.65]
        $pdf = Pdf::loadView('pdf.idcard', compact(
            'card',
            'employee',
            'qrCodeDataUri',
            'labName',
            'labAddress',
            'labPhone',
            'labEmail',
            'labLogo'
        ))->setPaper([0, 0, 153.01, 242.65], 'portrait');

        $empIdentifier = ($employee->user && $employee->user->employee_id) ? $employee->user->employee_id : 'EMP-' . $employee->id;

        return $pdf->download($empIdentifier . '_ID_Card.pdf');
    }

    /**
     * Public QR verification endpoint.
     */
    public function verify($token)
    {
        $card = EmployeeIdCard::with([
            'employee.user',
            'employee.department',
            'employee.designation'
        ])->where('verification_token', $token)->first();

        $labName = Setting::get('lab_name', 'Barak PathLab Diagnostic Centre');
        $labLogo = Setting::get('lab_logo');

        return view('public.employee_verify', compact('card', 'token', 'labName', 'labLogo'));
    }
}
