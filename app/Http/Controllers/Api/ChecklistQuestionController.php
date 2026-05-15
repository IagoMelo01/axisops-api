<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreChecklistQuestionRequest;
use App\Http\Requests\UpdateChecklistQuestionRequest;
use App\Models\ChecklistQuestion;
use App\Models\ChecklistTemplate;
use App\Support\EntityContext;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use OpenApi\Annotations as OA;


class ChecklistQuestionController extends Controller
{
    public function __construct()
    {
        // Apenas ADMIN pode gerenciar perguntas
        // $this->middleware(function ($request, $next) {
        //     if (! $request->user()->isAdmin()) {
        //         abort(403, 'Acesso negado: somente ADMIN pode gerenciar perguntas.');
        //     }
        //     return $next($request);
        // });

        $this->middleware('auth:sanctum');
        $this->authorizeResource(ChecklistQuestion::class, 'question');
    }


    /**
     * @OA\Get(
     *     path="/api/questions",
     *     tags={"ChecklistQuestions"},
     *     summary="Listar todas as perguntas de checklist",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="template_id", in="query", required=false,
     *         @OA\Schema(type="integer", example=1),
     *         description="Filtrar por checklist_template_id"
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Lista de perguntas retornada",
     *         @OA\JsonContent(
     *             type="array",
     *             @OA\Items(ref="#/components/schemas/ChecklistQuestion")
     *         )
     *     ),
     *     @OA\Response(response=401, description="Unauthorized"),
     *     @OA\Response(response=403, description="Forbidden")
     * )
     */
    public function index(Request $request)
    {
        $this->authorize('viewAny', ChecklistQuestion::class);

        $query = EntityContext::scope(
            ChecklistQuestion::query()->orderBy('order'),
            $request
        );

        if ($templateId = $request->query('template_id')) {
            $query->where('checklist_template_id', $templateId);
        }

        return $query->get();
    }

    /**
     * @OA\Post(
     *     path="/api/questions",
     *     tags={"ChecklistQuestions"},
     *     summary="Criar uma nova pergunta de checklist",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"checklist_template_id","text"},
     *             @OA\Property(property="checklist_template_id", type="integer", example=1),
     *             @OA\Property(property="text",                  type="string",  example="Estado dos pneus"),
     *             @OA\Property(property="order",                 type="integer", example=1),
     *             @OA\Property(property="require_photo_ok",      type="boolean", example=false),
     *             @OA\Property(property="require_photo_not_ok",  type="boolean", example=true)
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Pergunta criada",
     *         @OA\JsonContent(ref="#/components/schemas/ChecklistQuestion")
     *     ),
     *     @OA\Response(response=401, description="Unauthorized"),
     *     @OA\Response(response=403, description="Forbidden"),
     *     @OA\Response(response=422, description="Validation Error")
     * )
     */
    public function store(StoreChecklistQuestionRequest $request)
    {
        $data = $request->validated();

        $entityId = EntityContext::resolve($request, true);

        $template = ChecklistTemplate::query()->find($data['checklist_template_id']);

        if (! $template || $template->entity_id !== $entityId) {
            throw ValidationException::withMessages([
                'checklist_template_id' => __('validation.in', ['attribute' => 'checklist_template_id']),
            ]);
        }

        $question = ChecklistQuestion::create([
            'checklist_template_id' => $data['checklist_template_id'],
            'text'                  => $data['text'],
            'order'                 => $data['order'] ?? 0,
            'require_photo_ok'      => $data['require_photo_ok'] ?? false,
            'require_photo_not_ok'  => $data['require_photo_not_ok'] ?? false,
            'entity_id'             => $entityId,
        ]);

        return response()->json($question, 201);
    }

    /**
     * @OA\Get(
     *     path="/api/questions/{id}",
     *     tags={"ChecklistQuestions"},
     *     summary="Obter detalhes de uma pergunta",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id", in="path", required=true,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Pergunta encontrada",
     *         @OA\JsonContent(ref="#/components/schemas/ChecklistQuestion")
     *     ),
     *     @OA\Response(response=401, description="Unauthorized"),
     *     @OA\Response(response=403, description="Forbidden"),
     *     @OA\Response(response=404, description="Not Found")
     * )
     */
    public function show(ChecklistQuestion $question)
    {
        return response()->json($question);
    }

    /**
     * @OA\Put(
     *     path="/api/questions/{id}",
     *     tags={"ChecklistQuestions"},
     *     summary="Atualizar uma pergunta de checklist",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id", in="path", required=true,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\RequestBody(
     *         @OA\JsonContent(
     *             @OA\Property(property="text",                 type="string",  example="Estado dos faróis"),
     *             @OA\Property(property="order",                type="integer", example=2),
     *             @OA\Property(property="require_photo_ok",     type="boolean"),
     *             @OA\Property(property="require_photo_not_ok", type="boolean")
     *         )
     *     ),
     *     @OA\Response(response=200, description="Pergunta atualizada"),
     *     @OA\Response(response=401, description="Unauthorized"),
     *     @OA\Response(response=403, description="Forbidden"),
     *     @OA\Response(response=404, description="Not Found"),
     *     @OA\Response(response=422, description="Validation Error")
     * )
     */
    public function update(UpdateChecklistQuestionRequest $request, ChecklistQuestion $question)
    {
        $data = $request->validated();

        $question->update([
            'text'                 => $data['text'] ?? $question->text,
            'order'                => $data['order'] ?? $question->order,
            'require_photo_ok'     => $data['require_photo_ok'] ?? $question->require_photo_ok,
            'require_photo_not_ok' => $data['require_photo_not_ok'] ?? $question->require_photo_not_ok,
        ]);

        return response()->json($question);
    }

    /**
     * @OA\Delete(
     *     path="/api/questions/{id}",
     *     tags={"ChecklistQuestions"},
     *     summary="Excluir uma pergunta de checklist",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id", in="path", required=true,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\Response(response=204, description="No Content"),
     *     @OA\Response(response=401, description="Unauthorized"),
     *     @OA\Response(response=403, description="Forbidden"),
     *     @OA\Response(response=404, description="Not Found")
     * )
     */
    public function destroy(ChecklistQuestion $question)
    {
        $question->delete();
        return response()->json(null, 204);
    }
}
