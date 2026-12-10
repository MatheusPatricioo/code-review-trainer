import { router, useForm } from '@inertiajs/react';
import { useState, type FormEvent } from 'react';
import AppLayout from '../../Components/AppLayout';
import Alert from '../../Components/ui/Alert';
import Box from '../../Components/ui/Box';
import Button from '../../Components/ui/Button';
import Select from '../../Components/ui/Select';
import type { Option } from '../../types';

type IndexProps = {
    inProgressUrl: string | null;
    levels: Option[];
    defaultLevel: string;
    maxKilobytes: number;
    urls: { resume: string; manual: string; skip: string };
};

export default function Index({ inProgressUrl, levels, defaultLevel, maxKilobytes, urls }: IndexProps) {
    const resumeForm = useForm<{ resume: File | null }>({ resume: null });
    const [level, setLevel] = useState(defaultLevel);
    const [sending, setSending] = useState(false);
    const post = (url: string, data: Record<string, string> = {}) =>
        router.post(url, data, { onStart: () => setSending(true), onFinish: () => setSending(false) });

    const sendResume = (event: FormEvent) => {
        event.preventDefault();
        resumeForm.post(urls.resume, { forceFormData: true });
    };

    return (
        <AppLayout title="Nivelamento">
            <div>
                <h1 className="font-display text-[28px] leading-tight font-semibold tracking-tight">Nivelamento</h1>
                <p className="mt-1 max-w-3xl text-fg-muted">
                    Como num curso de idioma: em vez de começar do nível mais baixo, o treino começa onde você está de verdade.
                </p>
            </div>

            {inProgressUrl !== null && (
                <Alert>
                    Há um nivelamento em andamento.{' '}
                    <a href={inProgressUrl} className="font-semibold text-accent hover:underline">
                        Continuar
                    </a>
                </Alert>
            )}

            <div className="grid gap-5 lg:grid-cols-3">
                <Box title="1. Enviar o currículo">
                    <p className="mb-4 text-sm text-fg-muted">
                        PDF ou DOCX, até {maxKilobytes >= 1024 ? `${Math.round(maxKilobytes / 1024)} MB` : `${maxKilobytes} KB`}. O texto é lido <strong className="text-fg">só nesta máquina</strong>, pelo modelo local, e o arquivo é
                        apagado logo depois. Saem dele apenas os dados técnicos (tecnologias, tempo de experiência, nível declarado e tipo de atuação), que você
                        confere antes de seguir. Nome, contato, empresas, datas e qualquer outro dado pessoal são descartados.
                    </p>
                    <form onSubmit={sendResume} className="space-y-3">
                        <input
                            type="file"
                            accept=".pdf,.docx,application/pdf,application/vnd.openxmlformats-officedocument.wordprocessingml.document"
                            onChange={(event) => resumeForm.setData('resume', event.target.files?.[0] ?? null)}
                            className="block w-full text-sm text-fg-muted file:mr-3 file:rounded-control file:border file:border-border file:bg-surface file:px-3 file:py-1.5 file:text-sm file:font-semibold file:text-fg"
                        />
                        {resumeForm.errors.resume && <Alert tone="danger">{resumeForm.errors.resume}</Alert>}
                        <Button type="submit" variant="primary" disabled={resumeForm.processing || resumeForm.data.resume === null}>
                            {resumeForm.processing ? 'Enviando...' : 'Enviar'}
                        </Button>
                    </form>
                </Box>

                <Box title="2. Ou informar na mão">
                    <p className="mb-4 text-sm text-fg-muted">Preencha você mesmo as tecnologias e os anos de experiência. Pode deixar a lista curta.</p>
                    <Button disabled={sending} onClick={() => post(urls.manual)}>
                        Preencher a lista técnica
                    </Button>
                </Box>

                <Box title="3. Ou pular o nivelamento">
                    <p className="mb-4 text-sm text-fg-muted">Escolha onde começar. Quem não sabe por onde começar começa pela Leitura.</p>
                    <div className="flex flex-wrap items-end gap-3">
                        <Select label="Nível" id="level" value={level} onChange={(event) => setLevel(event.target.value)}>
                            {levels.map((option) => (
                                <option key={option.value} value={option.value}>
                                    {option.label}
                                </option>
                            ))}
                        </Select>
                        <Button disabled={sending} onClick={() => post(urls.skip, { level })}>
                            Começar neste nível
                        </Button>
                    </div>
                </Box>
            </div>
        </AppLayout>
    );
}
