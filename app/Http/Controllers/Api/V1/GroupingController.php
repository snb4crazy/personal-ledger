<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class GroupingController extends Controller
{
    private function relation(Request $request): HasMany
    {
        return $request->route('group') === 'categories'
            ? $request->user()->categories()
            : $request->user()->contexts();
    }

    public function index(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->relation($request)->orderBy('name')->get()]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validateName($request);
        $group = $this->relation($request)->create($data);

        return response()->json(['data' => $group], 201);
    }

    public function show(Request $request, string $group, string $id): JsonResponse
    {
        return response()->json(['data' => $this->relation($request)->findOrFail($id)]);
    }

    public function update(Request $request, string $group, string $id): JsonResponse
    {
        $record = $this->relation($request)->findOrFail($id);
        $record->update($this->validateName($request, $record->id));

        return response()->json(['data' => $record]);
    }

    public function destroy(Request $request, string $group, string $id): Response|JsonResponse
    {
        $record = $this->relation($request)->findOrFail($id);

        if ($record->expenses()->exists()) {
            return response()->json(['message' => 'This record is in use by expenses.'], 409);
        }

        try {
            $record->delete();
        } catch (QueryException $exception) {
            if ($record->expenses()->exists()) {
                return response()->json(['message' => 'This record is in use by expenses.'], 409);
            }

            throw $exception;
        }

        return response()->noContent();
    }

    private function validateName(Request $request, ?int $id = null): array
    {
        $unique = Rule::unique($request->route('group'), 'name')
            ->where('user_id', $request->user()->id)
            ->ignore($id);

        return $request->validate(['name' => ['required', 'string', 'max:255', $unique]]);
    }
}
