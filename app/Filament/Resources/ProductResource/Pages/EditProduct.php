<?php

namespace App\Filament\Resources\ProductResource\Pages;

use App\Filament\Resources\ProductResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditProduct extends EditRecord
{
    protected static string $resource = ProductResource::class;

    /** @var array<int, string> */
    private const RESERVED_ATTR_KEYS = ['gallery', 'secondary_image', 'album'];

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    private function isExternalUrl(mixed $value): bool
    {
        return is_string($value)
            && (str_starts_with($value, 'http://') || str_starts_with($value, 'https://') || str_starts_with($value, '//'));
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        if ($this->isExternalUrl($data['image_path'] ?? null)) {
            $data['image_path'] = null;
        }

        $attributes = is_array($data['attributes_json'] ?? null) ? $data['attributes_json'] : [];

        if (is_array($attributes['gallery'] ?? null)) {
            $attributes['gallery'] = array_values(array_filter(
                $attributes['gallery'],
                fn ($item): bool => ! $this->isExternalUrl($item)
            ));
            $data['attributes_json'] = $attributes;
        }

        $technical = [];

        foreach ($attributes as $key => $value) {
            if (in_array($key, self::RESERVED_ATTR_KEYS, true)) {
                continue;
            }

            if (is_array($value) || is_object($value)) {
                $technical[$key] = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            } else {
                $technical[$key] = (string) $value;
            }
        }

        $data['technical_attributes'] = $technical;

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $record = $this->getRecord();
        $existing = is_array($record->getAttribute('attributes_json')) ? $record->getAttribute('attributes_json') : [];
        $formAttributes = is_array($data['attributes_json'] ?? null) ? $data['attributes_json'] : [];
        $technical = is_array($data['technical_attributes'] ?? null) ? $data['technical_attributes'] : [];

        if (empty($data['image_path']) && $this->isExternalUrl($record->getAttribute('image_path'))) {
            $data['image_path'] = $record->getAttribute('image_path');
        }

        $merged = [];

        foreach (['secondary_image', 'album'] as $preservedKey) {
            if (array_key_exists($preservedKey, $existing)) {
                $merged[$preservedKey] = $existing[$preservedKey];
            }
        }

        $existingGallery = is_array($existing['gallery'] ?? null) ? $existing['gallery'] : [];
        $preservedRemote = array_values(array_filter(
            $existingGallery,
            fn ($item): bool => $this->isExternalUrl($item)
        ));
        $uploadedGallery = array_values(array_filter((array) ($formAttributes['gallery'] ?? [])));

        if (! empty($preservedRemote) || ! empty($uploadedGallery)) {
            $merged['gallery'] = array_values(array_unique([...$preservedRemote, ...$uploadedGallery]));
        }

        foreach ($technical as $key => $value) {
            if (in_array($key, self::RESERVED_ATTR_KEYS, true)) {
                continue;
            }

            if (is_string($value)) {
                $decoded = json_decode($value, true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                    $merged[$key] = $decoded;

                    continue;
                }
            }

            $merged[$key] = $value;
        }

        $data['attributes_json'] = $merged;
        unset($data['technical_attributes']);

        return $data;
    }
}
