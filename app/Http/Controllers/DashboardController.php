<?php

namespace App\Http\Controllers;

use App\Dashboard\DashboardSection;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();

        $sections = collect(glob(app_path('Dashboard/*Section.php')) ?: [])
            ->map(fn (string $file) => 'App\\Dashboard\\'.basename($file, '.php'))
            ->filter(fn (string $class) => class_exists($class) && is_subclass_of($class, DashboardSection::class))
            ->map(fn (string $class) => app($class))
            ->filter(fn (DashboardSection $section) => $section->visibleTo($user))
            ->sortBy(fn (DashboardSection $section) => $section->order())
            ->map(fn (DashboardSection $section) => [
                'key' => $section->key(),
                'data' => $section->data($user),
            ])
            ->values();

        return Inertia::render('dashboard', [
            'today' => now()->translatedFormat('l j \d\e F \d\e Y'),
            'sections' => $sections,
        ]);
    }
}
