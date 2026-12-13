import { closestCorners, DndContext, KeyboardSensor, PointerSensor, TouchSensor, useDroppable, useSensor, useSensors, type DragEndEvent, type DragOverEvent } from '@dnd-kit/core';
import { arrayMove, SortableContext, sortableKeyboardCoordinates, useSortable, verticalListSortingStrategy } from '@dnd-kit/sortable';
import { CSS } from '@dnd-kit/utilities';
import { useState, type ReactNode } from 'react';
import Button from '../ui/Button';

export type ParsonsPiece = { id: number; code: string };

type Column = 'pool' | 'answer';

type ParsonsBoardProps = {
    pieces: ParsonsPiece[];
    lockedFirstId: number | null;
    processing: boolean;
    onSubmit: (order: number[]) => void;
};

function SmallButton({ label, onClick, disabled, children }: { label: string; onClick: () => void; disabled?: boolean; children: ReactNode }) {
    return (
        <button
            type="button"
            aria-label={label}
            title={label}
            onClick={onClick}
            disabled={disabled}
            className="grid size-8 place-items-center rounded-control border border-border bg-surface text-sm hover:bg-surface-subtle disabled:opacity-40"
        >
            {children}
        </button>
    );
}

function PieceCard({ piece, locked, children }: { piece: ParsonsPiece; locked: boolean; children: ReactNode }) {
    const { attributes, listeners, setNodeRef, transform, transition, isDragging } = useSortable({ id: piece.id, disabled: locked });

    return (
        <li
            ref={setNodeRef}
            style={{ transform: CSS.Transform.toString(transform), transition }}
            className={`flex items-start gap-2 rounded-control border bg-surface p-2 ${isDragging ? 'z-10 border-primary' : 'border-border'} ${locked ? 'bg-surface-subtle' : ''}`}
        >
            <pre
                {...attributes}
                {...listeners}
                className={`min-w-0 flex-1 overflow-x-auto font-mono text-[13px] whitespace-pre ${locked ? 'cursor-default' : 'cursor-grab touch-none active:cursor-grabbing'}`}
            >
                {piece.code}
            </pre>
            <div className="flex shrink-0 gap-1">{children}</div>
        </li>
    );
}

function ColumnList({ column, title, empty, ids, children }: { column: Column; title: string; empty: string; ids: number[]; children: ReactNode }) {
    const { setNodeRef, isOver } = useDroppable({ id: column });

    return (
        <section className="min-w-0 flex-1">
            <h3 className="mb-2 text-sm font-semibold">{title}</h3>
            <SortableContext id={column} items={ids} strategy={verticalListSortingStrategy}>
                <ul ref={setNodeRef} className={`min-h-24 space-y-2 rounded-box border border-dashed p-2 ${isOver ? 'border-primary bg-accent-subtle' : 'border-border'}`}>
                    {ids.length === 0 && <li className="p-3 text-center text-[13px] text-fg-muted">{empty}</li>}
                    {children}
                </ul>
            </SortableContext>
        </section>
    );
}

/**
 * Blocks to put in order (Parsons): drag with the mouse or a finger, or use the buttons (keyboard). No feedback
 * while moving: only when sending.
 */
export default function ParsonsBoard({ pieces, lockedFirstId, processing, onSubmit }: ParsonsBoardProps) {
    const [answer, setAnswer] = useState<number[]>(lockedFirstId === null ? [] : [lockedFirstId]);
    const [pool, setPool] = useState<number[]>(pieces.map((piece) => piece.id).filter((id) => id !== lockedFirstId));
    const sensors = useSensors(
        useSensor(PointerSensor, { activationConstraint: { distance: 5 } }),
        useSensor(TouchSensor, { activationConstraint: { delay: 150, tolerance: 5 } }),
        useSensor(KeyboardSensor, { coordinateGetter: sortableKeyboardCoordinates }),
    );
    const codeOf = (id: number) => pieces.find((piece) => piece.id === id)?.code ?? '';
    const firstMovable = lockedFirstId === null ? 0 : 1;
    const columnOf = (id: number | string): Column | null => (id === 'pool' || pool.includes(Number(id)) ? 'pool' : id === 'answer' || answer.includes(Number(id)) ? 'answer' : null);

    const use = (id: number) => {
        setPool(pool.filter((other) => other !== id));
        setAnswer([...answer, id]);
    };
    const remove = (id: number) => {
        setAnswer(answer.filter((other) => other !== id));
        setPool([...pool, id]);
    };
    const move = (index: number, offset: number) => setAnswer(arrayMove(answer, index, index + offset));

    // Dragging into the other column moves the block there, at the place it is dropped over.
    const dragOver = ({ active, over }: DragOverEvent) => {
        if (over === null) {
            return;
        }

        const from = columnOf(active.id);
        const to = columnOf(over.id);

        if (from === null || to === null || from === to) {
            return;
        }

        const id = Number(active.id);
        const target = to === 'answer' ? answer : pool;
        const overIndex = target.indexOf(Number(over.id));
        const index = Math.max(to === 'answer' ? firstMovable : 0, overIndex === -1 ? target.length : overIndex);

        if (to === 'answer') {
            setPool(pool.filter((other) => other !== id));
            setAnswer([...answer.slice(0, index), id, ...answer.slice(index)]);
        } else {
            setAnswer(answer.filter((other) => other !== id));
            setPool([...pool.slice(0, index), id, ...pool.slice(index)]);
        }
    };

    const dragEnd = ({ active, over }: DragEndEvent) => {
        if (over === null || columnOf(active.id) !== columnOf(over.id)) {
            return;
        }

        const list = columnOf(active.id) === 'answer' ? answer : pool;
        const from = list.indexOf(Number(active.id));
        const to = list.indexOf(Number(over.id));

        if (from === -1 || to === -1) {
            return;
        }

        if (columnOf(active.id) === 'answer') {
            setAnswer(arrayMove(answer, from, Math.max(firstMovable, to)));
        } else {
            setPool(arrayMove(pool, from, to));
        }
    };

    return (
        <div className="space-y-4">
            <DndContext sensors={sensors} collisionDetection={closestCorners} onDragOver={dragOver} onDragEnd={dragEnd}>
                <div className="flex flex-col gap-4 lg:flex-row">
                    <ColumnList column="answer" title="Sua solução (em ordem)" empty="Arraste os blocos para cá ou use o botão →." ids={answer}>
                        {answer.map((id, index) => {
                            const locked = id === lockedFirstId;

                            return (
                                <PieceCard key={id} piece={{ id, code: codeOf(id) }} locked={locked}>
                                    {locked ? (
                                        <span className="px-1 text-[12px] text-fg-muted">fixo</span>
                                    ) : (
                                        <>
                                            <SmallButton label="Subir" onClick={() => move(index, -1)} disabled={index <= firstMovable}>
                                                ↑
                                            </SmallButton>
                                            <SmallButton label="Descer" onClick={() => move(index, 1)} disabled={index === answer.length - 1}>
                                                ↓
                                            </SmallButton>
                                            <SmallButton label="Tirar da solução" onClick={() => remove(id)}>
                                                ✕
                                            </SmallButton>
                                        </>
                                    )}
                                </PieceCard>
                            );
                        })}
                    </ColumnList>
                    <ColumnList column="pool" title="Blocos disponíveis" empty="Todos os blocos estão na solução." ids={pool}>
                        {pool.map((id) => (
                            <PieceCard key={id} piece={{ id, code: codeOf(id) }} locked={false}>
                                <SmallButton label="Colocar no fim da solução" onClick={() => use(id)}>
                                    ←
                                </SmallButton>
                            </PieceCard>
                        ))}
                    </ColumnList>
                </div>
            </DndContext>
            <Button variant="primary" disabled={processing || answer.length === 0} onClick={() => onSubmit(answer)}>
                Enviar
            </Button>
        </div>
    );
}
