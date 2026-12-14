@extends('layouts.admin')

@section('title', 'Connexion')

@section('body')
<main style="max-width: 380px; margin-top: 12vh;">
    <div style="display:flex; flex-direction:column; align-items:center; margin-bottom: 20px;">
        <span class="brand-mark" style="width:52px; height:52px; border-radius:14px; margin-bottom:12px;">
            <ion-icon name="hammer-outline" style="font-size:26px;"></ion-icon>
        </span>
        <div style="font-family: var(--font-display); font-weight:700; font-size:19px;">SOSMaison Admin</div>
    </div>

    <div class="card">
        @if ($errors->any())
            <div class="errors">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('admin.login') }}">
            @csrf
            <div style="margin-bottom: 14px;">
                <label class="field-label" for="email">Email</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus>
            </div>
            <div style="margin-bottom: 18px;">
                <label class="field-label" for="password">Mot de passe</label>
                <input type="password" id="password" name="password" required>
            </div>
            <button type="submit" style="width:100%; padding:11px;">Se connecter</button>
        </form>
    </div>
</main>
@endsection
