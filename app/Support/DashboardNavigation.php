<?php

namespace App\Support;

class DashboardNavigation
{
    /**
     * Build the sidebar navigation items for the given role.
     *
     * Items with a null route are placeholders for features that will be
     * implemented in later stages (rendered as disabled "soon" links).
     *
     * @return array<int, array{label: string, route: ?string, icon: string, active: string}>
     */
    public static function forRole(string $role): array
    {
        $dashboardRoute = $role === 'ketua' ? 'dashboard.ketua' : 'dashboard.anggota';

        $items = [
            ['label' => 'Dashboard', 'route' => $dashboardRoute, 'icon' => 'home', 'active' => 'dashboard'],
        ];

        if ($role === 'ketua') {
            return array_merge($items, [
                ['label' => 'Data Anggota', 'route' => null, 'icon' => 'users', 'active' => 'members'],
                ['label' => 'Periode Iuran', 'route' => null, 'icon' => 'calendar', 'active' => 'periods'],
                ['label' => 'Pembayaran Iuran', 'route' => null, 'icon' => 'credit-card', 'active' => 'payments'],
                ['label' => 'Penggunaan Dana', 'route' => null, 'icon' => 'wallet', 'active' => 'fund-usages'],
                ['label' => 'Riwayat Transaksi', 'route' => null, 'icon' => 'arrows-right-left', 'active' => 'transactions'],
                ['label' => 'Laporan', 'route' => null, 'icon' => 'chart-bar', 'active' => 'reports'],
                ['label' => 'Pengaturan', 'route' => null, 'icon' => 'cog', 'active' => 'settings'],
            ]);
        }

        return array_merge($items, [
            ['label' => 'Riwayat Pembayaran', 'route' => null, 'icon' => 'document-text', 'active' => 'history'],
            ['label' => 'Periode Iuran', 'route' => null, 'icon' => 'calendar', 'active' => 'periods'],
            ['label' => 'Pengaturan', 'route' => null, 'icon' => 'cog', 'active' => 'settings'],
        ]);
    }
}
