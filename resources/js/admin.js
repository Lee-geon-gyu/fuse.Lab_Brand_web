// 관리자 콘솔 진입점 (layouts.admin)
import { startAlpine } from './lib/alpine';
import core from './admin/core';
import content from './admin/content';
import pages from './admin/pages';
import chatbot from './admin/chatbot';
import projects from './admin/projects';
import { initDashboard } from './admin/dashboard';

startAlpine({ ...core, ...content, ...pages, ...chatbot, ...projects });

initDashboard();
