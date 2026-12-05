import { forwardRef } from 'react';

const variants = {
    primary: 'border border-primary-border bg-primary text-on-primary hover:brightness-110',
    accent: 'border border-link bg-link text-on-primary hover:brightness-110',
    danger: 'bg-danger-strong text-on-primary hover:brightness-105',
    ghost: 'border border-border-input bg-surface text-fg hover:bg-surface-muted',
    ghostDanger: 'border border-border-input bg-surface text-danger-text hover:bg-danger-soft',
};

const sizes = {
    // Tombol "Masuk" (login): 46px, Inter semibold 14
    lg: 'h-[46px] rounded-control px-5 font-inter text-[14px] font-semibold',
    // Tombol "+ Tambah akun": 41px, radius 8, 12 semibold
    md: 'h-[41px] rounded-control-sm px-[11px] text-[12px] font-semibold',
    // Tombol toolbar & footer modal (admin.pdf): 40px
    sm: 'h-10 rounded-control-sm px-4 text-[12.5px] font-semibold',
    // Tombol kecil dalam daftar ("Unduh")
    xs: 'h-8 rounded-control-sm px-3 text-[11.5px] font-semibold',
};

const Button = forwardRef(function Button({ variant = 'primary', size = 'md', className = '', type = 'button', ...props }, ref) {
    return (
        <button
            ref={ref}
            type={type}
            className={`inline-flex items-center justify-center gap-2 whitespace-nowrap transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-link disabled:cursor-not-allowed disabled:opacity-60 ${variants[variant]} ${sizes[size]} ${className}`}
            {...props}
        />
    );
});

export default Button;

/** Tombol ikon persegi. `label` wajib untuk aksesibilitas. */
export const IconButton = forwardRef(function IconButton({ label, variant = 'plain', className = '', type = 'button', children, ...props }, ref) {
    const styles = {
        plain: 'text-icon hover:bg-surface-muted',
        primary: 'border border-primary-border bg-primary text-on-primary hover:brightness-110',
    };

    return (
        <button
            ref={ref}
            type={type}
            aria-label={label}
            title={label}
            className={`inline-flex items-center justify-center rounded-control-sm transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-link ${styles[variant]} ${className}`}
            {...props}
        >
            {children}
        </button>
    );
});
