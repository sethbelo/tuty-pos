<?php

namespace App\Http\Resources;

use App\Enums\Permission;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role->value,
            'role_label' => $this->role->label(),
            'avatar_url' => $this->avatarUrl(),
            'permissions' => collect(Permission::cases())
                ->filter(fn (Permission $p) => $this->hasPermission($p))
                ->map->value->values(),
        ];
    }
}
