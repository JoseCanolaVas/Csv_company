<?php
use Illuminate\Database\Migrations\Migration;
use App\Support\PermissionCatalog;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
return new class extends Migration {
    public function up(): void {
        foreach (PermissionCatalog::permisos() as $item) {
            if (!in_array($item['value'], ['clientes.ver','clientes.crear','clientes.editar','prestamos.abonar'])) continue;
            Permission::firstOrCreate(['name'=>$item['value'],'guard_name'=>PermissionCatalog::GUARD], ['label'=>$item['label'],'grupo'=>$item['grupo'],'descripcion'=>$item['label'],'estado'=>true]);
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
    public function down(): void { /* Keep permissions and existing role assignments. */ }
};
