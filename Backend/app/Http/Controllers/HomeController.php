<?php

namespace App\Http\Controllers;

use App\Models\LogbookEntry;
use App\Models\SystemSetting;
use App\Support\LogbookAccess;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index()
    {
        return view('home', [
            'settings' => SystemSetting::allValues(),
        ]);
    }

    public function privacy()
    {
        return view('privacy', ['settings' => SystemSetting::allValues()]);
    }

    public function statusForm()
    {
        return view('status', ['settings' => SystemSetting::allValues()]);
    }

    public function statusLookup(Request $request)
    {
        $data = $request->validate([
            'reference_number' => ['required', 'string', 'max:40'],
            'last_name' => ['required', 'string', 'max:100'],
        ]);

        $entry = LogbookEntry::with('client')
            ->where('reference_number', strtoupper(trim($data['reference_number'])))
            ->whereNull('archived_at')
            ->whereHas('client', fn ($q) => $q->whereRaw('LOWER(last_name) = ?', [mb_strtolower(trim($data['last_name']))]))
            ->first();

        if (! $entry) {
            return back()
                ->withInput()
                ->withErrors(['reference_number' => 'No logbook record matches that reference number and surname.']);
        }

        $request->session()->regenerate();
        LogbookAccess::grant($request, $entry->reference_number);

        return redirect()
            ->route('register.show', $entry->reference_number)
            ->with('success', 'Record found. You can now view and edit your personal information.');
    }

    public function kiosk()
    {
        return redirect()->route('register', ['kiosk' => 1]);
    }
}
