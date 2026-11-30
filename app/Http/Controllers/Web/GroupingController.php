<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Api\V1\GroupingController as GroupingApi;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GroupingController extends Controller
{
    public function index(Request $request): View
    {
        $group = $request->route('group');
        $records = $group === 'categories' ? $request->user()->categories() : $request->user()->contexts();

        return view('expenses.groups', ['group' => $group, 'records' => $records->orderBy('name')->get()]);
    }

    public function store(Request $request, GroupingApi $api): RedirectResponse
    {
        $api->store($request);

        return redirect()->route('web.groups.index', $request->route('group'))->with('status', 'Added.');
    }

    public function update(Request $request, string $group, string $id, GroupingApi $api): RedirectResponse
    {
        $api->update($request, $group, $id);

        return redirect()->route('web.groups.index', $group)->with('status', 'Updated.');
    }

    public function destroy(Request $request, string $group, string $id, GroupingApi $api): RedirectResponse
    {
        $response = $api->destroy($request, $group, $id);
        if ($response->getStatusCode() === 409) {
            return redirect()->route('web.groups.index', $group)->withErrors(['group' => 'This record is used by expenses. Reassign or clear it first.']);
        }

        return redirect()->route('web.groups.index', $group)->with('status', 'Deleted.');
    }
}
