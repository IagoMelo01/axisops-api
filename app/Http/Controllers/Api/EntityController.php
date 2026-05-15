<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEntityRequest;
use App\Http\Requests\UpdateEntityRequest;
use App\Models\Entity;
use Illuminate\Http\Request;
use OpenApi\Annotations as OA;

class EntityController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:sanctum');
        $this->authorizeResource(Entity::class, 'entity');
    }

    /**
     * @OA\Get(
     *     path="/api/entities",
     *     tags={"Entities"},
     *     summary="Listar entidades disponíveis",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="entity_id",
     *         in="query",
     *         required=false,
     *         description="Filtrar por ID da entidade (apenas super admin)",
     *         @OA\Schema(type="integer", example=2)
     *     ),
     *     @OA\Response(response=200, description="Lista de entidades retornada"),
     *     @OA\Response(response=401, description="Unauthorized")
     * )
     */
    public function index(Request $request)
    {
        $query = Entity::query()->orderBy('name');

        if (! $request->user()->isSuperAdmin()) {
            $query->whereKey($request->user()->entity_id);
        } elseif ($entityId = $request->query('entity_id')) {
            $query->whereKey($entityId);
        }

        return response()->json($query->get());
    }

    /**
     * @OA\Post(
     *     path="/api/entities",
     *     tags={"Entities"},
     *     summary="Criar uma nova entidade",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name","slug"},
     *             @OA\Property(property="name", type="string", example="AxisOps Nordeste"),
     *             @OA\Property(property="slug", type="string", example="axisops-nordeste"),
     *             @OA\Property(property="is_active", type="boolean", example=true)
     *         )
     *     ),
     *     @OA\Response(response=201, description="Entidade criada"),
     *     @OA\Response(response=401, description="Unauthorized"),
     *     @OA\Response(response=403, description="Forbidden"),
     *     @OA\Response(response=422, description="Validation Error")
     * )
     */
    public function store(StoreEntityRequest $request)
    {
        $entity = Entity::create($request->validated());

        return response()->json($entity, 201);
    }

    /**
     * @OA\Get(
     *     path="/api/entities/{id}",
     *     tags={"Entities"},
     *     summary="Exibir detalhes de uma entidade",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer", example=5)),
     *     @OA\Response(response=200, description="Entidade encontrada"),
     *     @OA\Response(response=401, description="Unauthorized"),
     *     @OA\Response(response=403, description="Forbidden"),
     *     @OA\Response(response=404, description="Not Found")
     * )
     */
    public function show(Entity $entity)
    {
        return response()->json($entity);
    }

    /**
     * @OA\Put(
     *     path="/api/entities/{id}",
     *     tags={"Entities"},
     *     summary="Atualizar uma entidade",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer", example=5)),
     *     @OA\RequestBody(
     *         @OA\JsonContent(
     *             @OA\Property(property="name", type="string", example="AxisOps Norte"),
     *             @OA\Property(property="slug", type="string", example="axisops-norte"),
     *             @OA\Property(property="is_active", type="boolean", example=false)
     *         )
     *     ),
     *     @OA\Response(response=200, description="Entidade atualizada"),
     *     @OA\Response(response=401, description="Unauthorized"),
     *     @OA\Response(response=403, description="Forbidden"),
     *     @OA\Response(response=404, description="Not Found"),
     *     @OA\Response(response=422, description="Validation Error")
     * )
     */
    public function update(UpdateEntityRequest $request, Entity $entity)
    {
        $entity->update($request->validated());

        return response()->json($entity);
    }

    /**
     * @OA\Delete(
     *     path="/api/entities/{id}",
     *     tags={"Entities"},
     *     summary="Remover uma entidade",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer", example=5)),
     *     @OA\Response(response=204, description="No Content"),
     *     @OA\Response(response=401, description="Unauthorized"),
     *     @OA\Response(response=403, description="Forbidden"),
     *     @OA\Response(response=404, description="Not Found")
     * )
     */
    public function destroy(Entity $entity)
    {
        $entity->delete();

        return response()->json(null, 204);
    }
}
