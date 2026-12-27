<?php

namespace App\Http\Controllers;

use App\Services\TrainingStore;

final class TrainingStoreController extends Controller
{
    public function __invoke(TrainingStore $training)
    {
        return response()->view('training-store', app()->call([$training, 'create']))
            ->header('Cache-Control', 'private, no-store')
            ->header('Referrer-Policy', 'no-referrer');
    }
}
