import { useRef } from 'react';

/**
 * Input nominal rupiah dengan pemisah ribuan, tanpa angka 0 yang menempel saat dikosongkan.
 */
export default function NominalInput({
    value,
    onValueChange,
    className = '',
    wrapperClassName = 'mt-1',
    placeholder = '0',
    ...props
}) {
    const inputRef = useRef(null);

    const hasValue = value !== '' && value !== null && value !== undefined && !Number.isNaN(Number(value));
    const displayValue = hasValue ? new Intl.NumberFormat('id-ID').format(Number(value)) : '';

    const handleChange = (e) => {
        const input = e.target;
        const rawValue = input.value;
        const selectionStart = input.selectionStart ?? rawValue.length;

        // Hitung jumlah digit di sebelah kanan kursor untuk menjaga posisi kursor saat format titik berubah.
        const digitsRightOfCursor = rawValue.slice(selectionStart).replace(/\D/g, '').length;
        const allDigits = rawValue.replace(/\D/g, '');

        if (allDigits === '') {
            onValueChange('');
            return;
        }

        const parsed = parseInt(allDigits, 10);
        onValueChange(Number.isNaN(parsed) ? '' : parsed);

        const formatted = new Intl.NumberFormat('id-ID').format(parsed);
        requestAnimationFrame(() => {
            if (!inputRef.current) return;
            let newPos = formatted.length;
            if (digitsRightOfCursor > 0) {
                let count = 0;
                for (let i = formatted.length - 1; i >= 0; i--) {
                    if (/\d/.test(formatted[i])) {
                        count++;
                        if (count === digitsRightOfCursor) {
                            newPos = i;
                            break;
                        }
                    }
                }
            }
            inputRef.current.setSelectionRange(newPos, newPos);
        });
    };

    return (
        <div className={`relative ${wrapperClassName}`}>
            <span className="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-sm font-bold text-muted">
                Rp
            </span>
            <input
                {...props}
                ref={inputRef}
                type="text"
                inputMode="numeric"
                autoComplete="off"
                placeholder={placeholder}
                value={displayValue}
                onChange={handleChange}
                className={
                    'min-h-[44px] w-full rounded-btn border-border pl-10 pr-3 text-sm shadow-sm focus:border-green-600 focus:ring-green-600 tabular-nums ' +
                    className
                }
            />
        </div>
    );
}
