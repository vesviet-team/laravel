@extends('layouts.storefront')

@pushonce('page_title')
    {{ $selectedCategory ? $selectedCategory->name . ' — ' : '' }}
    {{ $searchKeyword ? 'Tìm kiếm: ' . $searchKeyword . ' — ' : '' }}
    Tất Cả Sản Phẩm — 
@endpushonce

@pushonce('meta_description')Khám phá toàn bộ bộ sưu tập nội thất, đèn trang trí và đồ trang trí nhà cửa cao cấp tại {{ config('app.name', 'Sober Furniture') }}.@endpushonce

@section('content')

<div class="py-10 md:py-14 bg-white">
    <div class="section-wrapper">

        {{-- ── Header Section ── --}}
        <div class="mb-10 text-center">
            <h1 class="text-2xl md:text-3xl font-light tracking-wide text-primary-dark mb-2 uppercase">
                @if($searchKeyword)
                    Kết Quả Tìm Kiếm: "{{ $searchKeyword }}"
                @elseif($selectedCategory)
                    {{ $selectedCategory->name }}
                @else
                    Tất Cả Sản Phẩm
                @endif
            </h1>
            <p class="text-xs md:text-sm text-muted-text font-light">
                Tìm thấy <strong>{{ $products->total() }}</strong> sản phẩm phù hợp
            </p>
        </div>

        {{-- ── Catalog Header Banner (position = catalog_header) ── --}}
        @if($catalogHeaderBanner)
            <div class="mb-10 relative overflow-hidden border border-border-subtle group">
                <a href="{{ route('banner.click', $catalogHeaderBanner->id) }}"
                   target="{{ $catalogHeaderBanner->open_in_new_tab ? '_blank' : '_self' }}"
                   @if($catalogHeaderBanner->open_in_new_tab) rel="noopener noreferrer" @endif
                   class="block relative min-h-[220px] md:min-h-[300px] flex items-center">
                    @if($catalogHeaderBanner->image_url)
                        <img src="{{ $catalogHeaderBanner->image_url }}"
                             alt="{{ $catalogHeaderBanner->title }}"
                             class="absolute inset-0 w-full h-full object-cover group-hover:scale-105 transition-transform duration-700">
                        <div class="absolute inset-0 bg-gradient-to-r from-black/65 via-black/35 to-transparent"></div>
                    @else
                        <div class="absolute inset-0 bg-gradient-to-r from-primary-dark to-[#3a3a3a]"></div>
                    @endif
                    <div class="relative z-10 p-6 md:p-12 max-w-2xl">
                        @if($catalogHeaderBanner->eyebrow)
                            <p class="text-[10px] font-semibold tracking-[0.25em] uppercase text-white/80 mb-2">{{ $catalogHeaderBanner->eyebrow }}</p>
                        @endif
                        <h2 class="text-2xl md:text-4xl font-light text-white leading-tight mb-3">{{ $catalogHeaderBanner->title }}</h2>
                        @if($catalogHeaderBanner->subtitle)
                            <p class="text-sm text-white/80 font-light mb-5 max-w-xl">{{ $catalogHeaderBanner->subtitle }}</p>
                        @endif
                        @if($catalogHeaderBanner->cta_text)
                            <span class="inline-block px-6 py-3 bg-white text-primary-dark text-[10px] font-semibold tracking-[0.2em] uppercase hover:bg-white/90 transition-colors">
                                {{ $catalogHeaderBanner->cta_text }} &rarr;
                            </span>
                        @endif
                    </div>
                </a>
            </div>
        @endif

        {{-- ── Search & Filter Controls Bar ── --}}
        <div class="mb-8 space-y-6">
            
            {{-- Category Filter Pills --}}
            <div class="flex flex-wrap items-center justify-center gap-2" role="navigation" aria-label="Lọc theo danh mục">
                <a href="{{ route('products.index', array_filter(['sort' => $sort, 'q' => $searchKeyword, 'in_stock' => $inStockOnly ? 1 : null])) }}"
                   class="px-4 py-2 text-xs font-medium uppercase tracking-wider transition-all border {{ empty($selectedCategory) ? 'bg-primary-dark text-white border-primary-dark' : 'bg-surface-light text-primary-dark border-border-subtle hover:border-primary-dark' }}">
                    Tất Cả
                </a>
                @foreach($categories as $category)
                    <a href="{{ route('products.index', array_filter(['category' => $category->slug, 'sort' => $sort, 'q' => $searchKeyword, 'in_stock' => $inStockOnly ? 1 : null])) }}"
                       class="px-4 py-2 text-xs font-medium uppercase tracking-wider transition-all border {{ ($selectedCategory && $selectedCategory->id === $category->id) ? 'bg-primary-dark text-white border-primary-dark' : 'bg-surface-light text-primary-dark border-border-subtle hover:border-primary-dark' }}">
                        {{ $category->name }}
                        @if($category->products_count > 0)
                            <span class="text-[10px] opacity-70 ml-1">({{ $category->products_count }})</span>
                        @endif
                    </a>
                @endforeach
            </div>

            {{-- Secondary Bar: Search Form, Stock Toggle & Sort Selector --}}
            <div class="flex flex-col md:flex-row items-stretch md:items-center justify-between gap-4 pt-4 border-t border-border-subtle">
                
                {{-- Search Input --}}
                <form action="{{ route('products.index') }}" method="GET" class="flex items-center w-full md:w-80 border border-border-subtle bg-[#F9F9F9] focus-within:border-primary-dark transition-colors">
                    @if($selectedCategory)
                        <input type="hidden" name="category" value="{{ $selectedCategory->slug }}">
                    @endif
                    @if($sort)
                        <input type="hidden" name="sort" value="{{ $sort }}">
                    @endif
                    @if($inStockOnly)
                        <input type="hidden" name="in_stock" value="1">
                    @endif

                    <input type="text"
                           name="q"
                           value="{{ $searchKeyword }}"
                           placeholder="Tìm tên sản phẩm, mã SKU..."
                           class="w-full bg-transparent px-3.5 py-2 text-xs text-primary-dark placeholder-muted-text outline-none">
                    
                    <button type="submit" class="px-3 text-muted-text hover:text-primary-dark transition-colors" aria-label="Tìm kiếm">
                        <x-icons.search class="w-4 h-4" stroke="1.75" />
                    </button>
                </form>

                {{-- In-stock Toggle & Sorter --}}
                <div class="flex flex-wrap items-center justify-between md:justify-end gap-4">
                    
                    {{-- In-stock checkbox --}}
                    <label class="flex items-center gap-2 cursor-pointer select-none text-xs text-primary-dark">
                        <input type="checkbox"
                               class="rounded-none border-[#D1D5DB] text-primary-dark focus:ring-0 cursor-pointer"
                               {{ $inStockOnly ? 'checked' : '' }}
                               onchange="window.location.href = '{{ route('products.index', array_filter(['category' => request('category'), 'sort' => $sort, 'q' => $searchKeyword, 'in_stock' => $inStockOnly ? null : 1])) }}'">
                        <span>Chỉ sản phẩm còn hàng</span>
                    </label>

                    {{-- Sort Selector --}}
                    <div class="flex items-center gap-2">
                        <label for="sort-select" class="text-[10px] tracking-[0.15em] uppercase text-muted-text">Sắp Xếp</label>
                        <select id="sort-select"
                                class="text-xs border border-border-subtle bg-white px-3 py-2 outline-none focus:border-primary-dark transition-colors cursor-pointer"
                                onchange="window.location.href = this.value">
                            <option value="{{ route('products.index', array_filter(['category' => request('category'), 'q' => $searchKeyword, 'in_stock' => $inStockOnly ? 1 : null, 'sort' => 'newest'])) }}"
                                    {{ $sort === 'newest' ? 'selected' : '' }}>
                                Mới Nhất
                            </option>
                            <option value="{{ route('products.index', array_filter(['category' => request('category'), 'q' => $searchKeyword, 'in_stock' => $inStockOnly ? 1 : null, 'sort' => 'featured'])) }}"
                                    {{ $sort === 'featured' ? 'selected' : '' }}>
                                Sản Phẩm Nổi Bật
                            </option>
                            <option value="{{ route('products.index', array_filter(['category' => request('category'), 'q' => $searchKeyword, 'in_stock' => $inStockOnly ? 1 : null, 'sort' => 'price_asc'])) }}"
                                    {{ $sort === 'price_asc' ? 'selected' : '' }}>
                                Giá: Thấp Đến Cao
                            </option>
                            <option value="{{ route('products.index', array_filter(['category' => request('category'), 'q' => $searchKeyword, 'in_stock' => $inStockOnly ? 1 : null, 'sort' => 'price_desc'])) }}"
                                    {{ $sort === 'price_desc' ? 'selected' : '' }}>
                                Giá: Cao Đến Thấp
                            </option>
                            <option value="{{ route('products.index', array_filter(['category' => request('category'), 'q' => $searchKeyword, 'in_stock' => $inStockOnly ? 1 : null, 'sort' => 'name_asc'])) }}"
                                    {{ $sort === 'name_asc' ? 'selected' : '' }}>
                                Tên: A — Z
                            </option>
                        </select>
                    </div>

                </div>

            </div>

            {{-- Active Filter Tags Row (if any filter active) --}}
            @if($activeFiltersCount > 0)
                <div class="flex items-center flex-wrap gap-2 pt-2 text-xs">
                    <span class="text-muted-text font-light">Bộ lọc đang chọn:</span>
                    
                    @if($selectedCategory)
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-surface-bg text-primary-dark border border-border-subtle">
                            Danh mục: <strong>{{ $selectedCategory->name }}</strong>
                            <a href="{{ route('products.index', array_filter(['sort' => $sort, 'q' => $searchKeyword, 'in_stock' => $inStockOnly ? 1 : null])) }}" class="text-muted-text hover:text-badge-hot">×</a>
                        </span>
                    @endif

                    @if($searchKeyword)
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-surface-bg text-primary-dark border border-border-subtle">
                            Từ khóa: <strong>"{{ $searchKeyword }}"</strong>
                            <a href="{{ route('products.index', array_filter(['category' => request('category'), 'sort' => $sort, 'in_stock' => $inStockOnly ? 1 : null])) }}" class="text-muted-text hover:text-badge-hot">×</a>
                        </span>
                    @endif

                    @if($inStockOnly)
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-surface-bg text-primary-dark border border-border-subtle">
                            <strong>Chỉ còn hàng</strong>
                            <a href="{{ route('products.index', array_filter(['category' => request('category'), 'sort' => $sort, 'q' => $searchKeyword])) }}" class="text-muted-text hover:text-badge-hot">×</a>
                        </span>
                    @endif

                    <a href="{{ route('products.index') }}" class="ml-2 text-xs text-badge-hot hover:underline font-medium">
                        Xóa tất cả bộ lọc
                    </a>
                </div>
            @endif

        </div>

        {{-- ── Product Grid ── --}}
        @if($products->isEmpty())
            <div class="py-24 text-center bg-[#F9F9F9] border border-border-subtle p-8" role="status">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-12 h-12 mx-auto text-muted-text mb-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                </svg>
                <h3 class="text-base font-medium text-primary-dark mb-2">Không tìm thấy sản phẩm nào.</h3>
                <p class="text-xs text-muted-text max-w-md mx-auto mb-6">
                    Không có sản phẩm nào phù hợp với điều kiện tìm kiếm của bạn. Hãy thử thay đổi danh mục hoặc bỏ các bộ lọc đang áp dụng.
                </p>
                <a href="{{ route('products.index') }}" class="inline-block px-6 py-2.5 text-xs font-semibold uppercase tracking-wider bg-primary-dark text-white hover:bg-black transition-colors">
                    Xem tất cả sản phẩm
                </a>
            </div>
        @else
            <div class="product-grid">
                @foreach($products as $product)
                    <x-product-card :product="$product" />
                @endforeach
            </div>

            {{-- ── Pagination ── --}}
            @if($products->hasPages())
                <div class="mt-14 flex justify-center">
                    {{ $products->links() }}
                </div>
            @endif
        @endif

    </div>
</div>

@endsection
