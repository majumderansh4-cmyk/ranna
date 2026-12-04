<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\SubscriptionPlan;

class PlanController extends ApiController
{
    public function index()
    {
        return $this->success([
            'plans' => SubscriptionPlan::active()->orderBy('price')->get(),
        ]);
    }
}
