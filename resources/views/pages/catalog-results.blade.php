@if ($products->isNotEmpty())
    <div class="shop-product-table">
    <div class="shop-product-head" aria-hidden="true">
        <span>Produkt</span>
        <span class="shop-product-head-info"><span>Názov</span><span>Kód tovaru</span></span>
        <span class="shop-product-head-carts">Košíky</span>
        <span>Dostupnosť</span><span>Cena</span>
    </div>
    <ul class="shop-product-list" aria-label="Produkty">
        @foreach ($products as $product)
            @php
                $returnTo = route('eshop.catalog.index', request()->query(), false).'#catalog-product-'.$product->id;
                $productUrl = route('eshop.product.show', ['product' => $product->slug, 'return_to' => $returnTo], false);
                $productNameLines = \App\Support\ProductNameLines::split($product->name);
                $groups = $product->visibleFileGroups();
                $photos = $product->image_path ? [['url' => asset($product->image_path), 'pdf' => false]] : [];
                foreach ($groups['gallery']['files'] ?? [] as $id => $photo) {
                    $photos[] = ['url' => $photo['url'] ?? route('eshop.product.file', [$product, 'gallery', $id], false), 'pdf' => str_ends_with(strtolower($photo['name']), '.pdf')];
                }
                unset($groups['gallery']);
                $surcharge = $product->parameterValues->first(fn ($value) => $value->parameter?->name === 'S príplatkom');
                $surchargeWithoutVat = $product->parameterValues->first(fn ($value) => $value->parameter?->name === 'Príplatok bez DPH');
                $surchargeWithVat = $product->parameterValues->first(fn ($value) => $value->parameter?->name === 'Príplatok s DPH');
                $surchargeAmounts = [];
                if ($surchargeWithoutVat) {
                    $surchargeAmounts[] = number_format((float) $surchargeWithoutVat->value, 2, ',', ' ').' '.($surchargeWithoutVat->parameter->unit ?: $product->currency).' bez DPH';
                }
                if ($surchargeWithVat) {
                    $surchargeAmounts[] = number_format((float) $surchargeWithVat->value, 2, ',', ' ').' '.($surchargeWithVat->parameter->unit ?: $product->currency).' s DPH';
                }
            @endphp
            <li class="shop-product-row" id="catalog-product-{{ $product->id }}">
                @auth
                    @php $isFavorite = in_array($product->id, $favoriteProductIds, true); @endphp
                    <form class="shop-product-favorite-form" method="post" action="{{ route('eshop.favorites.update', $product, false) }}">
                        @csrf
                        <input type="hidden" name="favorite" value="{{ $isFavorite ? 0 : 1 }}">
                        <button class="shop-product-favorite{{ $isFavorite ? ' is-favorite' : '' }}" type="submit" aria-pressed="{{ $isFavorite ? 'true' : 'false' }}" aria-label="{{ $isFavorite ? 'Odstrániť z obľúbených' : 'Pridať do obľúbených' }}: {{ $product->name }}" title="{{ $isFavorite ? 'Odstrániť z obľúbených' : 'Pridať do obľúbených' }}"><i class="bi {{ $isFavorite ? 'bi-star-fill' : 'bi-star' }}" aria-hidden="true"></i></button>
                    </form>
                @else
                    <a class="shop-product-favorite" href="{{ route('login', [], false) }}" aria-label="Prihláste sa pre pridanie do obľúbených: {{ $product->name }}" title="Prihláste sa pre obľúbené"><i class="bi bi-star" aria-hidden="true"></i></a>
                @endauth
                @if ($photos)
                    <a class="shop-product-image" data-product-image href="{{ $photos[0]['url'] }}" data-photos="{{ json_encode($photos, JSON_THROW_ON_ERROR) }}" aria-label="Otvoriť galériu: {{ $product->name }}">
                        @if ($photos[0]['pdf'])
                            <i class="bi bi-file-earmark-pdf" aria-hidden="true"></i>
                        @else
                            <img src="{{ $photos[0]['url'] }}" alt="" width="48" height="48" loading="lazy">
                        @endif
                    </a>
                @else
                    <div class="shop-product-image">
                        <i class="bi bi-box-seam" aria-hidden="true"></i>
                    </div>
                @endif
                <div class="shop-product-info">
                    <h2 class="shop-product-name"><a data-product-link href="{{ $productUrl }}" aria-label="{{ $product->name }}">@foreach ($productNameLines as $line)@if (! $loop->first)<br aria-hidden="true">@endif{{ $line }}@endforeach</a></h2>
                    <span class="shop-product-meta shop-product-code"><span class="shop-product-code-value" title="{{ $product->sku ?: 'neuvedený' }}">{{ $product->sku ?: 'neuvedený' }}</span></span>
                </div>
                <div class="shop-product-details">
                    <div class="shop-product-actions">
                        @if ($product->surcharge_net !== null || $surcharge || $surchargeAmounts)
                            @php
                                $label = $product->surcharge_net !== null ? $product->surcharge_name : ($surcharge ? 'S príplatkom: '.$surcharge->value : null);
                                $amounts = $product->surcharge_net !== null
                                    ? number_format((float) $product->surcharge_net, 2, ',', ' ').' '.$product->currency.' bez DPH / '.number_format($product->surchargeWithVat(), 2, ',', ' ').' '.$product->currency.' s DPH'
                                    : implode(' / ', $surchargeAmounts);
                            @endphp
                            <strong class="shop-product-surcharge">
                                <span class="shop-surcharge-line" data-surcharge-tooltip tabindex="0" title="{{ $label }}{{ $label !== null && $amounts !== '' ? ': ' : '' }}{{ $amounts }}">
                                    @if ($label !== null)<span class="shop-surcharge-name">{{ $label }}{{ $amounts !== '' ? ':' : '' }}</span>@endif
                                    @if ($amounts !== '')<span class="shop-surcharge-price">{{ $amounts }}</span>@endif
                                </span>
                            </strong>
                        @endif
                        <div class="shop-product-controls">
                                <form class="shop-product-cart-form" method="post" action="{{ route('eshop.cart.add', $product, false) }}">
                                    @csrf
                                    <input name="quantity" type="hidden" value="{{ $product->minimum_order_quantity }}">
                                    <div class="shop-cart-picker" data-cart-picker>
                                        @php $defaultQuantity = $defaultCartQuantities[$product->id] ?? 0; @endphp
                                        <div class="shop-product-notice" data-cart-notice role="status" aria-live="polite" @if (! (request()->routeIs('eshop.catalog.index', 'eshop.favorites') && session('status_product_id') == $product->id && session('status'))) hidden @endif>{{ request()->routeIs('eshop.catalog.index', 'eshop.favorites') && session('status_product_id') == $product->id ? session('status') : '' }}</div>
                                        <div class="shop-cart-primary-group">
                                            <div class="btn btn-primary shop-cart-primary-actions">
                                                @include('pages.cart-quantity-controls', ['cartName' => $defaultCartName, 'cartKey' => 'default', 'quantity' => $defaultQuantity, 'adjustUrl' => route('eshop.cart.adjust', $product, false)])
                                                <button class="shop-cart-primary" type="submit" aria-label="Pridať do predvoleného košíka {{ $defaultCartName }}: {{ $product->name }}. V košíku: {{ $defaultQuantity }} {{ $product->sales_unit }}. Pridať {{ $product->minimum_order_quantity }} {{ $product->sales_unit }}." title="Pridať {{ $product->minimum_order_quantity }} {{ $product->sales_unit }} do košíka {{ $defaultCartName }}"><span class="shop-cart-primary-name">{{ $buttonCartName }}</span></button>
                                            </div>
                                        </div>
                                        @auth
                                        <details class="shop-cart-choices" data-cart-choices>
                                            <summary class="btn btn-primary shop-cart-expand" aria-label="Vybrať košík pre produkt {{ $product->name }}"><i class="bi bi-chevron-down" aria-hidden="true"></i></summary>
                                            <div class="shop-cart-options">
                                                <span class="shop-cart-options-title">Pridať do košíka:</span>
                                                @foreach ($shoppingCarts->where('is_default', false) as $cart)
                                                    @php $cartQuantity = $cartProductQuantities[$cart->id][$product->id] ?? 0; @endphp
                                                    <div class="shop-cart-option">
                                                        @include('pages.cart-quantity-controls', ['cartName' => $cart->name, 'cartKey' => $cart->id, 'quantity' => $cartQuantity, 'adjustUrl' => route('eshop.cart.adjust', ['product' => $product, 'cart_id' => $cart->id], false)])
                                                        <button type="submit" name="cart_id" value="{{ $cart->id }}" class="shop-cart-option-add" aria-label="Pridať {{ $product->name }} do košíka {{ $cart->name }}. V košíku: {{ $cartQuantity }} {{ $product->sales_unit }}. Pridať {{ $product->minimum_order_quantity }} {{ $product->sales_unit }}." title="Pridať {{ $product->minimum_order_quantity }} {{ $product->sales_unit }} do košíka {{ $cart->name }}"><span class="shop-cart-option-name"><span>{{ $cart->name }}</span><span class="shop-cart-option-width" aria-hidden="true">{{ $cart->name }}</span></span></button>
                                                    </div>
                                                @endforeach
                                                <a href="{{ route('eshop.carts.index', [], false) }}">Spravovať košíky</a>
                                            </div>
                                        </details>
                                        @endauth
                                    </div>
                                </form>
                        </div>
                    </div>
                    <span class="shop-product-availability {{ $product->availability === 'Skladom' ? 'shop-in-stock' : '' }}">{{ $product->availability }}</span>
                    <div class="shop-product-pricing">
                        <div class="shop-product-price">
                            <strong>{{ number_format((float) $product->price, 2, ',', ' ') }} {{ $product->currency }}</strong> <span class="shop-product-meta">bez DPH</span>
                        </div>
                        <div class="shop-product-price shop-price-gross">
                            <strong>{{ number_format($product->priceWithVat(), 2, ',', ' ') }} {{ $product->currency }}</strong>
                            <span class="shop-product-meta">s DPH</span>
                        </div>
                        @can('view-partner-prices')
                        <div class="shop-partner-pricing">
                            <div class="shop-product-meta shop-partner-price-label">
                                <span>Cena pre partnera:</span>
                                @php $discountPercent = $product->previewPartnerDiscountPercent(); @endphp
                                @if ($discountPercent !== null)
                                    <span>Zľava: {{ rtrim(rtrim(number_format($discountPercent, 2, ',', ''), '0'), ',') }} %</span>
                                @endif
                            </div>
                            <div class="shop-product-price"><strong>{{ number_format($product->previewPartnerPrice(), 2, ',', ' ') }} {{ $product->currency }}</strong> <span class="shop-product-meta">bez DPH</span></div>
                            <div class="shop-product-price shop-price-gross">
                                <strong>{{ number_format($product->previewPartnerPriceWithVat(), 2, ',', ' ') }} {{ $product->currency }}</strong> <span class="shop-product-meta">s DPH</span>
                            </div>
                        </div>
                        @endcan
                    </div>
                </div>
                <div class="shop-product-detail">
                    <a class="btn btn-sm btn-outline-primary" data-product-link href="{{ $productUrl }}" aria-label="Detail: {{ $product->name }}" title="Zobraziť detail">Detail</a>
                    @if ($groups)
                        <details class="shop-product-files">
                            <summary aria-label="Súbory: {{ $product->name }}">
                                <svg viewBox="0 0 16 16" aria-hidden="true"><path d="M2 5l6 6 6-6" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            </summary>
                            <div class="shop-product-files-panel">
                                @foreach ($groups as $key => $group)
                                    <details name="product-files-{{ $product->id }}">
                                        <summary>{{ \App\Models\Product::FILE_GROUPS[$key] }}</summary>
                                        <ul>
                                            @foreach ($group['files'] as $id => $file)
                                                <li><a href="{{ $file['url'] ?? route('eshop.product.file', [$product, $key, $id], false) }}" target="_blank" rel="noopener noreferrer"
                                                    @if (preg_match('/\.pdf$/i', $file['name'])) data-file-pdf
                                                    @elseif (preg_match('/\.(?:png|jpe?g|webp|gif|avif|bmp|svg)$/i', $file['name'])) data-file-image
                                                    @else data-file-other
                                                    @endif>{{ $file['name'] }}</a></li>
                                            @endforeach
                                        </ul>
                                    </details>
                                @endforeach
                            </div>
                        </details>
                    @else
                        <span class="shop-product-files-empty" role="img" aria-label="Bez príloh" title="Bez príloh"><i class="bi bi-chevron-right" aria-hidden="true"></i></span>
                    @endif
                </div>
            </li>
        @endforeach
    </ul>
    </div>
@else
    <div class="shop-catalog-empty">
        <i class="bi bi-search" aria-hidden="true"></i>
        <div>
            <h2 class="h6 mb-1">Nenašli sa žiadne produkty</h2>
            <a data-catalog-link href="{{ route('eshop.catalog.index', ['category' => $activeCategory ?? ''], false) }}">Zrušiť filtre</a>
        </div>
    </div>
@endif
@if ($products instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator)
    <nav class="shop-pagination" aria-label="Stránky produktov">
        <span class="small text-secondary">{{ $products->firstItem() ?? 0 }}–{{ $products->lastItem() ?? 0 }} z {{ $products->total() }}</span>
        @if ($products->previousPageUrl())
            <a class="btn btn-outline-secondary shop-icon-button" data-catalog-link href="{{ $products->previousPageUrl() }}" aria-label="Predchádzajúca stránka" title="Predchádzajúca stránka"><i class="bi bi-chevron-left" aria-hidden="true"></i></a>
        @endif
        <span class="small">{{ $products->currentPage() }} / {{ $products->lastPage() }}</span>
        @if ($products->nextPageUrl())
            <a class="btn btn-outline-secondary shop-icon-button" data-catalog-link href="{{ $products->nextPageUrl() }}" aria-label="Nasledujúca stránka" title="Nasledujúca stránka"><i class="bi bi-chevron-right" aria-hidden="true"></i></a>
        @endif
    </nav>
@endif