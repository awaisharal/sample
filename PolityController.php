<?php

namespace App\Http\Controllers;

use App\Http\Requests\PolityRequest;
use App\Http\Requests\CustomReqest;
use App\Models\Lookup;
use App\Models\Polity;
use App\Models\PolityBoundary;
use Illuminate\Support\Facades\DB;

class PolityController extends Controller
{
    /**
     * Display a listing of the resource.
    */
    public function index(): \Illuminate\Contracts\View\View
    {
        $args             = [];
        $args['polities'] = Polity::orderBy('name', 'asc')->paginate(10);
        $args['count']    = Polity::count();

        return view('main.polity.index', $args);
    }
    /**
     * Display the create polity form.
    */
    public function create(): \Illuminate\Contracts\View\View
    {
        $args               = [];
        $args['boundaries'] = PolityBoundary::orderBy('name', 'asc')->get();

        return view('main.polity.create', $args);
    }
    /**
     * Create a new polity.
    */
    public function createPost(CustomReqest $request): \Illuminate\Http\RedirectResponse
    {
        $name = ucwords(strtolower($request->input('name')));
        Polity::create([
            'name' => $name,
            'polity_boundary_id' => 4,
        ]);

        session()->flash('success', $name . ' created successfully.');
        return redirect()->route('polity.index');
    }
    /**
     * Display the edit polity form.
    */
    public function edit(Polity $polity): \Illuminate\Contracts\View\View
    {
        $args           = [];
        $args['polity'] = $polity;

        return view('main.polity.edit', $args);
    }
    /**
     * Update an existing polity.
    */
    public function editPost(PolityRequest $request, Polity $polity): \Illuminate\Http\RedirectResponse
    {
        $polity->name = $request->input('name');
        $polity->save();
        session()->flash('success', 'Polity edited successfully.');
        return redirect()->route('polity.index');
    }
    /**
     * Display the delete polity form.
    */
    public function delete(Polity $polity): \Illuminate\Contracts\View\View
    {
        $localParty = $polity->localParties()->first();

        return view('main.polity.delete', [
            'polity' => $polity,
            'hasLocalParty' => !is_null($localParty),
            'localPartyName' => $localParty?->name,
            'addressCount' => $polity->addresses->count(),
            'voterCount' => $polity->getVotersCount(),
        ]);
    }
    /**
     * Delete a polity.
    */
    public function deletePost(Polity $polity): \Illuminate\Http\RedirectResponse
    {
        if ($polity->localParties()->exists()) {
            session()->flash('danger', $polity->name . ' is currently aligned to ' . $polity->localParties()->first()->name . ' Green Party and therefore cannot be deleted. Remove this alignment and then try again.');
            return redirect()->route('polity.delete', $polity->id);
        }

        $polityName = $polity->name;

        DB::transaction(function () use ($polity): void {
            $polity->addresses()->detach();
            $polity->delete();
        });

        session()->flash('success', $polityName . ' has been deleted.');
        return redirect()->route('polity.index');
    }
}
