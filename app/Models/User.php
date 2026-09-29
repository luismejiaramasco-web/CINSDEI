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
        'apodo',
        'foto_path',
        'smtp_settings',
        'mail_template',
        'mail_subject',
    ];

    /**
     * HELPERS PARA ROLES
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

    /* Permiso para ver/gestionar cotizaciones y catálogos */
    public function canManageQuotations(): bool
    {
        return $this->isAdmin() || $this->isVendedor();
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