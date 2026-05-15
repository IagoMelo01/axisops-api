<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreChecklistAnswerRequest;
use App\Http\Requests\UpdateChecklistAnswerRequest;
use App\Http\Requests\BulkChecklistAnswerRequest;
use App\Models\ChecklistAnswer;
use App\Models\Checklist;
use App\Models\ChecklistQuestion;
use App\Support\EntityContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use OpenApi\Annotations as OA;


class ChecklistAnswerController extends Controller
{
    public function __construct()
    {
        // se quiser, proteja com middleware de auth:sanctum
        $this->middleware('auth:sanctum');
        $this->authorizeResource(ChecklistAnswer::class, 'answer');
    }

    /**
     * @OA\Get(
     *     path="/api/answers",
     *     tags={"ChecklistAnswers"},
     *     summary="Listar respostas de checklist",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="checklist_id", in="query", required=false,
     *         @OA\Schema(type="integer", example=1),
     *         description="Filtrar por checklist_id"
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Lista de respostas retornada",
     *         @OA\JsonContent(
     *             type="array",
     *             @OA\Items(ref="#/components/schemas/ChecklistAnswer")
     *         )
     *     ),
     *     @OA\Response(response=401, description="Unauthorized")
     * )
     */
    public function index(Request $request)
    {
        // listar todas as respostas de um checklist
        $checklistId = $request->query('checklist_id');
        $query = EntityContext::scope(ChecklistAnswer::query()->orderByDesc('created_at'), $request);

        if ($checklistId) {
            $query->where('checklist_id', $checklistId);
        }

        return response()->json($query->get());
    }

    /**
     * @OA\Post(
     *     path="/api/answers",
     *     tags={"ChecklistAnswers"},
     *     summary="Criar uma resposta de checklist",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\MediaType(
     *             mediaType="multipart/form-data",
     *             @OA\Schema(
     *                 required={"checklist_id","question_id","answer"},
     *                 @OA\Property(property="checklist_id", type="integer", example=1),
     *                 @OA\Property(property="question_id",  type="integer", example=2),
     *                 @OA\Property(property="answer",       type="string", enum={"OK","NOT_OK","DAMAGED","NA"}, example="OK"),
     *                 @OA\Property(property="comment",      type="string", example="Tudo certo"),
     *                 @OA\Property(property="photo",        type="string", format="binary")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Resposta criada",
     *         @OA\JsonContent(ref="#/components/schemas/ChecklistAnswer")
     *     ),
     *     @OA\Response(response=401, description="Unauthorized"),
     *     @OA\Response(response=422, description="Validation Error")
     * )
     */
    public function store(StoreChecklistAnswerRequest $request): JsonResponse
    {
        $data = $request->validated();
        $entityId = EntityContext::resolve($request);

        $existingAnswer = ChecklistAnswer::query()
            ->where('entity_id', $entityId)
            ->where('client_uuid', $data['uuid'])
            ->first();

        if ($existingAnswer) {
            $existingAnswer->photo_url = $existingAnswer->photo_path
                ? asset('storage/' . $existingAnswer->photo_path)
                : null;

            return response()->json($existingAnswer, 200);
        }

        Validator::make(
            ['uuid' => $data['uuid']],
            [
                'uuid' => [
                    'required',
                    'uuid',
                    Rule::unique('checklist_answers', 'client_uuid')->where(fn ($query) => $query->where('entity_id', $entityId)),
                ],
            ]
        )->validate();

        $checklist = Checklist::query()->findOrFail($data['checklist_id']);

        if ($checklist->entity_id !== $entityId) {
            throw ValidationException::withMessages([
                'checklist_id' => __('validation.in', ['attribute' => 'checklist_id']),
            ]);
        }

        $question = ChecklistQuestion::query()->findOrFail($data['question_id']);
        $this->ensureQuestionMatchesChecklist($question, $checklist);

        // 3) Se veio arquivo, processa compressão + conversão para WebP
        // se recebeu foto, armazena **sem modificar**
        if ($request->hasFile('photo')) {
            // armazena em storage/app/public/checklist_photos
            $data['photo_path'] = $request
                ->file('photo')
                ->store('checklist_photos', 'public');
        }

        // Remove o objeto de arquivo para não tentar salvar em coluna inexistente
        unset($data['photo']);

        $this->ensureRequiredPhotoIsPresent($question, $data['answer'], $data['photo_path'] ?? null);

        $data['client_uuid'] = $data['uuid'];
        unset($data['uuid']);

        // 5) Cria a resposta
        $answer = ChecklistAnswer::create(array_merge($data, [
            'entity_id' => $entityId,
        ]));

        // 6) Retorna com URL pública (se quiser)
        $answer->photo_url = $answer->photo_path
            ? asset('storage/' . $answer->photo_path)
            : null;

        return response()->json($answer, 201);
    }

    /**
     * @OA\Get(
     *     path="/api/answers/{id}",
     *     tags={"ChecklistAnswers"},
     *     summary="Obter uma resposta de checklist",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Resposta encontrada",
     *         @OA\JsonContent(ref="#/components/schemas/ChecklistAnswer")
     *     ),
     *     @OA\Response(response=401, description="Unauthorized"),
     *     @OA\Response(response=404, description="Not Found")
     * )
     */
    public function show(ChecklistAnswer $answer)
    {
        return response()->json($answer);
    }

    /**
     * @OA\Put(
     *     path="/api/answers/{id}",
     *     tags={"ChecklistAnswers"},
     *     summary="Atualizar uma resposta de checklist",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\RequestBody(
     *         @OA\MediaType(
     *             mediaType="multipart/form-data",
     *             @OA\Schema(
     *                 @OA\Property(property="answer",  type="string", enum={"OK","NOT_OK","DAMAGED","NA"}),
     *                 @OA\Property(property="comment", type="string"),
     *                 @OA\Property(property="photo",   type="string", format="binary")
     *             )
     *         )
     *     ),
     *     @OA\Response(response=200, description="Resposta atualizada"),
     *     @OA\Response(response=401, description="Unauthorized"),
     *     @OA\Response(response=404, description="Not Found"),
     *     @OA\Response(response=422, description="Validation Error")
     * )
     */
    public function update(UpdateChecklistAnswerRequest $request, ChecklistAnswer $answer)
    {
        $data = $request->validated();
        $answer->loadMissing(['checklist', 'question']);

        if ($request->hasFile('photo')) {
            // opcional: excluir arquivo antigo...
            $data['photo_path'] = $request
                ->file('photo')
                ->store('checklist_photos', 'public');
        }

        unset($data['photo']);

        $answerValue = $data['answer'] ?? $answer->answer;
        $photoPath = $data['photo_path'] ?? $answer->photo_path;

        $this->ensureQuestionMatchesChecklist($answer->question, $answer->checklist);
        $this->ensureRequiredPhotoIsPresent($answer->question, $answerValue, $photoPath);

        $answer->update($data);
        return response()->json($answer);
    }

    /**
     * @OA\Delete(
     *     path="/api/answers/{id}",
     *     tags={"ChecklistAnswers"},
     *     summary="Excluir uma resposta de checklist",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\Response(response=204, description="No Content"),
     *     @OA\Response(response=401, description="Unauthorized"),
     *     @OA\Response(response=404, description="Not Found")
     * )
     */
    public function destroy(ChecklistAnswer $answer)
    {
        $answer->delete();
        return response()->json(null, 204);
    }




    /**
     * @OA\Post(
     *     path="/api/checklists/{checklist}/answers/bulk",
     *     tags={"ChecklistAnswers"},
     *     summary="Criar múltiplas respostas de checklist em lote",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="checklist", in="path", required=true, description="ID da instância de checklist",
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\MediaType(
     *             mediaType="multipart/form-data",
     *             @OA\Schema(
     *                 required={"answers"},
     *                 @OA\Property(
     *                     property="answers",
     *                     type="array",
     *                     @OA\Items(
     *                         type="object",
     *                         @OA\Property(property="question_id", type="integer", example=3),
     *                         @OA\Property(property="answer",       type="string", enum={"OK","NOT_OK","DAMAGED","NA"}, example="NOT_OK"),
     *                         @OA\Property(property="comment",      type="string", example="Comentário detalhado"),
     *                         @OA\Property(property="photo",        type="string", format="binary", description="Imagem opcional do item")
     *                     )
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Respostas criadas/atualizadas com sucesso",
     *         @OA\JsonContent(
     *             type="array",
     *             @OA\Items(ref="#/components/schemas/ChecklistAnswer")
     *         )
     *     ),
     *     @OA\Response(response=401, description="Unauthorized"),
     *     @OA\Response(response=403, description="Forbidden"),
     *     @OA\Response(response=422, description="Validation Error")
     * )
     */
    public function bulkStore(BulkChecklistAnswerRequest $request, Checklist $checklist)
    {
        $this->authorize('update', $checklist);
        $this->authorize('create', ChecklistAnswer::class);

        $data = $request->validated();
        $results = [];

        $entityId = EntityContext::resolve($request);

        if ($checklist->entity_id !== $entityId) {
            throw ValidationException::withMessages([
                'entity_id' => __('validation.in', ['attribute' => 'entity_id']),
            ]);
        }

        DB::transaction(function () use ($data, $checklist, &$results, $request) {
            foreach ($data['answers'] as $item) {
                // 1) Se houver arquivo, armazena *inteiro* no disco public
                $question = ChecklistQuestion::query()->findOrFail($item['question_id']);
                $this->ensureQuestionMatchesChecklist($question, $checklist);

                $existingAnswer = $checklist->answers()
                    ->where('question_id', $question->id)
                    ->first();

                if (isset($item['photo']) && $item['photo'] instanceof UploadedFile) {
                    $item['photo_path'] = $item['photo']
                        ->store('checklist_photos', 'public');
                }

                // 2) Remove a chave photo para não tentar gravar coluna inexistente
                unset($item['photo']);

                $photoPath = $item['photo_path'] ?? $existingAnswer?->photo_path;
                $this->ensureRequiredPhotoIsPresent($question, $item['answer'], $photoPath);

                // 3) Cria ou atualiza a resposta
                $answer = $checklist->answers()->updateOrCreate(
                    ['question_id' => $item['question_id']],
                    array_merge($item, [
                        'user_id' => $request->user()->id,
                        'entity_id' => $checklist->entity_id,
                    ])
                );

                $results[] = $answer;
            }
        });

        // 4) Recalcula o status do checklist
        $checklist->recalculateStatus();

        return response()->json($results, 201);
    }

    private function ensureQuestionMatchesChecklist(ChecklistQuestion $question, Checklist $checklist): void
    {
        if ((int) $question->entity_id !== (int) $checklist->entity_id) {
            throw ValidationException::withMessages([
                'question_id' => __('validation.in', ['attribute' => 'question_id']),
            ]);
        }

        if (
            $checklist->checklist_template_id
            && (int) $question->checklist_template_id !== (int) $checklist->checklist_template_id
        ) {
            throw ValidationException::withMessages([
                'question_id' => ['Pergunta nao pertence ao template do checklist.'],
            ]);
        }
    }

    private function ensureRequiredPhotoIsPresent(ChecklistQuestion $question, string $answer, ?string $photoPath): void
    {
        if ($answer === 'OK' && $question->require_photo_ok && empty($photoPath)) {
            throw ValidationException::withMessages([
                'photo' => ['Foto obrigatória quando OK para esta pergunta'],
            ]);
        }

        if ($answer === 'NOT_OK' && $question->require_photo_not_ok && empty($photoPath)) {
            throw ValidationException::withMessages([
                'photo' => ['Foto obrigatória quando NOT_OK para esta pergunta'],
            ]);
        }
    }
}
