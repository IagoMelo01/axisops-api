<?php

namespace App\Providers;

use App\Models\Company;
use App\Models\Activity;
use App\Models\ActivityType;
use App\Models\User;
use App\Policies\ActivityPolicy;
use App\Policies\ActivityTypePolicy;
use App\Policies\CompanyPolicy;
use App\Policies\UserPolicy;
use App\Models\Vehicle;
use App\Policies\VehiclePolicy;
use App\Models\Contract;
use App\Policies\ContractPolicy;
use App\Models\City;
use App\Policies\CityPolicy;
use App\Models\ChecklistTemplate;
use App\Policies\ChecklistTemplatePolicy;
use App\Models\ChecklistQuestion;
use App\Policies\ChecklistQuestionPolicy;
use App\Models\Checklist;
use App\Policies\ChecklistPolicy;
use App\Models\ChecklistAnswer;
use App\Policies\ChecklistAnswerPolicy;
use App\Models\VehicleRoute;
use App\Policies\VehicleRoutePolicy;
use App\Models\Expense;
use App\Policies\ExpensePolicy;
use App\Models\Refuel;
use App\Models\Entity;
use App\Policies\RefuelPolicy;
use App\Policies\EntityPolicy;



// use Illuminate\Support\Facades\Gate;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        Company::class             => CompanyPolicy::class,
        ActivityType::class        => ActivityTypePolicy::class,
        Activity::class            => ActivityPolicy::class,
        User::class                => UserPolicy::class,
        Vehicle::class             => VehiclePolicy::class,
        Contract::class            => ContractPolicy::class,
        City::class                => CityPolicy::class,
        ChecklistTemplate::class   => ChecklistTemplatePolicy::class,
        ChecklistQuestion::class   => ChecklistQuestionPolicy::class,
        Checklist::class           => ChecklistPolicy::class,
        ChecklistAnswer::class     => ChecklistAnswerPolicy::class,
        VehicleRoute::class        => VehicleRoutePolicy::class,
        Expense::class             => ExpensePolicy::class,
        Refuel::class              => RefuelPolicy::class,
        Entity::class              => EntityPolicy::class,
    ];


    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        //
        $this->registerPolicies();
    }
}
