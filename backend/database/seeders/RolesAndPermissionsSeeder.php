<?php

namespace Database\Seeders;

use App\Modules\Users\Models\Permission;
use App\Modules\Users\Models\Role;
use Illuminate\Database\Seeder;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            // Catalogue & boutique
            'products.create', 'products.update', 'products.delete', 'products.publish',
            'products.import', 'products.bulk_edit',
            // Commandes
            'orders.view', 'orders.manage', 'orders.refund', 'orders.manual_create',
            // Finances
            'finances.view', 'finances.withdraw', 'finances.remit',
            // Livreurs
            'couriers.view', 'couriers.validate', 'couriers.suspend',
            'deliveries.assign', 'deliveries.override',
            // Admin
            'admin.users', 'admin.shops', 'admin.categories', 'admin.zones',
            'admin.tariffs', 'admin.subscriptions', 'admin.disputes', 'admin.reports',
            'admin.audit', 'admin.settings', 'admin.content', 'admin.support',
            'admin.blacklist', 'admin.sanctions',
            // Support
            'support.tickets',
        ];

        foreach ($permissions as $key) {
            Permission::firstOrCreate(['key' => $key]);
        }

        $roles = [
            ['name' => 'Client', 'slug' => 'client', 'audience' => 'client'],
            ['name' => 'Commerçant', 'slug' => 'merchant', 'audience' => 'merchant'],
            ['name' => 'Employé de boutique', 'slug' => 'shop_employee', 'audience' => 'merchant'],
            ['name' => 'Livreur', 'slug' => 'courier', 'audience' => 'courier'],
            ['name' => 'Gestionnaire de point relais', 'slug' => 'relay_manager', 'audience' => 'relay'],
            ['name' => 'Administrateur', 'slug' => 'admin', 'audience' => 'admin'],
        ];

        foreach ($roles as $data) {
            Role::firstOrCreate(['slug' => $data['slug']], $data);
        }

        // Administrateur : toutes les permissions.
        $admin = Role::where('slug', 'admin')->firstOrFail();
        $admin->permissions()->sync(Permission::pluck('id'));

        // Commerçant : catalogue, commandes, finances de sa boutique.
        $merchant = Role::where('slug', 'merchant')->firstOrFail();
        $merchant->permissions()->sync(Permission::whereIn('key', [
            'products.create', 'products.update', 'products.delete', 'products.publish',
            'products.import', 'products.bulk_edit',
            'orders.view', 'orders.manage', 'orders.manual_create',
            'finances.view', 'finances.withdraw',
        ])->pluck('id'));

        // Employé : catalogue et préparation, PAS les finances (RF-CPT-06).
        $employee = Role::where('slug', 'shop_employee')->firstOrFail();
        $employee->permissions()->sync(Permission::whereIn('key', [
            'products.create', 'products.update', 'products.publish',
            'orders.view', 'orders.manage',
        ])->pluck('id'));

        // Livreur : ses courses et son portefeuille.
        $courier = Role::where('slug', 'courier')->firstOrFail();
        $courier->permissions()->sync(Permission::whereIn('key', [
            'orders.view', 'deliveries.assign', 'finances.view', 'finances.withdraw',
        ])->pluck('id'));
    }
}
