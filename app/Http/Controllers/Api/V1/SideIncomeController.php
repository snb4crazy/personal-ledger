<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\SideIncomeResource;
use App\Services\SideIncomeInput;
use App\Services\SideIncomeListing;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class SideIncomeController extends Controller
{
    public function index(Request $request, SideIncomeListing $listing): AnonymousResourceCollection
    {
        return SideIncomeResource::collection($listing->paginate($request, $request->user()));
    }

    public function store(Request $request, SideIncomeInput $input): SideIncomeResource
    {
        return new SideIncomeResource($request->user()->sideIncomes()->create($input->validate($request->all())));
    }

    public function show(Request $request, string $id): SideIncomeResource
    {
        return new SideIncomeResource($request->user()->sideIncomes()->findOrFail($id));
    }

    public function update(Request $request, string $id, SideIncomeInput $input): SideIncomeResource
    {
        $income = DB::transaction(function () use ($request, $id, $input) {
            $income = $request->user()->sideIncomes()->lockForUpdate()->findOrFail($id);
            $income->update($input->validate($request->all(), $income));

            return $income;
        });

        return new SideIncomeResource($income);
    }

    public function destroy(Request $request, string $id): Response
    {
        $request->user()->sideIncomes()->findOrFail($id)->delete();

        return response()->noContent();
    }
}
