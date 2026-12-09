import type { ViewType } from 'react-diff-view';
import SegmentedControl from '../ui/SegmentedControl';

type ViewTypeToggleProps = {
    value: ViewType;
    onChange: (viewType: ViewType) => void;
};

const options: { value: ViewType; label: string }[] = [
    { value: 'unified', label: 'Unificado' },
    { value: 'split', label: 'Lado a lado' },
];

export default function ViewTypeToggle({ value, onChange }: ViewTypeToggleProps) {
    return <SegmentedControl label="Modo do diff" options={options} value={value} onChange={onChange} />;
}
