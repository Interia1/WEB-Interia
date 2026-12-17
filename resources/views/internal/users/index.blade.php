@extends('layouts.app')

@section('title', 'Používatelia | WEB-Interia')

@section('content')
<section class="internal-shell py-5"><div class="container">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <h1 class="h2 mb-0">Používatelia</h1>
        <a class="btn btn-primary" href="{{ route('internal.users.create') }}">Pridať používateľa</a>
    </div>
    @include('internal._navigation')
    <details class="internal-panel mb-3">
        <summary class="fw-semibold">Ako funguje prihlásenie a čo znamenajú jednotlivé roly?</summary>
        <p class="mt-3">Všetci sa prihlasujú na rovnakej stránke e-mailom a heslom. Pri prihlásení si rolu nevyberajú. Po bežnej registrácii má účet rolu Zákazník. Rolu iného používateľa môže administrátor zmeniť v zozname nižšie cez <strong>Upraviť → Rola</strong>.</p>
        <dl>
            <dt>Hosť (bez prihlásenia)</dt>
            <dd>Vidí základné ceny a môže používať košík. Nemá účet, preto ho v zozname používateľov nenájdete.</dd>
            <dt>Zákazník</dt>
            <dd>Nakupuje za základné ceny. Po prihlásení môže spravovať svoje košíky a ukladať si obľúbené produkty.</dd>
            <dt>Partner</dt>
            <dd>Má rovnaké možnosti ako zákazník. Navyše vidí partnerské ceny a košík mu počíta sumu podľa nich. Nemá prístup do administrácie.</dd>
            <dt>Pracovník obsahu</dt>
            <dd>Má prístup do internej časti, kde spravuje produkty. Nemôže meniť používateľské účty ani ich roly.</dd>
            <dt>Administrátor</dt>
            <dd>Spravuje produkty, kategórie a ich parametre. V tejto časti vytvára účty a prideľuje im roly a oprávnenia.</dd>
        </dl>
        <p><strong>Sprostredkovateľ nie je samostatná prihlasovacia rola.</strong> V časti <strong>Upraviť → Sprostredkovanie obchodu</strong> môžete toto oprávnenie pridať zákazníkovi aj partnerovi. Nákupná cena sa tým nemení. Evidujete tu podmienky spolupráce, dohodnutú odmenu a povolenie používať konfigurátor porezu; provízia sa automaticky nepočíta.</p>
        <p class="mb-0"><strong>Ako vyskúšať iný účet:</strong> odhláste sa a prihláste sa e-mailom a heslom druhého účtu. Ak chcete zostať prihlásený ako administrátor, druhý účet otvorte v anonymnom okne.</p>
    </details>
    <div class="internal-panel table-responsive">
        <table class="table align-middle mb-0 internal-table">
            <thead><tr><th>Meno</th><th>E-mail</th><th>Rola</th><th>Overenie</th><th></th></tr></thead>
            <tbody>
                @foreach ($users as $user)
                    <tr>
                        <td>{{ $user->name }}</td>
                        <td>{{ $user->email }}</td>
                        <td>{{ $user->role->label() }}</td>
                        <td>{{ $user->hasVerifiedEmail() ? 'Overený' : 'Neoverený' }}</td>
                        <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="{{ route('internal.users.edit', $user) }}">Upraviť</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $users->links() }}</div>
</div></section>
@endsection