@php
    $travelClasses = [
        '1' => 'Económica',
        '2' => 'Económica Premium',
        '3' => 'Business',
        '4' => 'Primera clase'
    ];
    // Fechas en español sin los puntos de las abreviaturas ("20 oct 2026")
    $fmtFecha = fn($d) => str_replace('.', '', $d->copy()->locale('es')->translatedFormat('d M Y'));
@endphp

@foreach($searchHistory as $search)
    <article class="pf-search">
        <div class="pf-search-main">
            <h3>{{ $search->origin }} <i class="fas fa-arrow-right" role="img" aria-label="a"></i> {{ $search->destination }}</h3>
            <p>{{ collect([
                $fmtFecha($search->departure_date),
                $search->adults . ($search->adults == 1 ? ' adulto' : ' adultos'),
                $search->children > 0 ? $search->children . ($search->children == 1 ? ' niño' : ' niños') : null,
                $search->infants_in_seat > 0 ? $search->infants_in_seat . ($search->infants_in_seat == 1 ? ' bebé' : ' bebés') . ' con asiento' : null,
                $search->infants_on_lap > 0 ? $search->infants_on_lap . ($search->infants_on_lap == 1 ? ' bebé' : ' bebés') . ' en brazos' : null,
                $travelClasses[$search->travel_class] ?? null,
                $search->stops ? 'solo directos' : null,
            ])->filter()->implode(', ') }}</p>
        </div>
        <small class="pf-muted">Buscado el {{ $search->created_at->format('d/m') }}</small>

        <form action="{{ route('flights') }}" method="GET" class="pf-search-form">
            <input type="hidden" name="departure" value="{{ $search->origin }}">
            <input type="hidden" name="arrival" value="{{ $search->destination }}">
            <input type="hidden" name="date" value="{{ $search->departure_date->format('Y-m-d') }}">
            <input type="hidden" name="adults" value="{{ $search->adults }}">
            <input type="hidden" name="children" value="{{ $search->children }}">
            <input type="hidden" name="infants_in_seat" value="{{ $search->infants_in_seat }}">
            <input type="hidden" name="infants_on_lap" value="{{ $search->infants_on_lap }}">
            <input type="hidden" name="travel_class" value="{{ $search->travel_class }}">
            <input type="hidden" name="stops" value="{{ $search->stops ? 1 : 0 }}">
            <button type="submit" class="pf-btn pf-btn--sm">Repetir búsqueda</button>
        </form>
    </article>
@endforeach
