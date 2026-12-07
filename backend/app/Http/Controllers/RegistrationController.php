<?php

namespace App\Http\Controllers;

use App\Models\Registration;
use Illuminate\Http\Request;

class RegistrationController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'participant_name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'emergency_contact' => 'required|string|max:255',
            'event_id' => 'required|integer',
            'event_name' => 'required|string|max:255',
            'running_category' => 'required|string|max:100',
        ]);

        $validated['registration_reference'] = 'RH-' . strtoupper(uniqid());

        $registration = Registration::create($validated);

        return response()->json([
            'message' => 'Registration successful!',
            'registration' => $registration,
        ], 201);
    }

    public function index()
    {
        $registrations = Registration::all();

        return response()->json($registrations);
    }
}