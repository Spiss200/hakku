<?php

namespace App\Http\Controllers;

use App\Services\RulePackService;
use Illuminate\View\View;

class CorpusController extends Controller
{
    public function index(RulePackService $rulePackService): View
    {
        return view('corpus.index', [
            'rulePacks' => $rulePackService->all(),
        ]);
    }
}
