<?php

namespace App\Http\Controllers;

use App\Models\Server;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ServerController extends Controller
{
    public function select(Request $request)
    {
        $data = $request->validate(['server_id' => ['required', 'integer']]);
        $server = Server::query()->selectable()->find($data['server_id']);

        if (! $server) {
            throw ValidationException::withMessages(['server_id' => 'Ce serveur est indisponible.']);
        }

        $request->user()?->update(['server_id' => $server->id]);
        $request->session()->put('selected_server_id', $server->id);

        return back();
    }
}
