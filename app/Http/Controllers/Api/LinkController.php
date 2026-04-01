<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Link;
use App\Models\Click;
use Illuminate\Http\Request;

class LinkController extends Controller
{
    public function index(Request $request)
    {
        $links = Link::where('user_id', $request->user()->id)
            ->latest()
            ->get();

        return response()->json($links);
    }

    public function show(Request $request, Link $link)
    {
        // Authorize user
        if ($link->user_id !== $request->user()->id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        return response()->json($link);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:100',
            'url' => 'required|url',
        ]);

        $link = Link::create([
            'user_id' => $request->user()->id,
            'title' => $validated['title'],
            'url' => $validated['url'],
            'click_count' => 0
        ]);

        return response()->json($link, 201);
    }

    public function update(Request $request, Link $link)
    {
        // Authorize user
        if ($link->user_id !== $request->user()->id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'title' => 'sometimes|string|max:100',
            'url' => 'sometimes|url',
        ]);

        $link->update($validated);

        return response()->json($link);
    }

    public function destroy(Request $request, Link $link)
    {
        // Authorize user
        if ($link->user_id !== $request->user()->id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $link->delete();

        return response()->json(['message' => 'Link deleted'], 204);
    }

    public function recordClick(Request $request, Link $link)
    {
        Click::create([
            'link_id' => $link->id,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent()
        ]);

        $link->increment('click_count');

        return response()->json(['success' => true]);
    }

    public function getClicks(Request $request, Link $link)
    {
        // Authorize user
        if ($link->user_id !== $request->user()->id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $clicks = $link->clicks()->latest()->get();

        return response()->json($clicks);
    }
}
