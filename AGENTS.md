# AGENTS.md

Diretivas para agentes de IA e desenvolvedores trabalhando neste projeto.

## Projeto
- API Laravel 10 para operacao de frota, checklists, atividades operacionais, rotas legadas, despesas, abastecimentos, usuarios, empresas, entidades e sincronizacao offline.
- Stack principal: PHP `^8.1`, Laravel `^10.10`, Sanctum `^3.3`, PHPUnit `^10.1`.
- Ambiente local atual: Windows/WAMP em `C:\wamp64\www\axisops-api`.
- Sempre preservar isolamento multi-entidade. Bugs de `entity_id` sao criticos.

## Estrutura
- `app/Http/Controllers/Api/`: controllers da API, autenticacao, CRUDs e sync offline.
- `app/Http/Requests/`: Form Requests para validacao, normalizacao e autorizacao.
- `app/Models/`: modelos Eloquent (`Activity`, `ActivityType`, `Checklist`, `ChecklistAnswer`, `VehicleRoute`, `Expense`, `Refuel`, etc.).
- `app/Policies/`: policies por recurso.
- `app/Support/EntityContext.php`: resolucao e escopo de entidade ativa.
- `routes/api.php`: rotas principais, recursos autenticados e endpoints de sync.
- `database/migrations/`: schema, indices e restricoes.
- `database/factories/`: factories usadas nos testes.
- `database/seeders/`: massa local para desenvolvimento manual.
- `tests/Feature/`: testes HTTP da API, auth, permissoes, sync e idempotencia.
- `tests/Unit/`: testes unitarios de regras isoladas, especialmente `EntityContext`.
- `scripts/run-tests.ps1`: rotina automatizada padrao para testes.
- `offline_sync_queue_endpoints.md`: contrato da fila de sync offline.
- `offline_sync_recommended_flow.mmd` e `offline_sync_queue_sequence.mmd`: diagramas de fluxo.

## Comandos Padrao
- Rodar toda a suite: `composer test`
- Rodar unitarios: `composer test:unit`
- Rodar features: `composer test:feature`
- Rodar com filtro: `powershell -NoProfile -ExecutionPolicy Bypass -File scripts/run-tests.ps1 -Filter OfflineSyncTest`
- Rodar uma suite com perfil: `powershell -NoProfile -ExecutionPolicy Bypass -File scripts/run-tests.ps1 -Suite Feature -Profile`
- Cobertura: `powershell -NoProfile -ExecutionPolicy Bypass -File scripts/run-tests.ps1 -Coverage`

## Rotina de Testes
- A rotina oficial e `scripts/run-tests.ps1`.
- Ela define `APP_ENV=testing`, SQLite em memoria, cache/session/queue isolados, Telescope/Pulse desligados e limpa caches com `php artisan optimize:clear --env=testing`.
- O `phpunit.xml` tambem define ambiente `testing`, `DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:` e `APP_KEY`.
- Testes devem usar `RefreshDatabase` quando tocarem banco.
- Preferir factories em testes automatizados. Seeders sao para validacao manual/local.
- Para testes autenticados, usar `Laravel\Sanctum\Sanctum::actingAs($user)`.
- Para upload/fotos em testes, usar `Storage::fake('public')` e `UploadedFile::fake()`.
- Para base64 em testes, pode usar uma imagem PNG 1x1 em data URI.
- Antes de finalizar mudancas de API, rodar ao menos `composer test`; para mudancas pequenas e isoladas, tambem rodar o filtro especifico durante o desenvolvimento.

## Observacao de Ambiente
- O PHP CLI local pode emitir aviso de Xdebug: `Failed loading ... php_xdebug...dll`.
- Esse aviso nao impede os testes comuns, mas cobertura exige Xdebug/PCOV funcional.
- Se a cobertura falhar, corrigir o caminho do `zend_extension` no `php.ini` do WAMP ou desativar/remover a extensao quebrada.
- Se `rg.exe` retornar acesso negado neste ambiente, usar `Get-ChildItem`, `Select-String` ou comandos PowerShell nativos.

## Autenticacao
- Login: `POST /api/login`.
- Usar `Authorization: Bearer <token>` nas rotas protegidas.
- Logout: `POST /api/logout`.
- Rotas protegidas ficam em grupo `auth:sanctum` em `routes/api.php`.
- Muitos controllers tambem usam middleware/policies; nao contornar isso com queries diretas em controllers.

## Multi-Entidade
- `EntityContext` e a fonte de verdade para entidade ativa.
- Usuarios comuns sempre usam o `entity_id` do usuario autenticado.
- Super admins podem selecionar entidade via `X-Entity-Id`, query `entity_id` ou payload `entity_id`.
- Quando uma acao exige entidade explicita para super admin, chamar `EntityContext::resolve($request, true)` ou `EntityContext::scope(..., true)`.
- Listagens devem aplicar `EntityContext::scope(...)` antes de carregar dados.
- Validacoes de relacionamentos devem garantir que `company_id`, `vehicle_id`, `checklist_id`, `question_id` e similares pertencem a mesma entidade resolvida.
- Nunca retornar dados de outra entidade por conveniencia de query.

## Sync Offline
- Endpoints:
  - `POST /api/sync/push`
  - `POST /api/sync/push/checklists`
  - `POST /api/sync/push/checklist-answers`
  - `POST /api/sync/push/activities`
  - `POST /api/sync/push/routes`
  - `GET /api/sync/pull`
- Controller: `app/Http/Controllers/Api/OfflineSyncController.php`.
- O sync faz upsert idempotente por `client_uuid`; quando necessario, usa fallback por `id`.
- Payloads podem enviar `uuid` como alias de `client_uuid`.
- Payloads de sync aceitam fotos em base64 quando suportado pelo recurso.
- Resposta de sync deve agregar `results`, `errors` e `server_time`.
- Nao quebrar compatibilidade com clientes mobile offline sem coordenar migracao.

## Stores Idempotentes por UUID
- Endpoints idempotentes por UUID:
  - `POST /api/checklists`
  - `POST /api/answers`
  - `POST /api/activities`
  - `POST /api/routes`
  - `POST /api/expenses`
  - `POST /api/refuels`
- Campo preferido de entrada: `uuid` obrigatorio e UUID valido.
- Compatibilidade: se `client_uuid` vier sem `uuid`, normalizar para `uuid` no Form Request.
- Persistencia: gravar em `client_uuid`.
- Regra de idempotencia: se existir registro com mesmo `(entity_id, client_uuid)`, retornar o registro existente com `200 OK`.
- Criacao real deve retornar `201 Created`.
- Banco possui restricao unica por tenant `(entity_id, client_uuid)` nas tabelas de sync.

## Ordem de Sync no Mobile
- Criar/enviar checklists primeiro.
- Persistir o `id` de servidor retornado para cada checklist.
- Enviar checklist answers depois, usando `checklist_id` do servidor ou `checklist_client_uuid` quando aplicavel.
- Enviar activities depois.
- Enviar routes apenas em clientes legados que ainda dependem do contrato antigo.
- Enviar expenses/refuels depois quando presentes no fluxo.
- Em falha transiente de rede/5xx, reenviar com o mesmo UUID.
- Em erro 422, mover item para revisao; nao gerar novo UUID automaticamente.
- `200 OK` em POST idempotente significa sucesso de reenvio, nao erro.

## Banco e Migrations
- Nao editar migrations antigas ja aplicadas em ambiente compartilhado; criar nova migration.
- Tabelas chave do sync: `activity_types`, `activities`, `checklists`, `checklist_answers`, `vehicle_routes`, `expenses`, `refuels`.
- Migration de UUID offline: `database/migrations/2026_02_26_170000_add_client_uuid_to_offline_sync_tables.php`.
- Indices importantes:
  - Unico por tenant: `(entity_id, client_uuid)`.
  - Pull incremental: `(entity_id, updated_at)`.

## Padroes de Implementacao
- Validar entrada em Form Requests, nao diretamente no controller, salvo excecoes pequenas e justificadas.
- Normalizacoes de payload devem ficar em `prepareForValidation()`.
- Usar policies e `$this->authorizeResource(...)` quando o controller for resourceful.
- Manter respostas JSON consistentes com os testes existentes.
- Manter escopo de mudanca pequeno; evitar refatoracoes fora do pedido.
- Ao adicionar novo endpoint sync-related, adicionar teste de auth, entidade, validacao e idempotencia.
- Para dados com fotos, testar upload multipart e base64 quando o endpoint aceitar ambos.

## Historico Relevante
- 2026-03-30:
  - Normalizacao `client_uuid -> uuid` em Form Requests de answers, expenses e refuels.
  - Validacao de UUID nos fluxos de criacao relacionados ao sync.
  - Idempotencia em stores de checklists, answers, routes, expenses e refuels.
  - `OfflineSyncController` passou a aceitar alias `uuid`.
  - Testes de feature atualizados para o contrato de UUID.
  - Suite completa estava passando com 38 testes.
- 2026-05-04:
  - Criada rotina `scripts/run-tests.ps1`.
  - Adicionados atalhos `composer test`, `composer test:unit` e `composer test:feature`.
  - Criado `SKILLS.md` com macetes e observacoes de desenvolvimento.
  - Validacao executada com `composer test`: 38 testes passaram, 102 assertions.
  - Auditoria de seguranca/API:
    - Checklist e checklist answers passaram a validar melhor fotos base64, MIME/tamanho e relacao pergunta-template-entidade.
    - Rotas legadas passaram a aceitar datas ISO no CRUD e a validar `opening_additional_data`/`closing_additional_data` tambem no sync offline.
    - Telescope foi desabilitado por padrao fora de `APP_ENV=local` e headers/parametros sensiveis passaram a ser ocultados.
    - Respostas de validacao em `/api/*` passaram a retornar JSON mesmo sem `Accept: application/json`.
    - Suite completa atual: 45 testes, 135 assertions.
- 2026-05-13:
  - Marca generica atualizada para AxisOps.
  - Criado modulo generico de atividades operacionais com `activity_types` e `activities`.
  - Adicionados endpoints `/api/activity-types`, `/api/activities`, acoes `start`, `complete`, `cancel` e sync `POST /api/sync/push/activities`.
  - `/api/sync/pull` passou a retornar `activity_types` e `activities`.
  - `/routes` mantido como legado por compatibilidade.
  - Validacao executada com `composer test`: 54 testes passaram, 184 assertions.
