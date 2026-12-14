@extends('layouts.admin')

@section('title', 'Catégories')

@section('body')
<header class="topbar">
    <div class="brand">
        <span class="brand-mark"><ion-icon name="hammer-outline"></ion-icon></span>
        SOSMaison Admin
    </div>
    <form method="POST" action="{{ route('admin.logout') }}">
        @csrf
        <button type="submit" class="btn-outline">Se déconnecter</button>
    </form>
</header>

<main>
    @if (session('status'))
        <div class="status">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="errors">{{ $errors->first() }}</div>
    @endif

    <div class="card">
        <h1>Ajouter une catégorie</h1>
        <form method="POST" action="{{ route('admin.categories.store') }}" style="display:flex; gap:12px; align-items:flex-end;">
            @csrf
            <div style="flex:2;">
                <label class="field-label">Nom</label>
                <input type="text" name="name" placeholder="Ex : Électricien" required>
            </div>
            <div style="flex:1;">
                <label class="field-label">Icône (ionicon)</label>
                <input type="text" name="icon" placeholder="Ex : flash">
            </div>
            <button type="submit">Ajouter</button>
        </form>
    </div>

    <div class="card">
        <h1>Catégories <span class="count">({{ $categories->count() }})</span></h1>

        <div class="search-box">
            <ion-icon name="search-outline"></ion-icon>
            <input type="text" id="category-search" placeholder="Filtrer par nom ou slug…">
        </div>

        <table id="category-table">
            <thead>
                <tr>
                    <th></th>
                    <th>Nom</th>
                    <th>Slug</th>
                    <th>Icône</th>
                    <th>Statut</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($categories as $category)
                    @php($formId = 'update-form-'.$category->id)
                    <tr class="{{ $category->is_active ? '' : 'inactive-row' }}" data-search="{{ strtolower($category->name.' '.$category->slug) }}">
                        <td>
                            <span class="icon-chip">
                                <ion-icon name="{{ $category->icon ? $category->icon.'-outline' : 'construct-outline' }}"></ion-icon>
                            </span>
                        </td>
                        <td><input type="text" name="name" value="{{ $category->name }}" form="{{ $formId }}" required></td>
                        <td style="color:var(--ink-soft); font-family:var(--font-mono); font-size:12.5px;">{{ $category->slug }}</td>
                        <td><input type="text" name="icon" value="{{ $category->icon }}" form="{{ $formId }}"></td>
                        <td>
                            <label style="display:flex; align-items:center; gap:7px; font-size:13px; cursor:pointer;">
                                <input type="checkbox" name="is_active" value="1" form="{{ $formId }}" @checked($category->is_active)>
                                <span class="badge {{ $category->is_active ? 'badge-active' : 'badge-inactive' }}">
                                    {{ $category->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </label>
                        </td>
                        <td>
                            <div class="actions-cell">
                                <form id="{{ $formId }}" method="POST" action="{{ route('admin.categories.update', $category) }}" class="inline-form">
                                    @csrf
                                    @method('PUT')
                                    <button type="submit" class="btn-outline btn-sm">Enregistrer</button>
                                </form>
                                <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" class="inline-form" onsubmit="return confirm('Supprimer cette catégorie ?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-danger btn-sm">Supprimer</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</main>

<script>
    document.getElementById('category-search').addEventListener('input', (e) => {
        const term = e.target.value.trim().toLowerCase();
        document.querySelectorAll('#category-table tbody tr').forEach((row) => {
            row.style.display = row.dataset.search.includes(term) ? '' : 'none';
        });
    });
</script>
@endsection
