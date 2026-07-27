<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Route;

class MenuResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'route' => $this->route,
            // Automatically resolve the full URL if route exists
            'url' => $this->route && Route::has($this->route) ? route($this->route) : null, 
            'children' => MenuResource::collection($this->whenLoaded('children')),
        ];
    }
}
