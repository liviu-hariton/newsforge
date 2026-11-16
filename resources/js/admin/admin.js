// Admin bundle: only the Tabler/Bootstrap behaviour the admin uses, imported
// from Tabler's sources so the rest (maps, confetti, datepicker…) stays out.
// Alpine comes with Livewire (@livewireScripts), so it is not imported here.
import '@tabler/core/js/src/bootstrap/collapse';
import '@tabler/core/js/src/dropdown';
import '@tabler/core/js/src/tooltip';

import { initConfirm } from './confirm';
import { initSearchShortcut } from './search-shortcut';
import { initThemeSwitch } from './theme';

initThemeSwitch();
initSearchShortcut();
initConfirm();
