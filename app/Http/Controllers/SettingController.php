<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function index()
    {
        $this->authorize('settings.view');
        return view('settings.index');
    }

    public function update(Request $request)
    {
        $this->authorize('settings.manage');

        $request->validate([
            'lab_name' => 'required|string|max:255',
            'lab_phone' => 'required|string|max:15',
            'lab_email' => 'required|email|max:255',
            'lab_address' => 'required|string',
            'report_footer' => 'nullable|string',
            'currency_symbol' => 'required|string|max:5',
            'lab_logo' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'lab_favicon' => 'nullable|image|mimes:ico,png,jpg,jpeg,svg|max:512',
            'print_paper_size' => 'required|string',
            'print_orientation' => 'required|string',
            'print_top_offset' => 'required|numeric|min:0',
            'print_bottom_offset' => 'required|numeric|min:0',
            'print_left_offset' => 'required|numeric|min:0',
            'print_right_offset' => 'required|numeric|min:0',
            'print_font_size' => 'required|numeric|min:6|max:30',
            'print_line_height' => 'required|numeric|min:0.5|max:3',
        ]);

        $keys = [
            'lab_name', 'lab_phone', 'lab_email', 'lab_address', 'report_footer', 'currency_symbol',
            'print_paper_size', 'print_orientation', 'print_top_offset', 'print_bottom_offset',
            'print_left_offset', 'print_right_offset', 'print_font_size', 'print_line_height'
        ];
        foreach ($request->only($keys) as $key => $val) {
            Setting::set($key, $val);
        }

        if ($request->hasFile('lab_logo')) {
            $path = $request->file('lab_logo')->store('uploads/branding', 'public');
            Setting::set('lab_logo', $path);
        }

        if ($request->hasFile('lab_favicon')) {
            $path = $request->file('lab_favicon')->store('uploads/branding', 'public');
            Setting::set('lab_favicon', $path);
        }

        return redirect()->route('settings.index')->with('success', 'System configurations updated successfully.');
    }
}
