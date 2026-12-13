import { cn } from '@/lib/utils';
import { reefInput } from '@/lib/reef-input';

type RupiahInputProps = {
    id: string;
    value: number | null;
    onChange: (value: number | null) => void;
    invalid?: boolean;
    describedBy?: string;
};

const thousands = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 });

/**
 * A whole-rupiah amount typed with the usual dots (`500.000.000`); the form
 * receives a plain number (NFR-L10N-002).
 */
export default function RupiahInput({
    id,
    value,
    onChange,
    invalid,
    describedBy,
}: RupiahInputProps) {
    return (
        <div className="relative">
            <span
                aria-hidden="true"
                className="pointer-events-none absolute inset-y-0 left-4 flex items-center font-semibold text-ink-muted"
            >
                Rp
            </span>
            <input
                id={id}
                inputMode="numeric"
                autoComplete="off"
                value={value === null ? '' : thousands.format(value)}
                onChange={(event) => {
                    const digits = event.target.value.replace(/\D/g, '');

                    onChange(digits === '' ? null : Number(digits));
                }}
                aria-invalid={invalid ? true : undefined}
                aria-describedby={describedBy}
                className={cn(reefInput, 'pl-11 tabular-nums')}
            />
        </div>
    );
}
