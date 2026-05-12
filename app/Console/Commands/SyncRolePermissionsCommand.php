<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SyncRolePermissionsCommand extends Command
{
    protected $signature = 'permissions:sync';

    protected $description = 'Sync role_permissions table from config/permissions.php';

    public function handle(): int
    {
        $map = collect(config('permissions', []))
            ->mapWithKeys(fn (array $permissions, string $role) => [strtolower(trim($role)) => $permissions]);

        $roles = DB::table('roles')->select('id', 'role_name')->get();
        $now = now();
        $inserted = 0;

        foreach ($roles as $role) {
            $key = strtolower(trim((string) $role->role_name));
            $permissions = $map->get($key, []);

            foreach ($permissions as $permission) {
                $changed = DB::table('role_permissions')->updateOrInsert(
                    ['role_id' => $role->id, 'permission_name' => $permission],
                    ['updated_at' => $now, 'created_at' => $now],
                );

                if ($changed) {
                    $inserted++;
                }
            }
        }

        $this->info("Role permissions synced. Entries processed: {$inserted}.");

        return self::SUCCESS;
    }
}

