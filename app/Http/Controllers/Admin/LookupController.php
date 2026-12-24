<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Property;
use Illuminate\Http\Request;

/** JSON endpoints for searchable client / property pickers and duplicate client detection */
class LookupController extends Controller
{
    public function clients(Request $request)
    {
        $clients = Client::query()->search($request->q)->orderBy('name')->limit(20)->get(['id', 'unique_id', 'code', 'name', 'mobile']);

        return response()->json($clients->map(fn ($c) => ['id' => $c->unique_id, 'text' => $c->selectLabel()]));
    }

    public function properties(Request $request)
    {
        $properties = Property::query()->search($request->q)
            ->when(! $request->boolean('all'), fn ($q) => $q->active())
            ->latest()->limit(20)->get(['id', 'unique_id', 'code', 'title', 'location', 'status', 'price']);

        return response()->json($properties->map(fn ($p) => [
            'id' => $p->unique_id,
            'text' => $p->code . ' - ' . $p->title . ' (' . $p->location . ') - ' . $p->statusLabel(),
            'price' => $p->price,
        ]));
    }

    public function duplicateClient(Request $request)
    {
        $dupes = Client::findDuplicates($request->mobile, $request->whatsapp, $request->integer('except') ?: null);

        return response()->json($dupes->map(fn ($c) => [
            'id' => $c->unique_id, 'code' => $c->code, 'name' => $c->name, 'mobile' => $c->mobile,
            'url' => route('admin.clients.show', $c),
        ]));
    }
}
