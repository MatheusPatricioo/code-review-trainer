{{-- The mistake summary of the spec, section 7, item 2: always before the explanation and the exercises. --}}
<div class="card">
    <h2>Resumo do erro</h2>

    <h3>O que você errou</h3>
    <ul>
        @foreach ($summary->what_went_wrong as $item)
            <li>{{ $item }}</li>
        @endforeach
    </ul>

    <h3>Por que isso importa</h3>
    <p>{{ $summary->why_it_matters }}</p>

    <h3>O que você precisa saber</h3>
    <ul>
        @foreach ($summary->what_to_know as $item)
            <li>{{ $item }}</li>
        @endforeach
    </ul>

    <h3>Como reconhecer da próxima vez</h3>
    <ul>
        @foreach ($summary->how_to_recognize as $item)
            <li>{{ $item }}</li>
        @endforeach
    </ul>
</div>
