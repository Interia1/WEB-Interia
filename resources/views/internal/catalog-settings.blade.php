@extends('layouts.app')

@section('title', 'Kategórie a filtre | WEB-Interia')

@section('content')
<section class="py-3" data-catalog-settings><div class="container">
    <h1 class="h3">Kategórie a filtre</h1>
    @include('internal._navigation')
    @if ($errors->any() && ! old('_editor'))
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif
    <form method="post" action="{{ route('internal.catalog.store') }}" class="row g-2 align-items-end mb-4">
        @csrf
        <div class="col-sm-5 admin-help-field"><label for="category-name" class="form-label">Nová kategória</label>@include('internal._field-help', ['helpId' => 'category-name', 'helpLabel' => 'Nová kategória', 'helpText' => 'Názov kategórie, ktorý uvidia zákazníci aj správcovia.'])<input id="category-name" name="name" class="form-control" required maxlength="100"></div>
        <div class="col-sm-5 admin-help-field"><label for="category-slug" class="form-label">Kód kategórie</label>@include('internal._field-help', ['helpId' => 'category-slug', 'helpLabel' => 'Kód kategórie', 'helpText' => 'Jedinečný kód kategórie bez medzier, napríklad dvere. Používa sa aj pri zaradení produktu.'])<input id="category-slug" name="slug" class="form-control" required pattern="[A-Za-z0-9_-]+" maxlength="100"></div>
        <div class="col-sm-2"><button class="btn btn-primary" type="submit"><i class="bi bi-plus-lg" aria-hidden="true"></i> Pridať</button></div>
    </form>
    @foreach ($categories as $category)
        <details class="admin-catalog-category py-3" id="category-{{ $category->id }}" @if(old('_category', request('category')) == $category->id) open @endif>
            <summary class="admin-divider-title fw-semibold"><span>Kategória: <span class="admin-divider-name">{{ $category->name }}</span> <span class="small text-secondary" data-filter-count>({{ $category->parameters->count() }})</span></span></summary>
            <details class="my-3" id="new-parameter-{{ $category->id }}" @if(old('_editor') === 'new-'.$category->id) open @endif>
                <summary class="btn btn-outline-primary btn-sm"><i class="bi bi-plus-lg" aria-hidden="true"></i> Pridať filter</summary>
                <form method="post" action="{{ route('internal.catalog.parameters.store', $category) }}" class="admin-filter-editor p-3">
                    @csrf
                    <input type="hidden" name="_category" value="{{ $category->id }}">
                    @include('internal.parameter-definition', ['parameter' => new \App\Models\CatalogParameter(['type' => 'select', 'filterable' => true, 'position' => $category->parameters->count()]), 'fieldPrefix' => 'new-'.$category->id])
                </form>
            </details>
            @foreach ($category->parameters as $parameter)
                @include('internal._filter-editor')
            @endforeach
        </details>
    @endforeach
</div></section>
@endsection

@push('scripts')
<script src="/js/catalog-settings.js?v={{ filemtime(public_path('js/catalog-settings.js')) }}" defer></script>
@endpush