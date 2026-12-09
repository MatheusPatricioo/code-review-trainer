type XpGainProps = {
    amount: number;
    /** The player's theme, for the RPG glow. */
    rpg: boolean;
};

/** "+40 XP", "−20 XP" or "0 XP (neutro)" after a review (spec 8.8), with a short pop. */
export default function XpGain({ amount, rpg }: XpGainProps) {
    const text = amount > 0 ? `+${amount} XP` : amount < 0 ? `−${Math.abs(amount)} XP` : '0 XP (neutro)';
    const tone =
        amount > 0
            ? rpg
                ? 'border-[#f4d98f] bg-linear-to-b from-[#e9c46a] to-[#b8862b] text-[#1a1405] shadow-[0_0_16px_rgb(233_196_106/0.5)]'
                : 'border-transparent bg-success-subtle text-success'
            : amount < 0
              ? 'border-transparent bg-danger-subtle text-danger'
              : 'border-border bg-surface-subtle text-fg-muted';

    return <span className={`animate-xp-pop inline-block rounded-lg border px-3 py-1.5 font-mono text-base font-bold whitespace-nowrap ${tone}`}>{text}</span>;
}
