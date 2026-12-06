<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class ComingSoonController extends Controller
{
    public function __invoke(Request $request): View
    {
        $routeName = $request->route()?->getName() ?? '';

        $item = collect(config('navigation'))
            ->flatMap(fn (array $group) => $group['items'] ?? [])
            ->firstWhere('route', $routeName);

        return view('modules.coming-soon', [
            'module' => $item['label'] ?? 'Module',
            'icon' => $item['icon'] ?? 'construction',
        ]);
    }
}
