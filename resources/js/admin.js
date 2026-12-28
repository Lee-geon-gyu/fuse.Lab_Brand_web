// 관리자 콘솔 진입점 (layouts.admin)
import { startAlpine } from './lib/alpine';
import { startForms } from './lib/forms';
import core from './admin/core';
import content from './admin/content';
import pages from './admin/pages';
import chatbot from './admin/chatbot';
import projects from './admin/projects';

startForms();
startAlpine({ ...core, ...content, ...pages, ...chatbot, ...projects });
