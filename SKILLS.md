# SKILLS.md

Habilidades, macetes e observacoes praticas para evoluir esta API Laravel.

## Desenvolvimento Laravel
- Use os padroes nativos do projeto: controller fino, Form Request para validacao/normalizacao, model para relacionamento/casts e policy para autorizacao.
- Em controllers API resource, preserve `$this->authorizeResource(...)` quando ja existir.
- Para normalizar campos equivalentes, use `prepareForValidation()` no Form Request. Exemplo recorrente: `client_uuid` deve virar `uuid` quando `uuid` nao veio.
- Para regras condicionais por entidade, resolva primeiro a entidade com `EntityContext` e aplique `Rule::exists()` ou `Rule::unique()` escopado por `entity_id`.
- Se uma mudanca precisar de schema, crie nova migration. Nao reescreva migrations antigas em um projeto que ja foi executado localmente.
- Evite depender de seeders em codigo de aplicacao ou testes; seeders servem para ambiente manual.

## Autenticacao e Permissoes
- Para testar rotas protegidas, use `Sanctum::actingAs($user)`.
- Para chamadas reais, o fluxo e `POST /api/login`, token Bearer, depois `POST /api/logout`.
- Usuarios comuns nao podem escolher entidade; qualquer header ou payload `entity_id` deve ser ignorado e prevalece o `entity_id` do usuario.
- Super admin e um usuario `ADMIN` vinculado a entidade com slug `super-admin`.
- Super admin sem `X-Entity-Id` pode listar globalmente quando o endpoint permitir, mas acoes que exigem entidade devem retornar 422 se o contexto estiver ausente.
- Sempre teste cenarios com entidade diferente quando mexer em listagens ou validacoes de relacionamento.

## Sync Offline
- UUID estavel e a chave de idempotencia. O app mobile deve reenviar o mesmo UUID em retries.
- O campo preferido para stores e `uuid`; `client_uuid` continua como compatibilidade.
- No banco, o valor final fica em `client_uuid`.
- Duplicata por `(entity_id, client_uuid)` deve retornar o registro existente com `200 OK`.
- Criacao nova deve retornar `201 Created`.
- Endpoints batch de sync retornam arrays em `results` e `errors`, alem de `server_time`.
- Para checklist answers no sync, aceitar `checklist_client_uuid` ajuda quando o app ainda nao recebeu o `id` de servidor.
- Quando uma answer `NOT_OK` e criada, o checklist associado pode precisar refletir status `NOT_OK`; preserve esse comportamento e teste regressao.
- Ordem recomendada da fila: checklists, checklist answers, routes, expenses, refuels.
- Rotas legadas devem validar `opening_additional_data` e `closing_additional_data` contra `contracts.route_additional_fields` tanto no CRUD quanto no sync offline.
- Datas de routes vindas do app podem chegar em ISO 8601; normalize para `Y-m-d H:i:s` antes de persistir.
- Fotos base64 devem ser tratadas como upload real: limite de 5 MB, apenas JPEG/PNG/WEBP/HEIC/HEIF e nunca confiar somente na extensao declarada no data URI.

## Testes Automatizados
- Rotina principal: `composer test`.
- Unitarios: `composer test:unit`.
- Features: `composer test:feature`.
- Filtro direto: `powershell -NoProfile -ExecutionPolicy Bypass -File scripts/run-tests.ps1 -Filter NomeDoTeste`.
- Suite com filtro: `powershell -NoProfile -ExecutionPolicy Bypass -File scripts/run-tests.ps1 -Suite Feature -Filter OfflineSyncTest`.
- A rotina usa SQLite em memoria. Nao escreva teste que dependa do MySQL local.
- Use `RefreshDatabase` em qualquer teste que toque banco.
- Para asserts de API, prefira `assertCreated()`, `assertOk()`, `assertForbidden()`, `assertStatus(422)`, `assertJsonPath()` e `assertDatabaseHas()`.
- Para idempotencia, faca duas requisicoes iguais e confirme que a contagem do registro continua `1`.
- Para tenant isolation, crie duas entidades e confirme que uma nao enxerga dados da outra.
- Para fotos, use `Storage::fake('public')`; nao grave arquivos reais no disco durante teste.
- Para upload multipart, use `UploadedFile::fake()->image('ok.jpg')`.
- Para HEIC, use `UploadedFile::fake()->create('photo.heic', 100, 'image/heic')`.
- Para base64, use data URI pequena de PNG 1x1.
- Tambem teste payload base64 malicioso ou nao-imagem quando mexer em endpoints que gravam em storage publico.
- Rode a suite completa antes de entregar mudancas que afetem controllers, requests, policies, models ou migrations.

## Cenarios de Teste que Valem Ouro
- Login com credenciais validas e invalidas.
- Rotas protegidas sem token retornando 401.
- Usuario comum tentando acessar entidade de outro usuario.
- Super admin com `X-Entity-Id` valido, ausente e invalido.
- Criacao idempotente com mesmo UUID na mesma entidade.
- Criacao com mesmo UUID em entidades diferentes, quando permitido pela regra de negocio.
- Validacao de UUID ausente, malformado e duplicado.
- `client_uuid` enviado sem `uuid` sendo aceito por compatibilidade.
- Pull de sync com `since`, garantindo retorno apenas de registros atualizados depois do marco.
- Batch de sync com um item valido e outro invalido, garantindo agregacao de `results` e `errors`.
- Upload de foto obrigatoria para `OK`, `NOT_OK` e ambos.
- Relacionamento cruzado invalido, por exemplo vehicle de outra entidade em checklist.
- Pergunta de checklist de outra entidade ou de outro template deve retornar 422 e nao criar answer.
- Rota legada com campo desconhecido ou campo obrigatorio ausente deve retornar 422 no CRUD e erro agregado no sync.

## Debug e Diagnostico
- Rotas: `php artisan route:list --path=sync`.
- Limpar caches: `php artisan optimize:clear --env=testing`.
- Teste especifico sem rotina: `php artisan test --filter NomeDoTeste`.
- Suite especifica sem rotina: `php artisan test --testsuite=Feature`.
- Migrations manuais locais: `php artisan migrate:fresh --seed`.
- Inspecao rapida de dados: `php artisan tinker`.
- Se `rg` falhar com acesso negado no Windows, use `Get-ChildItem -Recurse -File` e `Select-String`.
- O aviso local de Xdebug quebrado nao costuma falhar testes comuns, mas vai atrapalhar cobertura.
- Nao rode varias instancias de `scripts/run-tests.ps1` ao mesmo tempo no Windows; a limpeza de cache pode disputar `bootstrap/cache`.

## Macetes de Implementacao
- Antes de criar um registro sync-related, procure existente por `entity_id` e `client_uuid`.
- Guarde o retorno idempotente antes de tentar inserir, para evitar excecao de unique constraint.
- Em validacao `Rule::unique`, aplique `where('entity_id', $entityId)`.
- Ao validar registros relacionados, combine `whereKey($id)` com `where('entity_id', $entityId)`.
- Em respostas idempotentes, retorne o mesmo shape JSON do create sempre que possivel.
- Ao mexer com datas de pull, use timestamps claros e teste com `now()->subDay()` ou `now()->subDays(...)`.
- Se precisar congelar tempo, prefira helpers do Laravel/Carbon em vez de sleeps.
- Nao confie em ids sequenciais fixos em testes; capture ids retornados por factories ou respostas.
- Quando usar super admin em teste, crie a entidade `super-admin` explicitamente com `Entity::SLUG_SUPER_ADMIN`.

## Cuidados Antes de Entregar
- `composer test` passando.
- Nenhuma alteracao acidental em `.env`, cache, vendor ou arquivos gerados.
- `AGENTS.md` atualizado quando o contrato do projeto mudar.
- `SKILLS.md` atualizado quando surgir um macete relevante para desenvolvimento futuro.
- Documentacao de sync atualizada quando endpoints ou payloads mudarem.
