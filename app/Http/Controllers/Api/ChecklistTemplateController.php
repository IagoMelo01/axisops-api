<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreChecklistTemplateRequest;
use App\Http\Requests\UpdateChecklistTemplateRequest;
use App\Models\ChecklistTemplate;
use App\Support\EntityContext;
use Illuminate\Http\Request;
use OpenApi\Annotations as OA;


class ChecklistTemplateController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:sanctum');
        $this->authorizeResource(ChecklistTemplate::class, 'checklist_template');
    }

    // Todos os usuários autenticados podem ver
    /**
     * @OA\Get(
     *     path="/api/checklist-templates",
     *     tags={"ChecklistTemplates"},
     *     summary="Listar todos os templates de checklist",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="Lista de templates retornada",
     *         @OA\JsonContent(
     *             type="array",
     *             @OA\Items(ref="#/components/schemas/ChecklistTemplate")
     *         )
     *     ),
     *     @OA\Response(response=401, description="Unauthorized")
     * )
     */
    public function index(Request $request)
    {
        $query = EntityContext::scope(ChecklistTemplate::query()->orderBy('name'), $request);

        return response()->json($query->get());
    }

    /**
     * @OA\Get(
     *     path="/api/checklist-templates/{id}",
     *     tags={"ChecklistTemplates"},
     *     summary="Obter detalhes de um template",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id", in="path", required=true,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Template encontrado",
     *         @OA\JsonContent(ref="#/components/schemas/ChecklistTemplate")
     *     ),
     *     @OA\Response(response=401, description="Unauthorized"),
     *     @OA\Response(response=404, description="Not Found")
     * )
     */
    public function show(ChecklistTemplate $checklistTemplate)
    {
        return response()->json($checklistTemplate);
    }

    // Apenas ADMIN
    /**
     * @OA\Post(
     *     path="/api/checklist-templates",
     *     tags={"ChecklistTemplates"},
     *     summary="Criar um novo template de checklist",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name"},
     *             @OA\Property(property="name",        type="string", example="Inspeção Diária"),
     *             @OA\Property(property="description", type="string", example="Template padrão diário")
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Template criado",
     *         @OA\JsonContent(ref="#/components/schemas/ChecklistTemplate")
     *     ),
     *     @OA\Response(response=401, description="Unauthorized"),
     *     @OA\Response(response=403, description="Forbidden"),
     *     @OA\Response(response=422, description="Validation Error")
     * )
     */
    public function store(StoreChecklistTemplateRequest $request)
    {
        $data = $request->validated();

        $entityId = EntityContext::resolve($request, true);

        $template = ChecklistTemplate::create(
            $data + [
                'created_by' => $request->user()->id,
                'entity_id'  => $entityId,
            ]
        );
        return response()->json($template, 201);
    }

    /**
     * @OA\Put(
     *     path="/api/checklist-templates/{id}",
     *     tags={"ChecklistTemplates"},
     *     summary="Atualizar um template de checklist",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\RequestBody(
     *         @OA\JsonContent(
     *             @OA\Property(property="name",        type="string", example="Inspeção Semanal"),
     *             @OA\Property(property="description", type="string", example="Descrição atualizada")
     *         )
     *     ),
     *     @OA\Response(response=200, description="Template atualizado"),
     *     @OA\Response(response=401, description="Unauthorized"),
     *     @OA\Response(response=403, description="Forbidden"),
     *     @OA\Response(response=404, description="Not Found"),
     *     @OA\Response(response=422, description="Validation Error")
     * )
     */
    public function update(UpdateChecklistTemplateRequest $request, ChecklistTemplate $checklistTemplate)
    {
        $data = $request->validated();

        $entityId = $checklistTemplate->entity_id;

        if ($request->user()->isSuperAdmin() && array_key_exists('entity_id', $data)) {
            $entityId = EntityContext::resolve($request, true);
        }

        $data['entity_id'] = $entityId;

        $checklistTemplate->update($data);
        return response()->json($checklistTemplate);
    }

    /**
     * @OA\Delete(
     *     path="/api/checklist-templates/{id}",
     *     tags={"ChecklistTemplates"},
     *     summary="Excluir um template",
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
    public function destroy(Request $request, ChecklistTemplate $checklistTemplate)
    {
        if (! $request->user()->isAdmin()) {
            abort(403, 'Acesso negado: somente ADMIN pode excluir templates.');
        }
        $checklistTemplate->delete();
        return response()->json(null, 204);
    }
}
