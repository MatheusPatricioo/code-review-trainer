{{-- The right answer is not in this page: only the code and the question. --}}
<div class="card">
    <form method="post" action="{{ route('reading.answer', $exercise) }}">
        @csrf
        <input type="hidden" name="duration_seconds" id="time-spent" value="{{ old('duration_seconds', 0) }}">
        <p class="muted">
            tempo: <span id="timer">0:00</span>
            @if ($warmUp !== null) · aquecimento: {{ $warmUp['answered'] + 1 }} de {{ $warmUp['size'] }} @endif
        </p>

        <label for="answer">{{ $exercise->question }}</label>

        @if ($exercise->type === \App\Enums\ReadingExerciseType::WhichBranch)
            @foreach ($exercise->question_details['candidate_lines'] ?? [] as $line)
                <p>
                    <label>
                        <input type="radio" name="answer" value="{{ $line }}" @checked(old('answer') == $line)>
                        Linha {{ $line }}: <code>{{ trim(explode("\n", $exercise->code)[$line - 1] ?? '') }}</code>
                    </label>
                </p>
            @endforeach
        @elseif ($exercise->type->isExplanation())
            <textarea id="answer" name="answer" rows="6" autofocus>{{ old('answer') }}</textarea>
        @else
            <input id="answer" type="text" name="answer" value="{{ old('answer') }}" autofocus autocomplete="off"
                   placeholder="Ex.: 6, 'abc', [1, 2], ['a' => 1], true, null">
        @endif

        @error('answer') <p class="alert error">{{ $message }}</p> @enderror
        <p><button class="button" type="submit">Responder</button></p>
    </form>
</div>

@include('partials.active-timer-script')
