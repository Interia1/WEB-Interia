@if ($errors->any())
    <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
@endif

<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label" for="name">Meno</label>
        <input class="form-control" id="name" name="name" value="{{ old('name', $user->name) }}" required>
    </div>
    <div class="col-md-6">
        <label class="form-label" for="email">E-mail</label>
        <input class="form-control" id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required>
    </div>
    <div class="col-md-6">
        <label class="form-label" for="role">Rola</label>
        <select class="form-select" id="role" name="role" @disabled($user->exists && auth()->user()->is($user)) required>
            @foreach ($roles as $role)
                <option value="{{ $role->value }}" @selected(old('role', $user->role?->value) === $role->value)>{{ $role->label() }}</option>
            @endforeach
        </select>
        @if ($user->exists && auth()->user()->is($user))
            <input type="hidden" name="role" value="{{ $user->role->value }}">
            <div class="form-text">Vlastnú rolu nie je možné zmeniť.</div>
        @endif
    </div>
    <div class="col-md-6">
        <label class="form-label" for="password">{{ $user->exists ? 'Nové heslo (voliteľné)' : 'Dočasné heslo' }}</label>
        <input class="form-control" id="password" name="password" type="password" autocomplete="new-password" @required(! $user->exists)>
    </div>
    <div class="col-md-6 ms-md-auto">
        <label class="form-label" for="password_confirmation">Potvrdenie hesla</label>
        <input class="form-control" id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" @required(! $user->exists)>
    </div>
</div>
<fieldset class="mt-4">
    <legend class="h5">Sprostredkovanie obchodu</legend>
    <div class="form-check">
        <input type="hidden" name="is_intermediary" value="0">
        <input class="form-check-input" type="checkbox" id="is_intermediary" name="is_intermediary" value="1" @checked(old('is_intermediary', $user->is_intermediary))>
        <label class="form-check-label" for="is_intermediary">Povoliť sprostredkovanie zákazníkovi alebo partnerovi</label>
    </div>
    <label class="form-label mt-2" for="intermediary_terms">Podmienky spolupráce</label>
    <textarea class="form-control" id="intermediary_terms" name="intermediary_terms" maxlength="4000">{{ old('intermediary_terms', $user->intermediary_terms) }}</textarea>
    <label class="form-label mt-2" for="intermediary_reward">Dohodnutá forma a výška odmeny</label>
    <textarea class="form-control" id="intermediary_reward" name="intermediary_reward" maxlength="4000">{{ old('intermediary_reward', $user->intermediary_reward) }}</textarea>
    <div class="form-check mt-2">
        <input type="hidden" name="allows_cutting_configurator" value="0">
        <input class="form-check-input" type="checkbox" id="allows_cutting_configurator" name="allows_cutting_configurator" value="1" @checked(old('allows_cutting_configurator', $user->allows_cutting_configurator))>
        <label class="form-check-label" for="allows_cutting_configurator">Evidovať povolenie používať vložený konfigurátor porezu</label>
    </div>
    <p class="form-text">Sprostredkovanie nemení nákupné ceny. Odmena ani objednávka porezu sa tu automaticky nespracúva.</p>
</fieldset>
<div class="d-flex flex-wrap gap-2 mt-4">
    <button class="btn btn-primary" type="submit">Uložiť používateľa</button>
    <a class="btn btn-outline-secondary" href="{{ route('internal.users.index') }}">Zrušiť</a>
</div>