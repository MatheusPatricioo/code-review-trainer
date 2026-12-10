import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import AppLayout from '../../Components/AppLayout';
import Avatar from '../../Components/player/Avatar';
import Alert from '../../Components/ui/Alert';
import Box from '../../Components/ui/Box';
import Button from '../../Components/ui/Button';

type EditProps = {
    profile: { displayName: string; hasAvatar: boolean; avatarUrl: string | null };
    updateUrl: string;
    maxKilobytes: number;
};

export default function Edit({ profile, updateUrl, maxKilobytes }: EditProps) {
    // A file goes as multipart, which only POST carries: "_method" tells Laravel it is the PUT route.
    const form = useForm<{ _method: string; display_name: string; avatar: File | null; remove_avatar: boolean }>({
        _method: 'put',
        display_name: profile.displayName,
        avatar: null,
        remove_avatar: false,
    });
    const errors = Object.values(form.errors);

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(updateUrl, { forceFormData: true, preserveScroll: true });
    };

    return (
        <AppLayout title="Editar perfil">
            <h1 className="font-display text-[28px] leading-tight font-semibold tracking-tight">Editar perfil</h1>
            <form onSubmit={submit} className="max-w-xl">
                <Box>
                    <div className="space-y-5">
                        <label className="block">
                            <span className="mb-1 block text-sm font-semibold">Nome de exibição</span>
                            <input
                                type="text"
                                value={form.data.display_name}
                                maxLength={60}
                                onChange={(event) => form.setData('display_name', event.target.value)}
                                className="h-10 w-full rounded-control border border-border bg-surface px-3 text-sm text-fg focus:border-focus focus:ring-3 focus:ring-focus-ring focus:outline-none"
                            />
                        </label>

                        <div>
                            <span className="mb-2 block text-sm font-semibold">Avatar</span>
                            <div className="flex items-center gap-4">
                                <Avatar name={form.data.display_name || profile.displayName} url={form.data.remove_avatar ? null : profile.avatarUrl} size={72} />
                                <div className="space-y-2">
                                    <input
                                        type="file"
                                        accept="image/png,image/jpeg,image/webp,image/gif"
                                        onChange={(event) => form.setData('avatar', event.target.files?.[0] ?? null)}
                                        className="block text-sm text-fg-muted file:mr-3 file:rounded-control file:border file:border-border file:bg-surface file:px-3 file:py-1.5 file:text-sm file:font-semibold file:text-fg"
                                    />
                                    <p className="text-xs text-fg-muted">PNG, JPG, WEBP ou GIF, até {maxKilobytes} KB.</p>
                                    {profile.hasAvatar && (
                                        <label className="flex items-center gap-2 text-sm">
                                            <input type="checkbox" checked={form.data.remove_avatar} onChange={(event) => form.setData('remove_avatar', event.target.checked)} />
                                            Remover o avatar
                                        </label>
                                    )}
                                </div>
                            </div>
                        </div>

                        {errors.length > 0 && (
                            <Alert tone="danger">
                                {errors.map((message) => (
                                    <p key={message}>{message}</p>
                                ))}
                            </Alert>
                        )}

                        <Button type="submit" variant="primary" disabled={form.processing}>
                            Salvar
                        </Button>
                    </div>
                </Box>
            </form>
        </AppLayout>
    );
}
