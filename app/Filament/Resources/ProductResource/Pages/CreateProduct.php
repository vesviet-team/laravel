<?php

namespace App\Filament\Resources\ProductResource\Pages;

use App\Filament\Resources\ProductResource;
use Filament\Resources\Pages\CreateRecord;

class CreateProduct extends CreateRecord
{
    protected static string $resource = ProductResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $attributes = is_array($data['attributes_json'] ?? null) ? $data['attributes_json'] : [];
        $gallery = array_values(array_filter((array) ($attributes['gallery'] ?? [])));
        $technical = is_array($data['technical_attributes'] ?? null) ? $data['technical_attributes'] : [];

        $merged = $technical;
        if (! empty($gallery)) {
            $merged['gallery'] = $gallery;
        }

        $data['attributes_json'] = $merged;
        unset($data['technical_attributes']);

        return $data;
    }
}
