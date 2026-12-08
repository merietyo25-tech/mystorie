<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Log;

class AdminNotification extends Model
{
    protected $fillable = ['admin_id', 'type', 'icon', 'title', 'body', 'data', 'read_at'];

    protected $casts = [
        'data'    => 'array',
        'read_at' => 'datetime',
    ];

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    public function isUnread(): bool
    {
        return is_null($this->read_at);
    }

    /**
     * Crée une notification pour un admin. Ne lève jamais d'exception : une notification
     * est un complément, elle ne doit pas faire échouer l'action du client (virement,
     * message...). En cas d'échec (admin supprimé, base indisponible), on journalise.
     */
    public static function forAdmin(int $adminId, string $type, string $title, string $body, array $data = []): ?self
    {
        $iconMap = [
            'support'  => 'comments',
            'transfer' => 'exchange-alt',
            'account'  => 'user-plus',
            'system'   => 'bell',
        ];

        try {
            return self::create([
                'admin_id' => $adminId,
                'type'     => $type,
                'icon'     => $iconMap[$type] ?? 'bell',
                'title'    => $title,
                'body'     => $body,
                'data'     => $data ?: null,
            ]);
        } catch (\Throwable $e) {
            Log::warning('AdminNotification failed for admin ' . $adminId . ': ' . $e->getMessage());

            return null;
        }
    }

    /**
     * IDs des admins à notifier pour ce client : uniquement l'admin responsable
     * (created_by) + systématiquement
     * tous les super-admins — jamais l'ensemble des admins.
     *
     * Renvoie une liste vide (sans erreur) s'il n'y a aucun admin : rôle super-admin
     * absent de la base, ou admin responsable supprimé.
     */
    public static function recipientAdminIds(User $client): \Illuminate\Support\Collection
    {
        $ids = collect();

        if ($client->created_by) {
            $ids->push($client->created_by);
        }

        $ids = $ids->merge(self::superAdminIds());

        $ids = $ids->filter()->unique()->values();
        if ($ids->isEmpty()) {
            return $ids;
        }

        // Seulement des comptes qui existent encore.
        try {
            return User::whereIn('id', $ids)->pluck('id')->values();
        } catch (\Throwable $e) {
            Log::warning('recipientAdminIds lookup failed: ' . $e->getMessage());

            return collect();
        }
    }

    /** IDs des super-admins ; liste vide si le rôle n'existe pas (Spatie lève sinon RoleDoesNotExist). */
    public static function superAdminIds(): \Illuminate\Support\Collection
    {
        try {
            return User::role('super-admin')->pluck('id');
        } catch (\Throwable $e) {
            Log::warning('superAdminIds lookup failed: ' . $e->getMessage());

            return collect();
        }
    }
}
