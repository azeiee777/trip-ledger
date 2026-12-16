import Alpine from 'alpinejs';
import { initClipboard, initConfirm, initDialogs, initForms, initTabs } from './ui';
import expenseForm from './expense-form';
import menu from './menu';
import stopForm from './stop-form';

window.Alpine = Alpine;

Alpine.data('menu', menu);
Alpine.data('expenseForm', expenseForm);
Alpine.data('stopForm', stopForm);

Alpine.start();

initDialogs();
initConfirm();
initForms();
initClipboard();
initTabs();
