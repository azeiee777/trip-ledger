import Alpine from 'alpinejs';
import { initClipboard, initConfirm, initDialogs, initForms, initTabs } from './ui';
import expenseForm from './expense-form';
import menu from './menu';
import { initInstall } from './install';
import { initCounters, initProgress, initScrollMemory } from './motion';
import peoplePicker from './people-picker';
import receiptField from './receipt';
import quickSearch from './search';
import stopForm from './stop-form';

window.Alpine = Alpine;

Alpine.data('menu', menu);
Alpine.data('expenseForm', expenseForm);
Alpine.data('peoplePicker', peoplePicker);
Alpine.data('receiptField', receiptField);
Alpine.data('quickSearch', quickSearch);
Alpine.data('stopForm', stopForm);

Alpine.start();

initDialogs();
initConfirm();
initForms();
initClipboard();
initTabs();
initCounters();
initProgress();
initScrollMemory();
initInstall();
