<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;

class ApiTokenController extends Controller
{
    public function index(Request $request)
    {
        return Inertia::render('ApiTokens/Index', [
            'tokens' => $request->user()->tokens()->latest()->get([
                'id', 'name', 'abilities', 'created_at', 'last_used_at',
            ]),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'abilities' => ['sometimes', 'array', 'min:1', 'max:2'],
            'abilities.*' => ['string', 'distinct', 'in:read,write'],
        ]);

        $token = $request->user()->createToken($validated['name'], $validated['abilities'] ?? ['read']);

        // La clé en clair reste en dehors des props et de l’historique Inertia.
        return response()->json(['token' => $token->plainTextToken], 201)
            ->header('Cache-Control', 'private, no-store');
    }

    public function destroy(Request $request, string $token)
    {
        $request->user()->tokens()->whereKey($token)->delete();

        return back()->with('success', 'Clé API révoquée.');
    }
}
