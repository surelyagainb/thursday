@extends('layouts.staff')
@section('title','Concern Categories')
@section('crumb','Categories')
@section('content')
<div class="page-head"><div><h1>Concern categories</h1><p>English keywords used to classify citizen reports. All SB members can review every category.</p></div><button type="button" class="btn primary" data-open="newCategory">+ Add category</button></div>
<form class="filters card" method="GET">
  <div><label for="cq">Search</label><input type="search" id="cq" name="q" value="{{ $q }}" placeholder="Category name or key"></div>
  <div><label for="cs">Status</label><select id="cs" name="status"><option value="">All statuses</option><option value="active" @selected($status==='active')>Active</option><option value="inactive" @selected($status==='inactive')>Inactive</option></select></div>
  <div class="btns"><button class="btn primary" type="submit">Filter</button><a class="btn" href="{{ route('staff.categories.index') }}">Reset</a></div>
</form>
<section class="card flush category-table-card">
  <table class="table" data-sortable>
    <caption>Concern categories</caption>
    <thead><tr><th scope="col">Name</th><th scope="col">Key</th><th scope="col">English keywords</th><th scope="col">Status</th><th scope="col">Actions</th></tr></thead>
    <tbody>
    @forelse($categories as $category)
      <tr>
        <td data-label="Name"><b>{{ $category->name }}</b></td><td data-label="Key">{{ $category->key }}</td>
        <td data-label="English keywords">{{ implode(', ', $category->keywords_en ?: []) ?: '—' }}</td>
        <td data-label="Status"><span class="badge {{ $category->is_active?'green':'gray' }}">{{ $category->is_active?'Active':'Inactive' }}</span></td>
        <td data-label="Actions">
          <details class="row-actions">
            <summary class="btn small-btn">Actions</summary>
            <div class="row-actions-menu">
              <button type="button" class="btn small-btn" data-open="rename-{{ $category->id }}">Edit</button>
              @if($category->key !== 'other')
                <form method="POST" action="{{ route('staff.categories.toggle',$category) }}">@csrf<button type="submit" class="btn small-btn">{{ $category->is_active?'Deactivate':'Reactivate' }}</button></form>
              @else
                <span class="muted small">Others cannot be deactivated.</span>
              @endif
            </div>
          </details>
        </td>
      </tr>
    @empty<tr><td colspan="5" class="empty">No categories match your filters.</td></tr>@endforelse
    </tbody>
  </table>
</section>
@foreach($categories as $category)
<div class="modal-back" id="rename-{{ $category->id }}" role="dialog" aria-modal="true" aria-labelledby="rename-title-{{ $category->id }}">
  <form class="modal" method="POST" action="{{ route('staff.categories.update',$category) }}">@csrf @method('PUT')
    <div class="modal-head"><h2 id="rename-title-{{ $category->id }}">Change category name</h2><button type="button" data-close aria-label="Close">×</button></div>
    <label for="rename-name-{{ $category->id }}">Name *</label><input id="rename-name-{{ $category->id }}" name="name" required value="{{ $category->name }}">
    <div class="modal-actions"><button type="button" class="btn" data-close>Cancel</button><button type="submit" class="btn primary">Save category</button></div>
  </form>
</div>
@endforeach
@endsection
@push('modals')
<div class="modal-back" id="newCategory" role="dialog" aria-modal="true" aria-labelledby="newCategoryTitle">
 <form class="modal" method="POST" action="{{ route('staff.categories.store') }}">@csrf
  <div class="modal-head"><h2 id="newCategoryTitle">New category</h2><button type="button" data-close aria-label="Close">×</button></div>
  <label for="cname">Name *</label><input id="cname" name="name" required placeholder="Required">
  <label for="ckey">Key *</label><input id="ckey" name="key" required placeholder="Required, use letters and underscores">
  <label for="ccolor">Color</label><input id="ccolor" name="color" value="#64748b">
  <label for="cen">English keywords</label><input id="cen" name="keywords_en" placeholder="garbage, waste">
  <div class="modal-actions"><button type="button" class="btn" data-close>Cancel</button><button type="submit" class="btn primary">Add category</button></div>
 </form>
</div>
@endpush
