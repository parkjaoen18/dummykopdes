<?php

namespace App\Http\Controllers\Cashier;

use App\Http\Controllers\Controller;
use App\Models\Resident;
use App\Services\ResidentService;
use Illuminate\Http\Request;

class ResidentRequestController extends Controller
{
    public function index()
    {
        return view('cashier.resident-request', [
            'mine' => Resident::where('created_by', $this->user()->id)->latest()->limit(20)->get(),
        ]);
    }

    public function store(Request $request, ResidentService $residents)
    {
        $data = $request->validate([
            'nik' => 'required|string', 'name' => 'required|string|max:120', 'address' => 'required|string|max:300',
            'phone' => ['required', 'string', 'regex:/^(\+62|62|0)8[0-9]{7,12}$/'], 'wa_consent' => 'nullable|boolean',
            'notes' => 'nullable|string|max:300',
        ], ['phone.regex' => 'Kontak harus nomor HP Indonesia yang valid (mis. 081234567890).']);
        $residents->request($this->user(), $data + ['wa_consent' => $request->boolean('wa_consent')]);

        return redirect()->route('cashier.resident')->with('success', 'Pengajuan warga dikirim ke Manager untuk diverifikasi.');
    }
}
