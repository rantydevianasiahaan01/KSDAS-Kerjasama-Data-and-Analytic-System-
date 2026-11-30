import { notifications } from './notifications';
import { adminUser, regularUser } from './session';

/**
 * Data kerangka (header) per peran untuk halaman yang dipakai admin & user.
 * Fase 2: Livewire cukup mengirim `layout` (menimpa pilihan berdasarkan peran).
 */
export const layoutByRole = {
    admin: { user: adminUser, notifications },
    user: { user: regularUser, notifications },
};

export default { layoutByRole };
