@php
    $input = fn ($key, $default) => old('_editor') === $fieldPrefix ? old($key, $default) : $default;
    $currentType = $input('type', $parameter->type);
    $currentOptions = $input('options_text', implode("\n", $parameter->options ?? []));
    $currentFilterable = old('_editor') === $fieldPrefix ? old('filterable', false) : $parameter->filterable;
    $currentRange = old('_editor') === $fieldPrefix ? old('range_filterable', false) : $parameter->range_filterable !== false;
@endphp
<input type="hidden" name="_editor" value="{{ $fieldPrefix }}">
@if ($errors->any() && old('_editor') === $fieldPrefix)
    <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
@endif
<div class="row g-2 align-items-end">
    <div class="col-md-3 admin-help-field">
        <div class="admin-parameter-name-heading">
            <label class="form-label" for="{{ $fieldPrefix }}-name">Názov</label>
            <span class="admin-check-help"><label><input class="form-check-input" name="required" type="checkbox" value="1" @checked(old('_editor') === $fieldPrefix ? old('required', false) : $parameter->required)> Povinný údaj</label>@include('internal._field-help', ['helpId' => $fieldPrefix.'-required', 'helpLabel' => 'Povinný údaj', 'helpText' => 'Pri ukladaní produktu v tejto kategórii musí správca vyplniť hodnotu parametra. Zákazník nemusí filter použiť.'])</span>
        </div>
        @include('internal._field-help', ['helpId' => $fieldPrefix.'-name', 'helpLabel' => 'Názov filtra', 'helpText' => 'Názov parametra, napríklad Farba alebo Šírka. Zákazník ho uvidí pri filtri.'])
        <input class="form-control" id="{{ $fieldPrefix }}-name" name="name" value="{{ $input('name', $parameter->name) }}" maxlength="100" required>
    </div>
    <div class="col-md-3 admin-help-field"><label class="form-label" for="{{ $fieldPrefix }}-type">Typ</label>@include('internal._field-help', ['helpId' => $fieldPrefix.'-type', 'helpLabel' => 'Typ filtra', 'helpText' => 'Určuje hodnotu produktu: výber zo zadaného zoznamu, číslo alebo áno/nie.'])<select class="form-select" id="{{ $fieldPrefix }}-type" name="type">
        @foreach (['select' => 'Výber zo zoznamu', 'number' => 'Číslo', 'boolean' => 'Áno / nie'] as $value => $label)
            <option value="{{ $value }}" @selected($input('type', $parameter->type) === $value)>{{ $label }}</option>
        @endforeach
    </select></div>
    <div class="col-md-2 admin-help-field"><label class="form-label" for="{{ $fieldPrefix }}-unit">Jednotka</label>@include('internal._field-help', ['helpId' => $fieldPrefix.'-unit', 'helpLabel' => 'Jednotka', 'helpText' => 'Voliteľná jednotka číselného parametra, napríklad cm alebo EUR.'])<input class="form-control" id="{{ $fieldPrefix }}-unit" name="unit" value="{{ $input('unit', $parameter->unit) }}" maxlength="20"></div>
    <div class="col-md-2 admin-help-field"><label class="form-label" for="{{ $fieldPrefix }}-position">Poradie</label>@include('internal._field-help', ['helpId' => $fieldPrefix.'-position', 'helpLabel' => 'Poradie', 'helpText' => 'Určuje poradie filtrov v kategórii. Menšie číslo sa zobrazí skôr.'])<input class="form-control" id="{{ $fieldPrefix }}-position" name="position" type="number" min="0" max="65535" value="{{ $input('position', $parameter->position ?? 0) }}" required></div>
    <div class="col-md-2"><button class="btn btn-primary" type="submit" title="Uložiť parameter"><i class="bi bi-check-lg" aria-hidden="true"></i> Uložiť</button></div>
    <div class="col-md-6 admin-help-field"><label class="form-label" for="{{ $fieldPrefix }}-options">Možnosti (jedna na riadok)</label>@include('internal._field-help', ['helpId' => $fieldPrefix.'-options', 'helpLabel' => 'Možnosti filtra', 'helpText' => 'Pri type Výber zo zoznamu napíšte každú možnosť na samostatný riadok, napríklad Biela a Čierna. Pre číslo a áno/nie sa toto pole nepoužíva.'])<textarea class="form-control" id="{{ $fieldPrefix }}-options" name="options_text" rows="2">{{ $currentOptions }}</textarea></div>
    <div class="col-md-6 d-flex gap-3 flex-wrap py-2">
        <span class="admin-check-help"><label><input class="form-check-input" name="filterable" type="checkbox" value="1" @checked($currentFilterable)> Zobraziť filter</label>@include('internal._field-help', ['helpId' => $fieldPrefix.'-filterable', 'helpLabel' => 'Zobraziť filter', 'helpText' => 'Zapne filter pre zákazníkov v katalógu. Parameter zostáva pri produkte aj po vypnutí.'])</span>
        <span class="admin-check-help" data-range-filter-option><label><input class="form-check-input" name="range_filterable" type="checkbox" value="1" @checked($currentRange)> Zobraziť rozsah od–do</label>@include('internal._field-help', ['helpId' => $fieldPrefix.'-range', 'helpLabel' => 'Rozsah od–do', 'helpText' => 'Pri číselnom parametri umožní zákazníkovi zadať dolnú a hornú hranicu. Bez rozsahu sa číselný filter momentálne nezobrazí.'])</span>
    </div>
    <div class="col-12">
        <div data-save-status role="status" aria-live="polite"></div>
        <p class="alert alert-warning mb-0 py-2" data-filter-warning="number" role="status" @if (!($currentFilterable && $currentType === 'number' && ! $currentRange)) hidden @endif>Pri tomto nastavení sa filter v katalógu nezobrazí: číselný filter nemá možnosti výberu a rozsah od–do nie je zapnutý. Ak chcete filter zobraziť, zaškrtnite „Zobraziť rozsah od–do“ a uložte ho.</p>
        <p class="alert alert-warning mb-0 py-2" data-filter-warning="select" role="status" @if (!($currentFilterable && $currentType === 'select' && trim($currentOptions) === '')) hidden @endif>Filter nemá žiadne možnosti. Zadajte aspoň jednu možnosť, inak ho nemožno uložiť ani zobraziť v katalógu.</p>
    </div>
</div>