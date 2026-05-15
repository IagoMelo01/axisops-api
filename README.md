<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Dados de teste pré-carregados

O comando `php artisan db:seed` popula o ambiente com um conjunto de dados coerente para validar fluxos do AxisOps:

- **Super admin global**: `admin@axisops.local` (senha `Secret123`) vinculado à entidade `super-admin` com acesso a todas as entidades.
- **Entidades de exemplo**: `axisops-demo`, `logistica-norte` e `logistica-sul`, cada uma com cidades, contratos, veículos, checklists e históricos associados.
- **Empresas e usuários**:
  - *axisops-demo*: empresas `AxisOps Matriz` e `AxisOps Serviços Integrados` com gestor (`gestor@axisops.local`), motorista e mecânico.
  - *logistica-norte*: empresas `NorteLog Transportes` e `Amazon Multi Serviços` com papéis de coordenação, motorista e mecânico.
  - *logistica-sul*: empresas `SulCargo Logística` e `Gaúcha Transportes` com time de operações, motorista e mecânico.
- **Histórico operacional**: viagens concluídas, despesas de manutenção preventiva e abastecimentos recentes para todos os veículos sem duplicação entre execuções do seeder.

Todas as contas usam a senha padrão `Secret123` e estão com e-mail confirmado para facilitar o login durante os testes.

## Autenticação e permissões

A API utiliza [Laravel Sanctum](https://laravel.com/docs/sanctum) para emitir tokens pessoais e validar chamadas autenticadas. O fluxo padrão consiste em:

1. Realizar `POST /api/login` com e-mail, senha e (opcionalmente) `device_name` para gerar o token.
2. Enviar o token no header `Authorization: Bearer <token>` em todas as requisições subsequentes.
3. Efetuar logout com `POST /api/logout`, invalidando o token atual.

### Papéis disponíveis

| Papel        | Descrição                                                                 | Escopo padrão |
|--------------|-----------------------------------------------------------------------------|---------------|
| `ADMIN`      | Gestores de frota. Podem gerenciar usuários, empresas, veículos e fluxos.  | Entidade atual|
| `DRIVER`     | Motoristas. Acesso restrito a checklists, rotas, despesas e abastecimentos. | Entidade atual|
| `MECHANIC`   | Equipe de manutenção. Sem acesso administrativo.                           | Entidade atual|
| `SUPER ADMIN`| Usuário `ADMIN` associado à entidade `super-admin`. Pode navegar por todas. | Todas         |

Usuários não super administradores sempre operam dentro da entidade atribuída em `entity_id` e, quando aplicável, restritos à própria `company_id`.

### Multi-entidade na prática

O helper `App\Support\EntityContext` centraliza a resolução da entidade ativa. As regras principais são:

- **Não super admins**: ignoram qualquer tentativa de sobrescrever a entidade; todas as operações utilizam `entity_id` do usuário autenticado.
- **Super admins**: podem selecionar a entidade ativa informando `X-Entity-Id` no header, `entity_id` na query string ou no payload. Caso omitam o valor em ações que exigem contexto explícito (por exemplo, atualizar `entity_id` de um usuário), a API retorna erro de validação `422`.
- **Escopo automático**: endpoints que listam recursos chamam `EntityContext::scope`, garantindo que o filtro por entidade seja aplicado antes de carregar dados do banco.

### Checklist de requisições multi-entidade

- Sempre envie `Authorization: Bearer <token>`.
- Se for super admin e quiser operar em outra entidade, inclua `X-Entity-Id: <id>` ou `?entity_id=<id>`.
- Ao criar/atualizar registros com campos relacionados (ex.: `company_id`), garanta que pertencem à mesma entidade resolvida; caso contrário, um erro `422` será retornado.
- Utilize `GET /api/profile` para confirmar entidade e papel atuais do token.

## SincronizaÃ§Ã£o offline em fila

A API tambÃ©m suporta envio offline item a item (1 request por registro) para reduzir payload em fluxos com foto:

- `POST /api/sync/push/checklists`
- `POST /api/sync/push/checklist-answers`
- `POST /api/sync/push/routes`

Consulte os arquivos abaixo para o contrato detalhado de fila, exemplos e diagramas:

- `offline_sync_queue_endpoints.md`
- `offline_sync_recommended_flow.mmd`
- `offline_sync_queue_sequence.mmd`

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

You may also try the [Laravel Bootcamp](https://bootcamp.laravel.com), where you will be guided through building a modern Laravel application from scratch.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com/)**
- **[Tighten Co.](https://tighten.co)**
- **[WebReinvent](https://webreinvent.com/)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel/)**
- **[Cyber-Duck](https://cyber-duck.co.uk)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Jump24](https://jump24.co.uk)**
- **[Redberry](https://redberry.international/laravel/)**
- **[Active Logic](https://activelogic.com)**
- **[byte5](https://byte5.de)**
- **[OP.GG](https://op.gg)**

## Running the Test Suite

This project relies on [Composer](https://getcomposer.org/) for dependency management. Ensure Composer is installed and run the following commands before executing the tests:

```bash
# Install Composer if not already installed
sudo apt-get update && sudo apt-get install -y composer

# Install dependencies
composer install

# Run tests
./vendor/bin/phpunit
```


## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
