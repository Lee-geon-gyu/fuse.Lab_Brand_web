// 사용자 사이트 진입점 (layouts.site 기본)
import { startAlpine } from './lib/alpine';
import { startFocus } from './lib/focus';
import siteHeader from './site/header';
import home from './site/home';
import portfolio from './site/portfolio';
import chatbot from './site/chatbot';

startAlpine({ siteHeader, ...home, ...portfolio, ...chatbot });
startFocus();
