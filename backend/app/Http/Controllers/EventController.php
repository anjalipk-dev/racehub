<?php

namespace App\Http\Controllers;

use App\Models\Event;
use Illuminate\Http\Request;

class EventController extends Controller
{
    public function index()
    {
        return response()->json(
            Event::orderBy('event_date', 'asc')->get()
        );
    }

    public function show($id)
    {
        $event = Event::findOrFail($id);

        return response()->json($event);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'location' => 'required|string|max:255',
            'event_date' => 'required|date',
            'distance' => 'required|numeric|min:0.1',
            'category' => 'required|string|max:100',
            'description' => 'nullable|string',
            'status' => 'nullable|in:upcoming,completed,cancelled',
        ]);

        $event = Event::create($validated);

        return response()->json([
            'message' => 'Event created successfully!',
            'event' => $event,
        ], 201);
    }

    public function update(Request $request, $id)
    {
        $event = Event::findOrFail($id);

        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'location' => 'sometimes|required|string|max:255',
            'event_date' => 'sometimes|required|date',
            'distance' => 'sometimes|required|numeric|min:0.1',
            'category' => 'sometimes|required|string|max:100',
            'description' => 'nullable|string',
            'status' => 'sometimes|in:upcoming,completed,cancelled',
        ]);

        $event->update($validated);

        return response()->json([
            'message' => 'Event updated successfully!',
            'event' => $event,
        ]);
    }

    public function destroy($id)
    {
        $event = Event::findOrFail($id);

        $event->delete();

        return response()->json([
            'message' => 'Event deleted successfully!',
        ]);
    }
}
