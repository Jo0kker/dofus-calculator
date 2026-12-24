<?php

namespace App\Http\Controllers;

use App\Models\ItemPrice;

class ModerationController extends Controller
{
    public function index()
    {
        return redirect()->route('moderation.reports', ['status' => 'pending']);
    }

    public function approve(ItemPrice $itemPrice)
    {
        $itemPrice->approve();

        return back()->with('success', 'Prix approuvé');
    }

    public function reject(ItemPrice $itemPrice)
    {
        $itemPrice->reject();

        return back()->with('success', 'Prix rejeté');
    }
}
