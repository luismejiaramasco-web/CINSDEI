<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\HasMany; // Importamos esto
use NotificationChannels\WebPush\HasPushSubscriptions;

class User extends Authenticatable
{
    use HasFactory, Notifiable, HasPushSubscriptions;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    /**
     * ROLES DISPONIBLES
     */
    const ROL_ADMIN = 'administrador';
    const ROL_VENDEDOR = 'vendedor';
    const ROL_ATENCION = 'atencion_al_cliente';

    protected $fillable = [
        'name',
        'email',
        'password',
        'rol',
        'activo',
        'notify_payment_reminders',
        'permissions',
        'apodo',
        'fecha_nacimiento',
        'foto_path',
        'smtp_settings',
        'mail_template',
        'mail_subject',
    ];

    /**
     * Catálogo central de módulos y funciones controlables por permiso.
     */
    public const PERMISSION_MODULES = [
        [
            'key' => 'dashboard',
            'label' => 'Dashboard',
            'permissions' => [
                ['key' => 'dashboard.view', 'label' => 'Ver panel principal'],
                ['key' => 'dashboard.ai_summary', 'label' => 'Generar resumen IA de afiliados'],
            ],
        ],
        [
            'key' => 'agenda',
            'label' => 'Agenda',
            'permissions' => [
                ['key' => 'agenda.view', 'label' => 'Ver agenda y calendario'],
                ['key' => 'agenda.manage', 'label' => 'Crear, editar y eliminar citas'],
            ],
        ],
        [
            'key' => 'clients',
            'label' => 'Afiliados',
            'permissions' => [
                ['key' => 'clients.view', 'label' => 'Ver listado y ficha de afiliados'],
                ['key' => 'clients.create', 'label' => 'Dar de alta afiliados'],
                ['key' => 'clients.edit', 'label' => 'Editar datos, bancos y comentarios'],
                ['key' => 'clients.delete', 'label' => 'Eliminar afiliados'],
                ['key' => 'clients.documents', 'label' => 'Gestionar expedientes y descargar ZIP'],
                ['key' => 'clients.contracts', 'label' => 'Ver, subir y eliminar contratos bancarios'],
                ['key' => 'clients.sat_credentials', 'label' => 'Ver, descargar y subir FIEL y CSD'],
                ['key' => 'clients.ai_summary', 'label' => 'Generar resumen IA en ficha de afiliado'],
            ],
        ],
        [
            'key' => 'checador',
            'label' => 'Reloj Checador',
            'permissions' => [
                ['key' => 'checador.view', 'label' => 'Ver asistencias y exportar CSV'],
                ['key' => 'checador.manage', 'label' => 'Administrar empleados y borrar checadas'],
            ],
        ],
        [
            'key' => 'concentrados',
            'label' => 'Concentrados Financieros',
            'permissions' => [
                ['key' => 'concentrados.saldos', 'label' => 'Ver Saldos'],
                ['key' => 'concentrados.bancos', 'label' => 'Ver Matriz de Bancos'],
                ['key' => 'concentrados.cortes_pagos', 'label' => 'Ver Cortes y Pagos'],
                ['key' => 'concentrados.terminales', 'label' => 'Ver Terminales MP'],
                ['key' => 'concentrados.terminales_manage', 'label' => 'Crear, editar y eliminar Terminales MP'],
                ['key' => 'concentrados.observaciones', 'label' => 'Ver Observaciones Financieras (Zenfi)'],
                ['key' => 'concentrados.observaciones_manage', 'label' => 'Editar Zenfi, subir imágenes y analizar con IA'],
                ['key' => 'concentrados.creditos_automotrices', 'label' => 'Ver Créditos Automotrices'],
                ['key' => 'concentrados.creditos_automotrices_manage', 'label' => 'Crear, editar y eliminar Créditos Automotrices'],
            ],
        ],
        [
            'key' => 'intranet',
            'label' => 'Intranet',
            'permissions' => [
                ['key' => 'intranet.view', 'label' => 'Ver Intranet, directorio y enviar solicitudes'],
                ['key' => 'intranet.manage', 'label' => 'Publicar avisos, documentos, enlaces y aprobar solicitudes'],
            ],
        ],
        [
            'key' => 'facturacion',
            'label' => 'Facturación CINSDEI',
            'permissions' => [
                ['key' => 'facturacion.access', 'label' => 'Mostrar acceso directo a Facturación CINSDEI'],
            ],
        ],
        [
            'key' => 'admin',
            'label' => 'Administración',
            'permissions' => [
                ['key' => 'users.manage', 'label' => 'Administrar usuarios, roles y permisos'],
                ['key' => 'audit.view', 'label' => 'Ver Bitácora General de Actividad'],
                ['key' => 'company.manage', 'label' => 'Configurar datos y logo de la empresa'],
            ],
        ],
    ];

    /**
     * HELPERS PARA ROLES Y PERMISOS
     */
    public function isAdmin(): bool
    {
        return $this->rol === self::ROL_ADMIN;
    }

    public function isVendedor(): bool
    {
        return $this->rol === self::ROL_VENDEDOR;
    }

    public function isAtencion(): bool
    {
        return $this->rol === self::ROL_ATENCION;
    }

    public function isActive(): bool
    {
        return $this->activo !== false;
    }

    /**
     * @return array<int, string>
     */
    public static function allPermissionKeys(): array
    {
        $keys = [];
        foreach (self::PERMISSION_MODULES as $module) {
            foreach ($module['permissions'] as $perm) {
                $keys[] = $perm['key'];
            }
        }
        return $keys;
    }

    /**
     * @return array<int, string>
     */
    public static function defaultPermissionsForRole(string $rol): array
    {
        $all = self::allPermissionKeys();
        if ($rol === self::ROL_ADMIN) {
            return $all;
        }
        if ($rol === self::ROL_ATENCION) {
            return [
                'dashboard.view',
                'agenda.view',
                'agenda.manage',
                'clients.view',
                'clients.create',
                'clients.edit',
                'clients.documents',
                'concentrados.saldos',
                'concentrados.bancos',
                'concentrados.cortes_pagos',
                'concentrados.terminales',
                'concentrados.observaciones',
                'concentrados.creditos_automotrices',
                'intranet.view',
            ];
        }

        // Vendedor / Consultor: operación completa sin administración del sistema
        return array_values(array_diff($all, ['users.manage', 'audit.view', 'company.manage', 'intranet.manage']));
    }

    /**
     * @return array<string, array<int, string>>
     */
    public static function roleDefaultsMap(): array
    {
        return [
            self::ROL_ADMIN => self::defaultPermissionsForRole(self::ROL_ADMIN),
            self::ROL_VENDEDOR => self::defaultPermissionsForRole(self::ROL_VENDEDOR),
            self::ROL_ATENCION => self::defaultPermissionsForRole(self::ROL_ATENCION),
        ];
    }

    /**
     * Permisos efectivos del usuario (administrador siempre tiene todos; null usa defaults del rol).
     *
     * @return array<int, string>
     */
    public function resolvedPermissions(): array
    {
        if ($this->isAdmin()) {
            return self::allPermissionKeys();
        }
        if (is_array($this->permissions)) {
            return array_values(array_intersect($this->permissions, self::allPermissionKeys()));
        }
        return self::defaultPermissionsForRole((string) $this->rol);
    }

    public function hasPermission(string $permission): bool
    {
        return $this->isAdmin() || in_array($permission, $this->resolvedPermissions(), true);
    }

    public function firstAllowedRoute(): string
    {
        $candidates = [
            'dashboard.view' => 'dashboard',
            'clients.view' => 'clients.index',
            'agenda.view' => 'agenda.index',
            'checador.view' => 'asistencias.index',
            'concentrados.saldos' => 'concentrados.saldos',
            'concentrados.bancos' => 'concentrados.bancos',
            'concentrados.cortes_pagos' => 'concentrados.cortes-pagos',
            'concentrados.terminales' => 'concentrados.terminales',
            'concentrados.observaciones' => 'concentrados.observaciones-financieras',
            'concentrados.creditos_automotrices' => 'concentrados.creditos-automotrices',
            'users.manage' => 'users.index',
            'audit.view' => 'audit.index',
            'company.manage' => 'company.edit',
        ];

        foreach ($candidates as $perm => $routeName) {
            if ($this->hasPermission($perm)) {
                return $routeName;
            }
        }

        return 'profile.edit';
    }

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'activo' => 'boolean',
            'notify_payment_reminders' => 'boolean',
            'fecha_nacimiento' => 'date:Y-m-d',
            'permissions' => 'array',
            'smtp_settings' => 'array',
        ];
    }

    /**
     * === ESTO ES LO QUE FALTABA ===
     * Relación: Un Usuario (Vendedor) TIENE MUCHOS Clientes.
     */
    public function clients(): HasMany
    {
        return $this->hasMany(Client::class);
    }
}