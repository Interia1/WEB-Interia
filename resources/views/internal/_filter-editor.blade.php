<form method="post" action="{{ route('internal.catalog.parameters.update', $parameter) }}" class="admin-filter-editor px-3 pb-3">
    <h2 class="admin-divider-title h6"><span>Filter: <span class="admin-divider-name">{{ $parameter->name }}</span></span></h2>
    @csrf @method('PUT')
    <input type="hidden" name="_category" value="{{ $parameter->catalog_category_id }}">
    @include('internal.parameter-definition', ['fieldPrefix' => 'parameter-'.$parameter->id])
</form>
