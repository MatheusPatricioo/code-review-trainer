{{-- The explanation of the concept, as a chat (spec, section 7, item 3). --}}
<div class="card">
    <h2>Explicação</h2>
    @foreach ($lesson->explanationMessages() as $message)
        <p class="chat-message">{{ $message }}</p>
    @endforeach

    @if ($lesson->round > 1 && $lesson->reinforcementMessages() !== [])
        <h3>Reforço (rodada {{ $lesson->round }})</h3>
        @foreach ($lesson->reinforcementMessages() as $message)
            <p class="chat-message">{{ $message }}</p>
        @endforeach
    @endif
</div>
