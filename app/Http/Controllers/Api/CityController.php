<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCityRequest;
use App\Http\Requests\UpdateCityRequest;
use App\Models\City;
use App\Support\EntityContext;
use Illuminate\Http\Request;
use OpenApi\Annotations as OA;

class CityController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:sanctum');
        $this->authorizeResource(City::class, 'city');
    }

    // GET /api/cities
    /**
     * @OA\Get(
     *     path="/api/cities",
     *     tags={"Cities"},
     *     summary="Listar todas as cidades",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="Lista de cidades retornada",
     *         @OA\JsonContent(
     *             type="array",
     *             @OA\Items(ref="#/components/schemas/City")
     *         )
     *     ),
     *     @OA\Response(response=401, description="Unauthorized")
     * )
     */
    public function index(Request $request)
    {
        $cities = EntityContext::scope(City::query(), $request)->get();

        return response()->json($cities);
    }

    // GET /api/cities/{city}
    /**
     * @OA\Get(
     *     path="/api/cities/{id}",
     *     tags={"Cities"},
     *     summary="Obter detalhes de uma cidade",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Cidade encontrada",
     *         @OA\JsonContent(ref="#/components/schemas/City")
     *     ),
     *     @OA\Response(response=401, description="Unauthorized"),
     *     @OA\Response(response=404, description="Not Found")
     * )
     */
    public function show(City $city)
    {
        return response()->json($city);
    }

    // POST /api/cities
    /**
     * @OA\Post(
     *     path="/api/cities",
     *     tags={"Cities"},
     *     summary="Criar uma nova cidade",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name","state","country"},
     *             @OA\Property(property="name",    type="string", example="São Paulo"),
     *             @OA\Property(property="state",   type="string", example="SP"),
     *             @OA\Property(property="country", type="string", example="Brazil")
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Cidade criada",
     *         @OA\JsonContent(ref="#/components/schemas/City")
     *     ),
     *     @OA\Response(response=401, description="Unauthorized"),
     *     @OA\Response(response=403, description="Forbidden"),
     *     @OA\Response(response=422, description="Validation Error")
     * )
     */
    public function store(StoreCityRequest $request)
    {
        $data = $request->validated();
        $data['entity_id'] = EntityContext::resolve($request);

        $city = City::create($data);
        return response()->json($city, 201);
    }

    // PUT/PATCH /api/cities/{city}
    /**
     * @OA\Put(
     *     path="/api/cities/{id}",
     *     tags={"Cities"},
     *     summary="Atualizar uma cidade",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\RequestBody(
     *         @OA\JsonContent(
     *             @OA\Property(property="name",    type="string", example="Campinas"),
     *             @OA\Property(property="state",   type="string", example="SP"),
     *             @OA\Property(property="country", type="string", example="Brazil")
     *         )
     *     ),
     *     @OA\Response(response=200, description="Cidade atualizada"),
     *     @OA\Response(response=401, description="Unauthorized"),
     *     @OA\Response(response=403, description="Forbidden"),
     *     @OA\Response(response=404, description="Not Found"),
     *     @OA\Response(response=422, description="Validation Error")
     * )
     */
    public function update(UpdateCityRequest $request, City $city)
    {
        $payload = $request->validated();

        unset($payload['entity_id']);

        $city->update($payload);
        return response()->json($city);
    }

    // DELETE /api/cities/{city}
    /**
     * @OA\Delete(
     *     path="/api/cities/{id}",
     *     tags={"Cities"},
     *     summary="Excluir uma cidade",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\Response(response=204, description="No Content"),
     *     @OA\Response(response=401, description="Unauthorized"),
     *     @OA\Response(response=403, description="Forbidden"),
     *     @OA\Response(response=404, description="Not Found")
     * )
     */
    public function destroy(Request $request, City $city)
    {
        if (! $request->user()->isAdmin()) {
            abort(403, 'Somente ADMIN pode excluir cidades.');
        }
        $city->delete();
        return response()->json(null, 204);
    }
}
