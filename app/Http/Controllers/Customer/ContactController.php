<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Contact;
use Illuminate\Http\Request;

class ContactController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'first_name' => 'required|max:100',
            'last_name'  => 'nullable|max:100',
            'email'      => 'required|email|max:191',
            'phone'      => 'nullable|max:30',
            'message'    => 'required|max:5000',
        ]);

        Contact::create($data + ['status' => 0]);
        return back()->with('success','Information has been sent. Thank you!');
    }
}
