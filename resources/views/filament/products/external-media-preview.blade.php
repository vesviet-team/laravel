@php
    $record = $getRecord();
    $isExternal = fn ($value): bool => is_string($value)
        && (str_starts_with($value, 'http://') || str_starts_with($value, 'https://') || str_starts_with($value, '//'));

    $externalMain = $isExternal($record?->image_path) ? $record->image_path : null;
    $rawGallery = is_array($record?->attributes_json['gallery'] ?? null) ? $record->attributes_json['gallery'] : [];
    $externalGallery = array_values(array_filter($rawGallery, $isExternal));
@endphp

@if ($externalMain || count($externalGallery) > 0)
    <div style="display:flex;flex-direction:column;gap:16px;padding:14px;border-radius:10px;border:1px solid rgba(156,163,175,0.35);background:rgba(156,163,175,0.06);">
        @if ($externalMain)
            <div style="display:flex;flex-direction:column;gap:8px;">
                <div style="font-size:0.875rem;font-weight:600;">Ảnh đại diện hiện tại (URL ngoài)</div>
                <div style="display:flex;flex-wrap:wrap;gap:12px;align-items:center;">
                    <a href="{{ $externalMain }}" target="_blank" rel="noopener noreferrer" style="display:inline-block;line-height:0;">
                        <img
                            src="{{ $externalMain }}"
                            alt="{{ $record?->name }}"
                            style="width:96px;height:96px;object-fit:cover;border-radius:8px;border:1px solid rgba(156,163,175,0.35);"
                        />
                    </a>
                    <div style="font-size:0.75rem;opacity:0.8;max-width:420px;line-height:1.5;">
                        Tải ảnh mới bên dưới để thay thế ảnh đại diện này.
                    </div>
                </div>
            </div>
        @endif

        @if (count($externalGallery) > 0)
            <div style="display:flex;flex-direction:column;gap:8px;">
                <div style="font-size:0.875rem;font-weight:600;">
                    Bộ sưu tập ảnh hiện tại từ URL ngoài ({{ count($externalGallery) }} ảnh)
                </div>
                <div style="display:flex;flex-wrap:wrap;gap:10px;">
                    @foreach ($externalGallery as $url)
                        <a href="{{ $url }}" target="_blank" rel="noopener noreferrer" style="display:inline-block;line-height:0;">
                            <img
                                src="{{ $url }}"
                                alt="{{ $record?->name }}"
                                style="width:80px;height:80px;object-fit:cover;border-radius:8px;border:1px solid rgba(156,163,175,0.35);"
                            />
                        </a>
                    @endforeach
                </div>
                <div style="font-size:0.75rem;opacity:0.8;line-height:1.5;">
                    Ảnh URL ngoài sẽ được giữ nguyên khi lưu; ảnh tải lên bên dưới sẽ được thêm vào bộ sưu tập.
                </div>
            </div>
        @endif
    </div>
@endif
