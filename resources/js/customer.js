// 고객 포털 진입점 (layouts.site 에 $viteEntry = 'resources/js/customer.js' 로 넘기거나 고객 전용 레이아웃에서 사용)
import { startAlpine } from './lib/alpine';
import { startFocus } from './lib/focus';
import { startFields } from './lib/fields';
import { startForms } from './lib/forms';
import siteHeader from './site/header';
import chatbot from './site/chatbot';
import portal from './customer/portal';
import reviews from './customer/reviews';

startForms();
startFields();
startAlpine({ siteHeader, ...chatbot, ...portal, ...reviews });
startFocus();
