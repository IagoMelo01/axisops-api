<?php

namespace App\Swagger;

use OpenApi\Annotations as OA;

/**
 * @OA\Info(
 *   title="AxisOps API",
 *   version="1.0.0",
 *   description="Documentação Swagger da API AxisOps",
 * )
 *
 * @OA\Server(
 *   url="https://axisops.example.com",
 *   description="Servidor de Produção"
 * )
 *
 * @OA\SecurityScheme(
 *   securityScheme="bearerAuth",
 *   type="http",
 *   scheme="bearer",
 *   bearerFormat="JWT"
 * )
 */
class SwaggerConfig
{
    // Esse arquivo não precisa de código; apenas as anotações acima
}
