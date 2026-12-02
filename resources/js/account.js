// The account page, which does not use the admin shell.
import { confirmForms } from './confirm';
// Starts itself: it is also loaded on its own by the sign-in page.
import './passkeys';
import { initTour } from './tour';

confirmForms();
initTour();
