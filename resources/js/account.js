// The account page, which does not use the admin shell.
import { confirmForms } from './confirm';
import { initPasskeys } from './passkeys';
import { initTour } from './tour';

confirmForms();
initTour();
initPasskeys();
