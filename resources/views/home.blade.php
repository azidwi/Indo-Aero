@extends('layouts.app')

@section('hero')
<section class="hero">
    <h1>Aircraft Part Catalog</h1>
    <p>Find aircraft parts quickly by part number.</p>
</section>
@endsection

@section('content')
<form class="search-box" id="searchForm" action="{{ route('home') }}" method="GET" autocomplete="off">
    <i class="fa-solid fa-magnifying-glass"></i>
    <input id="searchInput" type="text" name="search" placeholder="Search part number or part name..." value="{{ $search }}">
    @if($category)<input type="hidden" name="category" value="{{ $category }}">@endif
</form>

<div id="catalogResults">
    {{-- Filter kategori --}}
    <section class="categories" aria-label="Part categories">
        @php
            $query = fn ($cat) => route('home', array_filter(['search' => $search, 'category' => $cat]));
        @endphp
        <a href="{{ $query('') }}" class="cat-card {{ $category === '' ? 'active' : '' }}">
            <span class="cat-photo logo-photo"><img src="{{ asset('images/logo.png') }}" alt=""></span>
            <span class="cat-name">All Parts</span>
            <span class="cat-count">{{ number_format($totalAll) }} parts</span>
        </a>
        @foreach($categories as $slug => $cat)
            <a href="{{ $query($slug) }}" class="cat-card {{ $category === $slug ? 'active' : '' }}">
                <span class="cat-photo"><img src="{{ asset('images/categories/'.$cat['photo']) }}" alt="{{ $cat['label'] }}" loading="lazy"></span>
                <span class="cat-name">{{ $cat['label'] }}</span>
                <span class="cat-count">{{ number_format($counts[$slug] ?? 0) }} parts</span>
            </a>
        @endforeach
        <a href="{{ $query('other') }}" class="cat-card {{ $category === 'other' ? 'active' : '' }}">
            <span class="cat-photo logo-photo"><img src="{{ asset('images/categories/'.$other['photo']) }}" alt=""></span>
            <span class="cat-name">{{ $other['label'] }}</span>
            <span class="cat-count">{{ number_format($counts['other'] ?? 0) }} parts</span>
        </a>
    </section>

    <p class="result-info">
        Showing {{ number_format($parts->total()) }} part{{ $parts->total() === 1 ? '' : 's' }}
        @if($category) in <strong>{{ $category === 'other' ? $other['label'] : $categories[$category]['label'] }}</strong>@endif
        @if($search) for "<strong>{{ $search }}</strong>"@endif
    </p>

    <section id="parts" class="parts-grid show">
        @forelse($parts as $part)
            <div class="part-card" data-number="{{ $part->part_number }}" data-description="{{ $part->description }}">
                <small>PART NUMBER</small>
                <h3>{{ $part->part_number }}</h3>
                <small>DESCRIPTION</small>
                <p>{{ $part->description }}</p>
                <span class="detail-btn">View Detail →</span>
            </div>
        @empty
            <p class="empty">No parts found. Try another keyword or category.</p>
        @endforelse
    </section>

    @if($parts->hasPages())
    <div class="floating-pagination">
        @if($parts->onFirstPage())
            <span class="nav-btn disabled">‹</span>
        @else
            <a href="{{ $parts->previousPageUrl() }}" class="nav-btn">‹</a>
        @endif
        <div class="page-group">
            @php $current = $parts->currentPage(); $last = $parts->lastPage(); @endphp
            <a href="{{ $parts->url(1) }}" class="{{ $current == 1 ? 'active' : '' }}">1</a>
            @if($current > 3)<span>...</span>@endif
            @for($i = max(2, $current - 1); $i <= min($last - 1, $current + 1); $i++)
                <a href="{{ $parts->url($i) }}" class="{{ $current == $i ? 'active' : '' }}">{{ $i }}</a>
            @endfor
            @if($current < $last - 2)<span>...</span>@endif
            @if($last > 1)
                <a href="{{ $parts->url($last) }}" class="{{ $current == $last ? 'active' : '' }}">{{ $last }}</a>
            @endif
        </div>
        @if($parts->hasMorePages())
            <a href="{{ $parts->nextPageUrl() }}" class="nav-btn">›</a>
        @else
            <span class="nav-btn disabled">›</span>
        @endif
    </div>
    @endif
</div>

<div id="modal" class="modal">
    <div class="modal-content">
        <img src="{{ asset('images/logo.png') }}" class="modal-logo" alt="">
        <span class="close">&times;</span>
        <small>PART NUMBER</small>
        <h2 id="modalPart"></h2>
        <small>DESCRIPTION</small>
        <p id="modalDesc"></p>
        <hr>
        <p class="contact-text">To order, contact us and mention the part number above.</p>
        <h3>PT Indo Aero Semesta</h3>
        <p>📞 <a href="tel:+62215456557">+62 21 5456557</a></p>
        <p>✉ <a href="mailto:marketing@indoaerosemesta.com">marketing@indoaerosemesta.com</a></p>
        <p>📍 Jl. Peta Barat No.88F, Kalideres, Jakarta Barat</p>
        <button class="close-btn">Close</button>
    </div>
</div>
@endsection
