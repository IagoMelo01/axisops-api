<?php

namespace App\Swagger;

use OpenApi\Annotations as OA;

/**
 * @OA\Schema(
 *     schema="Company",
 *     type="object",
 *     title="Company",
 *     @OA\Property(property="id",   type="integer", example=1),
 *     @OA\Property(property="name", type="string",  example="AxisOps Ltda."),
 *     @OA\Property(property="tax_id", type="string", example="00.000.000/0001-00"),
 *     @OA\Property(property="address", type="string", example="Av. Principal, 100"),
 *     @OA\Property(property="created_at", type="string", format="date-time"),
 *     @OA\Property(property="updated_at", type="string", format="date-time")
 * )
 */
class Models {}

/**
 * @OA\Schema(
 *   schema="User",
 *   type="object",
 *   title="User",
 *   @OA\Property(property="id",    type="integer", example=1),
 *   @OA\Property(property="name",  type="string",  example="João Silva"),
 *   @OA\Property(property="email", type="string",  example="joao@exemplo.com"),
 *   @OA\Property(property="role",  type="string",  enum={"ADMIN","DRIVER","MECHANIC"}),
 *   @OA\Property(property="company_id", type="integer", example=1),
 *   @OA\Property(property="created_at", type="string", format="date-time"),
 *   @OA\Property(property="updated_at", type="string", format="date-time")
 * )
 */
class SwaggerModels {}

/**
 * @OA\Schema(
 *   schema="Vehicle",
 *   type="object",
 *   title="Vehicle",
 *   @OA\Property(property="id",                    type="integer", example=1),
 *   @OA\Property(property="company_id",            type="integer", example=1),
 *   @OA\Property(property="contract_id",           type="integer", example=1),
 *   @OA\Property(property="checklist_template_id", type="integer", example=1),
 *   @OA\Property(property="plate",                 type="string",  example="ABC-1234"),
 *   @OA\Property(property="make",                  type="string",  example="Ford"),
 *   @OA\Property(property="model",                 type="string",  example="Fiesta"),
 *   @OA\Property(property="year",                  type="integer", example=2018),
 *   @OA\Property(property="mileage",               type="integer", example=45000),
 *   @OA\Property(property="fuel_type",             type="string",  example="Diesel"),
 *   @OA\Property(property="tank_capacity",         type="number",  format="float", example=60.0),
 *   @OA\Property(property="created_at",            type="string",  format="date-time"),
 *   @OA\Property(property="updated_at",            type="string",  format="date-time")
 * )
 */
class SwaggerModelsVehicle {}

/**
 * @OA\Schema(
 *   schema="VehicleRoute",
 *   type="object",
 *   title="VehicleRoute",
 *   @OA\Property(property="id",              type="integer", format="int64", example=1),
 *   @OA\Property(property="vehicle_id",      type="integer", example=1),
 *   @OA\Property(property="contract_id",     type="integer", example=2, nullable=true),
 *   @OA\Property(property="user_id",         type="integer", example=1),
 *   @OA\Property(property="start_date",      type="string",  format="date-time", example="2025-05-11T08:00:00Z"),
 *   @OA\Property(property="end_date",        type="string",  format="date-time", example="2025-05-11T12:00:00Z"),
 *   @OA\Property(property="origin",          type="string",  example="Depósito"),
 *   @OA\Property(property="destination",     type="string",  example="Cliente X"),
 *   @OA\Property(property="mileage_start",   type="integer", example=10000),
 *   @OA\Property(property="mileage_end",     type="integer", example=10050),
 *   @OA\Property(
 *       property="opening_additional_data",
 *       type="object",
 *       example={"recebedor":"Fulano"}
 *   ),
 *   @OA\Property(
 *       property="closing_additional_data",
 *       type="object",
 *       example={"numero_passageiras":40}
 *   ),
 *   @OA\Property(property="created_at",      type="string",  format="date-time"),
 *   @OA\Property(property="updated_at",      type="string",  format="date-time")
 * )
 */
class SwaggerModelsVehicleRoute {}

/**
 * @OA\Schema(
 *   schema="ChecklistTemplate",
 *   type="object",
 *   title="ChecklistTemplate",
 *   @OA\Property(property="id",          type="integer", example=1),
 *   @OA\Property(property="name",        type="string",  example="Inspeção Diária"),
 *   @OA\Property(property="description", type="string",  example="Template padrão diário"),
 *   @OA\Property(property="created_by",  type="integer", example=1),
 *   @OA\Property(property="created_at",  type="string",  format="date-time"),
 *   @OA\Property(property="updated_at",  type="string",  format="date-time")
 * )
 */
class SwaggerModelsChecklistTemplate {}


/**
 * @OA\Schema(
 *   schema="ChecklistQuestion",
 *   type="object",
 *   title="ChecklistQuestion",
 *   @OA\Property(property="id",                     type="integer", example=1),
 *   @OA\Property(property="checklist_template_id",   type="integer", example=1),
 *   @OA\Property(property="text",                   type="string",  example="Estado do óleo"),
 *   @OA\Property(property="order",                  type="integer", example=1),
 *   @OA\Property(property="require_photo_ok",       type="boolean", example=false),
 *   @OA\Property(property="require_photo_not_ok",   type="boolean", example=true),
 *   @OA\Property(property="created_at",             type="string",  format="date-time"),
 *   @OA\Property(property="updated_at",             type="string",  format="date-time")
 * )
 */
class SwaggerModelsChecklistQuestion {}


/**
 * @OA\Schema(
 *   schema="Checklist",
 *   type="object",
 *   title="Checklist",
 *   @OA\Property(property="id",                    type="integer", example=1),
 *   @OA\Property(property="vehicle_id",            type="integer", example=1),
 *   @OA\Property(property="checklist_template_id", type="integer", example=1),
 *   @OA\Property(property="user_id",               type="integer", example=1),
 *   @OA\Property(property="date",                  type="string",  format="date", example="2025-05-14"),
 *   @OA\Property(property="status",                type="string",  enum={"OK","NOT_OK","DAMAGED"}, example="PENDING"),
 *   @OA\Property(property="observations",          type="string",  example="Nenhuma"),
 *   @OA\Property(property="vehicle_mileage",       type="integer", example=45000),
 *   @OA\Property(property="odometer_photo_path",   type="string",  example="checklist_odometer/uuid.webp"),
 *   @OA\Property(property="created_at",            type="string",  format="date-time"),
 *   @OA\Property(property="updated_at",            type="string",  format="date-time")
 * )
 */
class SwaggerModelsChecklist {}


/**
 * @OA\Schema(
 *   schema="ChecklistAnswer",
 *   type="object",
 *   title="ChecklistAnswer",
 *   @OA\Property(property="id",           type="integer", example=1),
 *   @OA\Property(property="checklist_id", type="integer", example=1),
 *   @OA\Property(property="question_id",  type="integer", example=2),
 *   @OA\Property(property="answer",       type="string",  enum={"OK","NOT_OK","DAMAGED","NA"}),
 *   @OA\Property(property="comment",      type="string",  example="Comentário"),
 *   @OA\Property(property="photo_path",   type="string",  example="checklist_photos/uuid.webp"),
 *   @OA\Property(property="created_at",   type="string",  format="date-time"),
 *   @OA\Property(property="updated_at",   type="string",  format="date-time")
 * )
 */
class SwaggerModelsChecklistAnswer {}

/**
 * @OA\Schema(
 *   schema="City",
 *   type="object",
 *   title="City",
 *   @OA\Property(property="id",      type="integer", example=1),
 *   @OA\Property(property="name",    type="string",  example="Belo Horizonte"),
 *   @OA\Property(property="state",   type="string",  example="MG"),
 *   @OA\Property(property="country", type="string",  example="Brazil"),
 *   @OA\Property(property="created_at", type="string", format="date-time"),
 *   @OA\Property(property="updated_at", type="string", format="date-time")
 * )
 */
class SwaggerModelsCity {}

/**
 * @OA\Schema(
 *   schema="Contract",
 *   type="object",
 *   title="Contract",
 *   @OA\Property(property="id",            type="integer", example=1),
 *   @OA\Property(property="name",          type="string",  example="Contrato A"),
 *   @OA\Property(property="address",       type="string",  example="Serviços de transporte"),
 *   @OA\Property(property="city_id",       type="integer", example=1),
 *   @OA\Property(property="contractor_id", type="integer", example=1),
 *   @OA\Property(property="contracted_id", type="integer", example=2),
 *   @OA\Property(
 *       property="route_additional_fields",
 *       type="array",
 *       @OA\Items(
 *           type="object",
 *           @OA\Property(property="key", type="string", example="recebedor"),
 *           @OA\Property(property="label", type="string", example="Recebedor"),
 *           @OA\Property(property="type", type="string", example="text"),
 *           @OA\Property(property="stage", type="string", example="closing"),
 *           @OA\Property(property="is_required", type="boolean", example=true)
 *       )
 *   ),
 *   @OA\Property(property="created_at",    type="string",  format="date-time"),
 *   @OA\Property(property="updated_at",    type="string",  format="date-time")
 * )
 */
class SwaggerModelsContract {}


