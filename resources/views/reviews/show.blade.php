@extends('layouts.app')

@section('title', 'Review do PR #'.$pullRequest->id)

@php
    use App\Enums\CommentResult;
    use App\Enums\ReviewStatus;
    use App\Services\Reviews\DurationLabel;

    $percent = fn (?float $rate): string => $rate === null ? '—' : round($rate * 100).'%';
@endphp

@php
    $waitingQuestion = $review->status === ReviewStatus::AwaitingFollowUp
        && $review->deepDive?->follow_up_error === null
        && $review->deepDive?->followUpQuestions->firstWhere('answer', null) === null;
@endphp

@if ($review->status === ReviewStatus::Evaluating || $waitingQuestion)
    @push('head')
        <meta http-equiv="refresh" content="5">
    @endpush
@endif

@section('content')
    <div class="card">
        <h2>#{{ $pullRequest->id }} {{ $pullRequest->title }}</h2>
        <p class="muted">Você escolheu: <strong>{{ $review->action->label() }}</strong></p>
    </div>

    <div class="card">
        <h3>O que aconteceu depois</h3>
        <p style="white-space: pre-wrap;">{{ $review->consequence }}</p>
    </div>

    @if ($review->status === ReviewStatus::AwaitingConceptAnswer)
        <form method="post" action="{{ route('reviews.concept-answer', $review) }}" class="card" data-loading>
            @csrf
            <h3>Pergunta de porquê</h3>
            <p style="white-space: pre-wrap;">{{ $conceptQuestion->question }}</p>

            @if ($errors->any())
                <div class="alert error">
                    @foreach ($errors->all() as $message) <div>{{ $message }}</div> @endforeach
                </div>
            @endif

            <textarea name="answer" rows="5" style="width: 100%;" placeholder="Explique com as suas palavras">{{ old('answer') }}</textarea>
            <p>
                <button class="button" type="submit">Responder</button>
                <span class="loading muted">Enviando...</span>
            </p>
        </form>
    @elseif ($review->status === ReviewStatus::AwaitingDeepDive)
        <form method="post" action="{{ route('reviews.deep-dive', $review) }}" class="card" data-loading>
            @csrf
            <h3>Aprofundamento</h3>
            <p>No Dev 3, achar o problema não basta. Mostre que entende o assunto por trás dele: conceitos relacionados, trade-offs das soluções e o que poderia dar errado em produção. Depois vêm até {{ config('review.deep_dive.follow_up_questions') }} perguntas de follow-up, uma de cada vez.</p>
            @error('text') <div class="alert error">{{ $message }}</div> @enderror
            <textarea name="text" rows="10" style="width: 100%;" placeholder="Seu aprofundamento">{{ old('text') }}</textarea>
            <p>
                <button class="button" type="submit">Enviar o aprofundamento</button>
                <span class="loading muted">Enviando...</span>
            </p>
        </form>
    @elseif ($review->status === ReviewStatus::AwaitingFollowUp)
        @php
            $pendingQuestion = $review->deepDive->followUpQuestions->firstWhere('answer', null);
        @endphp
        <div class="card">
            <h3>Perguntas de follow-up</h3>
            @foreach ($review->deepDive->followUpQuestions->whereNotNull('answer') as $answered)
                <p><strong>{{ $answered->position }}.</strong> {{ $answered->question }}</p>
                <pre class="inline">{{ $answered->answer }}</pre>
            @endforeach

            @if ($pendingQuestion)
                <form method="post" action="{{ route('follow-ups.answer', $pendingQuestion) }}" data-loading>
                    @csrf
                    <p class="muted">Pergunta {{ $pendingQuestion->position }} de {{ config('review.deep_dive.follow_up_questions') }}</p>
                    <p style="white-space: pre-wrap;">{{ $pendingQuestion->question }}</p>
                    @error('answer') <div class="alert error">{{ $message }}</div> @enderror
                    <textarea name="answer" rows="5" style="width: 100%;" placeholder="Sua resposta">{{ old('answer') }}</textarea>
                    <p>
                        <button class="button" type="submit">Responder</button>
                        <span class="loading muted">Enviando...</span>
                    </p>
                </form>
            @elseif ($review->deepDive->follow_up_error)
                <div class="alert error">Não deu para escrever a próxima pergunta. {{ $review->deepDive->follow_up_error }}</div>
                <form method="post" action="{{ route('deep-dives.ask-again', $review->deepDive) }}">
                    @csrf
                    <button class="button" type="submit">Pedir a pergunta de novo</button>
                </form>
            @else
                <p class="muted">Preparando a próxima pergunta... a página atualiza sozinha.</p>
            @endif
        </div>
    @elseif ($review->status === ReviewStatus::Evaluating)
        <div class="card">
            <h3>Avaliando o review</h3>
            <p class="muted">O validador está conferindo as explicações e a resposta. Esta página se atualiza sozinha a cada 5 segundos.</p>
        </div>
    @elseif ($review->status === ReviewStatus::EvaluationFailed)
        <div class="alert error">
            <strong>A avaliação falhou.</strong> {{ $review->evaluation_error }}
        </div>
        <form method="post" action="{{ route('reviews.evaluate-again', $review) }}" data-loading>
            @csrf
            <button class="button" type="submit">Avaliar de novo</button>
            <span class="loading muted">Enviando...</span>
        </form>
    @else
        @php
            $foundIssueIds = $review->comments
                ->filter(fn ($comment) => $comment->result() === CommentResult::Found)
                ->pluck('matched_issue_id')
                ->all();
        @endphp

        <div @class(['alert', 'success' => $review->passed, 'error' => ! $review->passed])>
            <strong style="font-size: 20px;">Nota {{ number_format($review->final_score, 1) }} / 10</strong>
            ({{ $review->passed ? 'aprovado' : 'abaixo da nota mínima' }})<br>
            Problemas encontrados: {{ $review->issues_found }} de {{ $review->issues_total }} ·
            Falsos positivos: {{ $review->false_positive_count }} ·
            {{ $review->verdict_correct ? 'Veredito certo' : 'Veredito errado' }}<br>
            Você levou {{ DurationLabel::format($review->time_spent_seconds) }}; a referência é {{ DurationLabel::format($review->reference_time_seconds) }}
        </div>

        @if ($xpTransaction !== null)
            @include('reviews.partials.xp-result', ['xpTransaction' => $xpTransaction])
        @endif

        <div class="card">
            <h3>Métricas</h3>
            <table style="width: 100%; border-collapse: collapse;">
                <tr><td>Detecção</td><td>{{ $percent($review->detection_rate) }}</td></tr>
                <tr><td>Explicações certas</td><td>{{ $percent($review->explanation_score) }}</td></tr>
                <tr><td>Gravidade certa</td><td>{{ $percent($review->severity_accuracy) }}</td></tr>
                <tr><td>Qualidade dos comentários</td><td>{{ $percent($review->comment_quality) }}</td></tr>
                <tr><td>Priorização</td><td>{{ $percent($review->prioritization_score) }}</td></tr>
                <tr><td>Acionabilidade (comentários relevantes com correção)</td><td>{{ $percent($review->actionability_score) }}</td></tr>
                <tr><td>Ruído (nits por comentário relevante)</td><td>{{ number_format((float) $review->noise_ratio, 2) }}</td></tr>
                <tr><td>Pergunta de porquê</td><td>{{ $percent($review->concept_answer_score) }}</td></tr>
                <tr><td>Velocidade (seu tempo ÷ referência)</td><td>{{ number_format($review->speed_ratio, 2) }}</td></tr>
            </table>
            @if ($review->feedback)
                <p style="white-space: pre-wrap;">{{ $review->feedback }}</p>
            @endif
        </div>

        @foreach ($pullRequest->files() as $file)
            @continue($file->status === 'deleted')
            @php
                $issueLines = collect($answerKey->issues)
                    ->filter(fn ($issue) => $issue->file === $file->path)
                    ->flatMap(fn ($issue) => range($issue->lines->start, $issue->lines->end))
                    ->all();
            @endphp
            <h3><code>{{ $file->path }}</code></h3>
            <x-code-block :code="$file->after" :highlighted-lines="$issueLines" />
        @endforeach
        <p class="muted">Linhas em amarelo: problemas do gabarito.</p>

        <div class="card">
            <h3>Seus comentários</h3>
            @if ($review->general_comment)
                <p><strong>Comentário geral:</strong></p>
                <pre class="inline">{{ $review->general_comment }}</pre>
            @endif
            @forelse ($review->comments as $comment)
                <div style="border-top: 1px solid #d0d7de; padding: 8px 0;">
                    <strong>{{ $comment->file }}:{{ $comment->lines()->label() }}</strong> ({{ $comment->severity->value }}) ·
                    {{ $comment->result()?->label() }}
                    @if ($comment->severity_correct === false)
                        · gravidade diferente do gabarito
                    @endif
                    <pre class="inline">{{ $comment->body }}</pre>
                    @if ($comment->suggested_fix)
                        <p class="muted">Correção sugerida: {{ $comment->suggested_fix }}</p>
                    @endif
                    @if ($comment->feedback)
                        <p>{{ $comment->feedback }}</p>
                    @endif
                </div>
            @empty
                <p class="muted">Nenhum comentário.</p>
            @endforelse
        </div>

        <div class="card">
            <h3>Gabarito</h3>
            @forelse ($answerKey->issues as $issue)
                <div style="border-top: 1px solid #d0d7de; padding: 8px 0;">
                    <strong>{{ $issue->file }}:{{ $issue->lines->label() }} · {{ $issue->title }}</strong> ({{ $issue->severity->value }}) ·
                    {{ in_array($issue->id, $foundIssueIds, true) ? 'Encontrado' : 'Não encontrado' }}
                    <p>{{ $issue->explanation }}</p>
                    @if ($issue->fix !== '')
                        <p><strong>Correção:</strong> {{ $issue->fix }}</p>
                    @endif
                </div>
            @empty
                <p>Este PR não tinha problema: o certo era aprovar sem apontar nada.</p>
            @endforelse

            @if ($answerKey->distractors !== [])
                <h4>Parecia errado, mas está certo</h4>
                @foreach ($answerKey->distractors as $distractor)
                    <p><strong>{{ $distractor->file }}:{{ $distractor->lines->label() }}:</strong> {{ $distractor->whyItIsCorrect }}</p>
                @endforeach
            @endif

            @if ($answerKey->acceptableAlternatives !== [])
                <h4>Observações aceitáveis (não contam nem descontam)</h4>
                @foreach ($answerKey->acceptableAlternatives as $alternative)
                    <p><strong>{{ $alternative->file }}:{{ $alternative->lines->label() }}:</strong> {{ $alternative->explanation }}</p>
                @endforeach
            @endif

            <p class="muted">Gerado por {{ $pullRequest->generated_by }} · validado por {{ $pullRequest->validated_by }} · review avaliado por {{ $review->evaluated_by }}</p>
        </div>

        @if ($conceptQuestion)
            <div class="card">
                <h3>Pergunta de porquê · {{ $percent($conceptQuestion->score) }}</h3>
                <p style="white-space: pre-wrap;">{{ $conceptQuestion->question }}</p>
                <p><strong>Sua resposta:</strong></p>
                <pre class="inline">{{ $conceptQuestion->answer }}</pre>
                @if ($answerKey->conceptQuestion)
                    <p><strong>Resposta esperada:</strong> {{ $answerKey->conceptQuestion->expectedAnswer }}</p>
                @endif
                @if ($conceptQuestion->feedback)
                    <p>{{ $conceptQuestion->feedback }}</p>
                @endif
            </div>
        @endif

        @if ($review->deepDive?->depth_score !== null)
            <div class="card">
                <h3>Aprofundamento · {{ $percent($review->deepDive->depth_score) }}</h3>
                <p>{{ $review->deepDive->feedback }}</p>
                <p class="muted">Conceitos cobertos: {{ $review->deepDive->concepts_covered === [] ? 'nenhum' : implode(', ', $review->deepDive->concepts_covered) }}. Esperados: {{ implode(', ', $answerKey->expectedDeepDiveConcepts) }}.</p>
                <pre class="inline">{{ $review->deepDive->text }}</pre>
                @foreach ($review->deepDive->followUpQuestions as $followUp)
                    <p><strong>{{ $followUp->position }}. {{ $followUp->question }}</strong></p>
                    <pre class="inline">{{ $followUp->answer }}</pre>
                    <p>{{ $followUp->feedback }}</p>
                @endforeach
            </div>
        @endif

        @if ($levelChange)
            <div class="alert">
                Seu nível mudou de {{ $levelChange->from_level->value }} para {{ $levelChange->to_level->value }}.
                <a href="{{ route('level-changes.show', $levelChange) }}">Ver o motivo e o que fazer</a>
            </div>
        @endif

        @if ($examAttempt)
            <p><a class="button" href="{{ route('level-exams.show', $examAttempt) }}">Voltar para a prova de nível</a></p>
        @elseif ($review->needs_lesson || $review->lesson !== null)
            <form method="post" action="{{ route('lessons.start', $review) }}">
                @csrf
                <p>Antes do próximo PR, o Modo Ensino mostra o resumo do erro, explica o conceito e passa exercícios do mesmo tópico.</p>
                <button class="button" type="submit">Ir para o Modo Ensino</button>
            </form>
        @else
            <form method="post" action="{{ route('pull-requests.store') }}" data-loading>
                @csrf
                <button class="button" type="submit">Próximo PR</button>
                <span class="loading muted">Buscando um PR pronto...</span>
            </form>
        @endif
    @endif
@endsection
