<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class DashboardNavigationResolver
{
    public static function resolveFor(?User $user): array
    {
        $roleName = $user?->rol?->nombre ?? 'Sin rol';
        $roleSlug = Str::slug($roleName);
        $navigation = config('dashboard.role_navigation');
        $packages = collect($navigation[$roleSlug] ?? ($navigation['administrador'] ?? []));

        $estadoPostulacion = $user?->postulante?->estado_postulacion;

        $packages = $packages
            ->map(function (array $package) use ($roleSlug, $estadoPostulacion) {
                $items = collect($package['items'])
                    ->filter(function (array $item) use ($roleSlug, $estadoPostulacion) {
                        if ($roleSlug !== 'postulante') {
                            return true;
                        }

                        if (! isset($item['states'])) {
                            return true;
                        }

                        return in_array($estadoPostulacion, $item['states'], true);
                    })
                    ->values()
                    ->all();

                $package['items'] = $items;
                $package['open'] = collect($items)->contains(function (array $item) {
                    return ($item['enabled'] ?? false) && isset($item['route']) && request()->routeIs($item['route']);
                });

                return $package;
            })
            ->filter(fn (array $package) => count($package['items']) > 0)
            ->values();

        return $packages->all();
    }
}
