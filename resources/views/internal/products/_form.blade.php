@if ($errors->any())
    <div class="alert alert-danger" role="alert">
        <strong>Produkt sa neuložil. Opravte nasledujúce údaje:</strong>
        <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif

<div class="row g-3">
    <div class="col-md-8 admin-help-field">
        <label class="form-label" for="name">Názov</label>
        @include('internal._field-help', ['helpId' => 'product-name', 'helpLabel' => 'Názov produktu', 'helpText' => 'Názov tovaru, ktorý uvidia zákazníci v katalógu a detaile produktu.'])
        <input class="form-control" id="name" name="name" value="{{ old('name', $product->name) }}" required>
    </div>
    <div class="col-md-4 admin-help-field">
        <label class="form-label" for="slug">Slug</label>
        @include('internal._field-help', ['helpId' => 'product-slug', 'helpLabel' => 'Slug', 'helpText' => 'Jedinečná časť adresy produktu bez medzier, napríklad biele-dvere. Zmena upraví adresu produktu.'])
        <input class="form-control" id="slug" name="slug" value="{{ old('slug', $product->slug) }}" pattern="[A-Za-z0-9_-]+" required>
    </div>
    <div class="col-md-6 admin-help-field">
        <label class="form-label" for="sku">Kód tovaru (max. 10 znakov)</label>
        @include('internal._field-help', ['helpId' => 'product-sku', 'helpLabel' => 'Kód tovaru', 'helpText' => 'Voliteľný jedinečný kód tovaru, najviac 10 znakov.'])
        <input class="form-control" id="sku" name="sku" maxlength="10" value="{{ old('sku', $product->sku) }}">
    </div>
    <div class="col-md-3 admin-help-field">
        <label class="form-label" for="sales_unit">Predajná jednotka</label>
        @include('internal._field-help', ['helpId' => 'product-sales-unit', 'helpLabel' => 'Predajná jednotka', 'helpText' => 'Jednotka objednávaného množstva, napríklad kusy alebo metre.'])
        <select class="form-select" id="sales_unit" name="sales_unit" required>
            @foreach (\App\Models\Product::SALES_UNITS as $unit)
                <option value="{{ $unit }}" @selected(old('sales_unit', $product->sales_unit ?? 'ks') === $unit)>{{ $unit }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-3 admin-help-field">
        <label class="form-label" for="minimum_order_quantity">Minimálne množstvo</label>
        @include('internal._field-help', ['helpId' => 'product-minimum', 'helpLabel' => 'Minimálne množstvo', 'helpText' => 'Najmenšie objednateľné množstvo. Musí byť násobkom dávkového množstva.'])
        <input class="form-control" id="minimum_order_quantity" name="minimum_order_quantity" type="number" min="1" max="100000" step="1" value="{{ old('minimum_order_quantity', $product->minimum_order_quantity ?? 1) }}" required>
    </div>
    <div class="col-md-3 admin-help-field">
        <label class="form-label" for="order_increment">Dávkové množstvo</label>
        @include('internal._field-help', ['helpId' => 'product-increment', 'helpLabel' => 'Dávkové množstvo', 'helpText' => 'Krok objednávky. Napríklad pri dávke 5 možno objednať 5, 10 alebo 15 jednotiek.'])
        <input class="form-control" id="order_increment" name="order_increment" type="number" min="1" max="100000" step="1" value="{{ old('order_increment', $product->order_increment ?? 1) }}" required>
    </div>
    <div class="col-md-6 admin-help-field">
        <label class="form-label" for="category">Kód kategórie</label>
        @include('internal._field-help', ['helpId' => 'product-category', 'helpLabel' => 'Kód kategórie', 'helpText' => 'Vyberte kód kategórie produktu. Podľa neho sa nižšie ponúknu jej parametre.'])
        <input class="form-control" id="category" name="category" list="product-categories" value="{{ old('category', $product->category) }}" pattern="[A-Za-z0-9_-]+" required>
        <datalist id="product-categories">
            @foreach ($parameterCategories as $parameterCategory)
                <option value="{{ $parameterCategory->slug }}">{{ $parameterCategory->name }}</option>
            @endforeach
        </datalist>
    </div>
    <div class="col-md-6 admin-help-field">
        <label class="form-label" for="category_label">Názov kategórie</label>
        @include('internal._field-help', ['helpId' => 'product-category-label', 'helpLabel' => 'Názov kategórie', 'helpText' => 'Názov zobrazovaný zákazníkom. Pri existujúcej kategórii sa prevezme jej názov.'])
        <input class="form-control" id="category_label" name="category_label" value="{{ old('category_label', $product->category_label) }}" required>
    </div>
    <div class="col-md-4 admin-help-field">
        <label class="form-label" for="price">Cena bez DPH</label>
        @include('internal._field-help', ['helpId' => 'product-price', 'helpLabel' => 'Cena bez DPH', 'helpText' => 'Základná cena za jednu predajnú jednotku bez dane.'])
        <input class="form-control" id="price" name="price" type="number" min="0" max="99999999.99" step="0.01" value="{{ old('price', $product->price) }}" required>
    </div>
    <div class="col-md-2 admin-help-field">
        <label class="form-label" for="currency">Mena</label>
        @include('internal._field-help', ['helpId' => 'product-currency', 'helpLabel' => 'Mena', 'helpText' => 'Trojpísmenový kód meny, napríklad EUR.'])
        <input class="form-control text-uppercase" id="currency" name="currency" maxlength="3" value="{{ old('currency', $product->currency ?: 'EUR') }}" required>
    </div>
    <fieldset class="col-12">
        <legend class="h6">Príplatok k produktu (voliteľné)</legend>
        <div class="row g-2">
            <div class="col-md-6">
                <label class="form-label" for="surcharge_name">Druh príplatku</label>
                <input class="form-control" id="surcharge_name" name="surcharge_name" maxlength="100" list="surcharge-types" placeholder="Napr. Dovozný príplatok" value="{{ old('surcharge_name', $product->surcharge_name) }}">
                <datalist id="surcharge-types" data-prices="{{ $surchargePrices->toJson() }}">
                    @foreach ($surchargeTypes as $type)
                        <option value="{{ $type }}"></option>
                    @endforeach
                </datalist>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="surcharge_net">Príplatok bez DPH (v mene produktu)</label>
                <input class="form-control" id="surcharge_net" name="surcharge_net" type="number" min="0.01" max="99999999.99" step="0.01" value="{{ old('surcharge_net', $product->surcharge_net) }}">
            </div>
        </div>
        <p class="form-text mb-0">Pri výbere druhu sa ponúkne posledná suma v mene produktu. Môžete ju prepísať. Suma s DPH ({{ \App\Models\Product::VAT_RATE_PERCENT }} %) sa vypočíta automaticky. Príplatok sa iba zobrazí nad košíkom, nepripočíta sa k cene.</p>
    </fieldset>
    <div class="col-md-6 admin-help-field">
        <label class="form-label" for="availability">Dostupnosť</label>
        @include('internal._field-help', ['helpId' => 'product-availability', 'helpLabel' => 'Dostupnosť', 'helpText' => 'Text pre zákazníka, napríklad Skladom alebo Na objednávku.'])
        <input class="form-control" id="availability" name="availability" value="{{ old('availability', $product->availability ?: 'Skladom') }}" required>
    </div>
    <div class="col-12 admin-help-field">
        <label class="form-label" for="short_description">Krátky popis</label>
        @include('internal._field-help', ['helpId' => 'product-short-description', 'helpLabel' => 'Krátky popis', 'helpText' => 'Stručné predstavenie produktu, najviac 255 znakov.'])
        <input class="form-control" id="short_description" name="short_description" maxlength="255" value="{{ old('short_description', $product->short_description) }}" required>
    </div>
    <div class="col-12 admin-help-field">
        <label class="form-label" for="description">Podrobný popis</label>
        @include('internal._field-help', ['helpId' => 'product-description', 'helpLabel' => 'Podrobný popis', 'helpText' => 'Podrobnejšie informácie o produkte pre zákazníka.'])
        <textarea class="form-control" id="description" name="description" rows="6" required>{{ old('description', $product->description) }}</textarea>
    </div>
    <div class="col-12 admin-help-field">
        <label class="form-label" for="image_path">Cesta k obrázku (voliteľné)</label>
        @include('internal._field-help', ['helpId' => 'product-image', 'helpLabel' => 'Cesta k obrázku', 'helpText' => 'Voliteľná cesta k existujúcemu obrázku, napríklad /images/produkt.jpg.'])
        <input class="form-control" id="image_path" name="image_path" value="{{ old('image_path', $product->image_path) }}" placeholder="/images/produkt.jpg">
    </div>
    <div class="col-12">
        <div class="form-check">
            <input class="form-check-input" id="is_featured" name="is_featured" type="checkbox" value="1" @checked(old('is_featured', $product->is_featured))>
            <span class="admin-check-help"><label class="form-check-label" for="is_featured">Odporúčaný produkt</label>@include('internal._field-help', ['helpId' => 'product-featured', 'helpLabel' => 'Odporúčaný produkt', 'helpText' => 'Označí produkt ako odporúčaný a môže ho uprednostniť v katalógu.'])</span>
        </div>
    </div>
</div>

@include('internal.products.parameters')

<fieldset class="mt-4">
    <legend class="h5">Súbory v katalógu</legend>
    <p>Pre každú skupinu môžete nahrať súbory alebo pridať odkazy. Vypnutím zobrazenia sa súbory neodstránia.</p>
    @foreach (\App\Models\Product::FILE_GROUPS as $key => $label)
        @php $group = $product->file_groups[$key] ?? []; @endphp
        <details class="border rounded p-2 mb-2">
            <summary>{{ $label }} ({{ count($group['files'] ?? []) }})</summary>
            <input type="hidden" name="attachments[{{ $key }}][visible]" value="0">
            <label class="my-2"><input type="checkbox" name="attachments[{{ $key }}][visible]" value="1" @checked(old("attachments.$key.visible", $group['visible'] ?? false))> Zobraziť v katalógu</label>
            @foreach ($group['files'] ?? [] as $id => $file)
                <label class="d-block"><input type="checkbox" name="attachments[{{ $key }}][remove][]" value="{{ $id }}" @checked(in_array($id, old("attachments.$key.remove", []), true))> Odstrániť: {{ $file['name'] }}</label>
            @endforeach
            <label class="form-label mt-2" for="uploads-{{ $key }}">Nahrať súbory</label>
            <input class="form-control" id="uploads-{{ $key }}" type="file" name="attachments[{{ $key }}][uploads][]" multiple accept="{{ $key === 'gallery' ? '.pdf,.png,.jpg,.jpeg,.webp' : '.pdf,.png,.jpg,.jpeg,.webp,.step,.stp,.stl,.obj,.ifc,.dwg,.dxf,.glb,.gltf,.zip' }}">
            <label class="form-label mt-2" for="links-{{ $key }}">Pridať odkazy (jedna adresa HTTP alebo HTTPS na riadok)</label>
            <textarea class="form-control" id="links-{{ $key }}" name="attachments[{{ $key }}][links]" rows="2">{{ old("attachments.$key.links") }}</textarea>
        </details>
    @endforeach
</fieldset>

<div class="d-flex flex-wrap gap-2 mt-4">
    <button class="btn btn-primary" type="submit">Uložiť produkt</button>
    <a class="btn btn-outline-secondary" href="{{ route('internal.products.index') }}">Zrušiť</a>
</div>