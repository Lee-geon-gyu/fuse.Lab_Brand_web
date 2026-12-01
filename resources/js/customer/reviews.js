// customer/reviews 기능의 Alpine 컴포넌트 { 이름: factory }
// - reviewWorkspace: A 문서 확인 · B 화면 리뷰 (의견 핀·목록·결정·서명)
// - finalCheck: C 최종 검수 (기기 전환·체크리스트·오류 신고·최종 승인)
// - maintenanceForm: D 유지보수 (탭·첨부 끌어다 놓기)
import { sendJson } from '../lib/alpine';
import { animate, gsap } from '../lib/motion';

/** 문서에서 의견을 달 수 있는 문단 단위 (innermost 가 anchor 번호의 기준) */
const BLOCKS = 'p, h2, h3, h4, li, tr, blockquote, figure, .rv-sitemap';

/** 확인 화면 등장 연출 (GSAP): 옆 패널 항목이 차례로 올라오고 핀은 톡 튀어나옴 */
function playIntro(root) {
    return animate(() => {
        gsap.from(root.querySelectorAll('aside > div:first-child > *, nav[aria-label="Contents"] li'), {
            y: 16,
            autoAlpha: 0,
            duration: 0.6,
            stagger: 0.05,
            ease: 'power3.out',
        });
        gsap.from(root.querySelectorAll('[data-pin] > span'), { scale: 0, duration: 0.5, delay: 0.35, stagger: 0.08, ease: 'back.out(2)' });
    });
}

const COMPOSER_WIDTH = 320;
const PIN_GAP = 32;

function reviewWorkspace(config) {
    return {
        kind: config.kind,
        open: config.open,
        pages: config.pages,
        urls: config.urls,
        comments: config.comments,
        overall: config.overall ?? '',
        pageId: config.pages[0]?.id ?? null,
        activeId: null,
        composer: null,
        mode: 'request',
        confirmOpen: false,
        signOpen: false,
        hasInk: false,
        busy: false,
        error: '',
        pinTops: {},
        selectionTip: null,
        spyId: config.pages[0]?.id ?? null,

        mm: null,

        init() {
            this.$nextTick(() => {
                this.mm = playIntro(this.$root);
            });
            if (this.kind === 'document') {
                this.$nextTick(() => {
                    this.markBlocks();
                    this.layoutPins();
                    this.spy();
                    const hash = window.location.hash.match(/^#rv-page-(\d+)$/);
                    if (hash) this.goto(Number(hash[1]), false);
                });
                const observer = new ResizeObserver(() => this.layoutPins());
                if (this.$refs.paper) observer.observe(this.$refs.paper);
                this.$watch('comments', () => this.$nextTick(() => this.layoutPins()));
                this.$watch('composer', () => this.$nextTick(() => this.layoutPins()));
            }
            this.$watch('signOpen', (value) => {
                if (value) this.$nextTick(() => this.resetPad());
            });
            this.openFromQuery();
        },

        /** 마이페이지의 '승인하기' · '수정 요청' 버튼(?do=approve|request)으로 들어오면 그 동작을 바로 이어 줌 */
        openFromQuery() {
            const action = new URLSearchParams(window.location.search).get('do');
            if (!this.open || !['approve', 'request'].includes(action)) return;
            window.history.replaceState(null, '', window.location.pathname + window.location.hash);
            if (action === 'approve') {
                this.ask('approve');
            } else if (this.draftCount === 0 && this.overall.trim() === '') {
                this.error = '수정이 필요한 위치를 클릭해 의견을 남긴 뒤 수정 요청을 보내 주세요.';
            } else {
                this.ask('request');
            }
        },

        destroy() {
            this.mm?.revert();
        },

        // ---------- 목록 ----------
        get count() {
            return this.comments.length;
        },
        get draftCount() {
            return this.comments.filter((c) => c.status === 'draft').length;
        },
        get canSend() {
            return this.open && (this.draftCount > 0 || this.overall.trim() !== '');
        },
        /** 오른쪽 Feedback 목록: 저장된 의견 + 지금 쓰는 새 의견(작성 중) */
        get list() {
            const items = this.comments.map((c) => ({ ...c, composing: this.composer?.id === c.id }));
            if (this.composer && !this.composer.id) {
                items.push({
                    id: 'new',
                    no: this.comments.length + 1,
                    body: this.composer.body || '',
                    page_label: this.pageLabel(this.composer.pageId),
                    time: '',
                    status: 'draft',
                    editable: false,
                    composing: true,
                });
            }
            return items;
        },
        get currentPage() {
            return this.pages.find((p) => p.id === this.pageId) ?? null;
        },
        /** B: 한 화면의 핀 (저장된 의견 + 지금 쓰는 위치) */
        shotPinsFor(pageId) {
            const pins = this.comments
                .filter((c) => c.page_id === pageId && c.x !== null)
                .map((c) => ({ key: c.id, no: c.no, x: c.x, y: c.y, id: c.id, composing: this.composer?.id === c.id }));
            if (this.composer && !this.composer.id && this.composer.pageId === pageId) {
                pins.push({ key: 'new', no: this.comments.length + 1, x: this.composer.x, y: this.composer.y, id: null, composing: true });
            }
            return pins;
        },
        shotEl() {
            return this.$root.querySelector(`.rv-shot[data-page="${this.pageId}"]`);
        },
        /** A: 문서 오른쪽 핀 */
        get docPins() {
            const pins = this.comments
                .filter((c) => this.pinTops[c.id] !== undefined)
                .map((c) => ({ key: c.id, no: c.no, top: this.pinTops[c.id], id: c.id, composing: this.composer?.id === c.id }));
            if (this.composer && !this.composer.id && this.pinTops.new !== undefined) {
                pins.push({ key: 'new', no: this.comments.length + 1, top: this.pinTops.new, id: null, composing: true });
            }
            return pins;
        },
        /** A 작성 카드 위치: 해당 문단 핀 바로 아래 */
        get docComposerTop() {
            if (!this.composer) return 0;
            return (this.pinTops[this.composer.id ?? 'new'] ?? 0) + 36;
        },
        pageLabel(pageId) {
            const index = this.pages.findIndex((p) => p.id === pageId);
            if (index < 0) return '';
            return this.kind === 'document' ? `${this.pages[index].no} ${this.pages[index].title}` : this.pages[index].title;
        },
        countFor(pageId) {
            return this.comments.filter((c) => c.page_id === pageId).length;
        },

        // ---------- 문서(A): 목차 · 문단 · 핀 ----------
        sections() {
            return [...this.$root.querySelectorAll('[data-rv-page]')];
        },
        markBlocks() {
            for (const section of this.sections()) {
                [...section.querySelectorAll(BLOCKS)].forEach((el, i) => {
                    el.dataset.block = String(i);
                    el.classList.add('rv-block');
                });
            }
        },
        blockEl(pageId, anchor) {
            const section = this.$root.querySelector(`[data-rv-page="${pageId}"]`);
            if (!section) return null;
            if (anchor === null || anchor === undefined || anchor === '') return section;
            return section.querySelector(`[data-block="${anchor}"]`) ?? section;
        },
        layoutPins() {
            const wrap = this.$refs.paperWrap;
            if (!wrap) return;
            const base = wrap.getBoundingClientRect().top;
            const entries = this.comments.map((c) => ({ key: c.id, pageId: c.page_id, anchor: c.anchor }));
            if (this.composer && !this.composer.id) {
                entries.push({ key: 'new', pageId: this.composer.pageId, anchor: this.composer.anchor });
            }
            const placed = entries
                .map((entry) => {
                    const el = this.blockEl(entry.pageId, entry.anchor);
                    if (!el) return null;
                    const rect = el.getBoundingClientRect();
                    return { key: entry.key, top: rect.top - base + Math.min(rect.height / 2, 28) - 14 };
                })
                .filter(Boolean)
                .sort((a, b) => a.top - b.top);

            // 같은 문단에 몰린 핀은 아래로 비켜 서게 함
            const tops = {};
            let last = -Infinity;
            for (const item of placed) {
                const top = Math.max(item.top, last + PIN_GAP);
                tops[item.key] = top;
                last = top;
            }
            this.pinTops = tops;
        },
        spy() {
            const sections = this.sections();
            if (!sections.length) return;
            let current = sections[0];
            for (const section of sections) {
                if (section.getBoundingClientRect().top <= 140) current = section;
            }
            this.spyId = Number(current.dataset.rvPage);
        },
        goto(pageId, smooth = true) {
            const el = this.$root.querySelector(`[data-rv-page="${pageId}"]`);
            if (!el) return;
            el.scrollIntoView({ behavior: smooth ? 'smooth' : 'auto', block: 'start' });
            this.spyId = pageId;
        },
        /** 문서 안 클릭·드래그: 선택한 문장이 있으면 그 문장으로, 아니면 눌린 문단으로 의견 작성 시작 */
        docPointer(event) {
            if (!this.open || event.target.closest('[data-composer], [data-pin], [data-tip]')) return;
            const selection = window.getSelection();
            const text = selection && !selection.isCollapsed ? selection.toString().trim() : '';
            const origin = text ? selection.anchorNode?.parentElement : event.target;
            const block = origin?.closest?.('.rv-block');
            const section = origin?.closest?.('[data-rv-page]');
            if (!block || !section) {
                this.selectionTip = null;
                return;
            }
            const target = {
                pageId: Number(section.dataset.rvPage),
                anchor: block.dataset.block,
                quote: text ? text.slice(0, 300) : null,
            };
            if (text) {
                // 선택 직후에는 '의견 남기기' 버튼만 띄워 선택이 풀리지 않게 함
                const rect = selection.getRangeAt(0).getBoundingClientRect();
                const wrap = this.$refs.paperWrap.getBoundingClientRect();
                this.selectionTip = { ...target, top: rect.top - wrap.top - 40, left: Math.max(8, rect.left - wrap.left) };
                return;
            }
            this.selectionTip = null;
            this.beginDoc(target);
        },
        beginDoc(target) {
            if (this.composer?.body?.trim()) return;
            this.selectionTip = null;
            window.getSelection()?.removeAllRanges();
            this.composer = { id: null, body: '', pageId: target.pageId, anchor: target.anchor, quote: target.quote ?? null };
            this.activeId = null;
            this.error = '';
            this.focusComposer();
        },

        // ---------- 화면(B): 핀 ----------
        setPage(pageId) {
            this.pageId = pageId;
            this.composer = null;
            this.error = '';
        },
        shotPointer(event) {
            if (!this.open || event.target.closest('[data-composer], [data-pin]')) return;
            if (this.composer?.body?.trim()) return;
            const rect = this.shotEl().getBoundingClientRect();
            const x = Math.min(100, Math.max(0, ((event.clientX - rect.left) / rect.width) * 100));
            const y = Math.min(100, Math.max(0, ((event.clientY - rect.top) / rect.height) * 100));
            this.composer = { id: null, body: '', pageId: this.pageId, x: round(x), y: round(y) };
            this.activeId = null;
            this.error = '';
            this.focusComposer();
        },
        /** B 작성 카드 위치(px): 핀 왼쪽, 모자라면 오른쪽 */
        composerStyle() {
            const c = this.composer;
            const shot = this.shotEl();
            if (!c || !shot) return {};
            const width = shot.clientWidth;
            const height = shot.clientHeight;
            const cardWidth = Math.min(COMPOSER_WIDTH, width - 8);
            const pinX = (c.x / 100) * width;
            const pinY = (c.y / 100) * height;
            let left = pinX - 14 - 14 - cardWidth;
            if (left < 4) left = pinX + 28;
            left = Math.min(Math.max(4, left), width - cardWidth - 4);
            const top = Math.min(Math.max(4, pinY + 6), Math.max(4, height - 176));
            return { width: `${cardWidth}px`, left: `${left}px`, top: `${top}px` };
        },

        // ---------- 공통: 작성 · 수정 · 삭제 ----------
        focusComposer() {
            this.$nextTick(() => this.$refs.composerInput?.focus());
        },
        pick(id) {
            this.activeId = id;
            const c = this.comments.find((item) => item.id === id);
            if (!c) return;
            if (this.kind === 'design' && c.page_id !== this.pageId) this.setPage(c.page_id);
            if (this.kind === 'document') {
                this.$nextTick(() => this.blockEl(c.page_id, c.anchor)?.scrollIntoView({ behavior: 'smooth', block: 'center' }));
            }
        },
        edit(c) {
            if (!c.editable) return;
            this.pick(c.id);
            this.error = '';
            this.composer = { id: c.id, body: c.body, pageId: c.page_id, anchor: c.anchor, quote: c.quote, x: c.x, y: c.y };
            this.focusComposer();
        },
        cancel() {
            this.composer = null;
            this.error = '';
        },
        async save() {
            const c = this.composer;
            if (!c || this.busy) return;
            const body = c.body.trim();
            if (!body) {
                this.error = '의견 내용을 입력해 주세요.';
                return;
            }
            this.busy = true;
            this.error = '';
            try {
                let data;
                if (c.id) {
                    data = await sendJson(this.itemUrl(c.id), { method: 'PATCH', body: { body } });
                } else {
                    const payload = { review_page_id: c.pageId, body };
                    if (this.kind === 'design') {
                        payload.pos_x = c.x;
                        payload.pos_y = c.y;
                    } else {
                        payload.anchor = c.anchor;
                        payload.quote = c.quote;
                    }
                    data = await sendJson(this.urls.store, { body: payload });
                }
                this.comments = data.comments;
                this.activeId = data.id;
                this.composer = null;
            } catch (e) {
                this.error = e.message;
            } finally {
                this.busy = false;
            }
        },
        async remove(c) {
            if (!c.editable || this.busy || !window.confirm('이 의견을 삭제할까요?')) return;
            this.busy = true;
            this.error = '';
            try {
                const data = await sendJson(this.itemUrl(c.id), { method: 'DELETE' });
                this.comments = data.comments;
                if (this.composer?.id === c.id) this.composer = null;
                if (this.activeId === c.id) this.activeId = null;
            } catch (e) {
                this.error = e.message;
            } finally {
                this.busy = false;
            }
        },
        itemUrl(id) {
            return this.urls.item.replace('__ID__', id);
        },

        // ---------- 결정: 수정 요청 보내기 · 승인 · 서명 ----------
        ask(mode) {
            this.error = '';
            if (mode === 'request' && !this.canSend) {
                this.error = '보낼 의견이 없습니다. 의견을 남기거나 전체 의견을 입력해 주세요.';
                return;
            }
            if (this.composer?.body?.trim()) {
                this.error = '작성 중인 의견을 먼저 등록하거나 취소해 주세요.';
                return;
            }
            this.mode = mode;
            this.confirmOpen = true;
        },
        async decide() {
            if (this.busy) return;
            this.busy = true;
            this.error = '';
            try {
                await sendJson(this.urls.decision, {
                    body: { action: this.mode === 'approve' ? 'approve' : 'request_changes', overall_comment: this.overall.trim() || null },
                });
                window.location.reload();
            } catch (e) {
                this.error = e.message;
                this.busy = false;
            }
        },

        // ---------- 서명 패드 (STEP 01 동의 및 서명) ----------
        resetPad() {
            const canvas = this.$refs.pad;
            if (!canvas) return;
            const ratio = window.devicePixelRatio || 1;
            canvas.width = canvas.clientWidth * ratio;
            canvas.height = canvas.clientHeight * ratio;
            const ctx = canvas.getContext('2d');
            ctx.scale(ratio, ratio);
            ctx.lineWidth = 2.4;
            ctx.lineCap = 'round';
            ctx.lineJoin = 'round';
            ctx.strokeStyle = '#111111';
            this.hasInk = false;
        },
        padPoint(event) {
            const rect = this.$refs.pad.getBoundingClientRect();
            return [event.clientX - rect.left, event.clientY - rect.top];
        },
        padStart(event) {
            event.preventDefault();
            this.$refs.pad.setPointerCapture(event.pointerId);
            this.drawing = true;
            const ctx = this.$refs.pad.getContext('2d');
            const [x, y] = this.padPoint(event);
            ctx.beginPath();
            ctx.moveTo(x, y);
            // 점 하나만 찍어도 보이게
            ctx.lineTo(x + 0.01, y + 0.01);
            ctx.stroke();
            this.hasInk = true;
        },
        padMove(event) {
            if (!this.drawing) return;
            event.preventDefault();
            const ctx = this.$refs.pad.getContext('2d');
            const [x, y] = this.padPoint(event);
            ctx.lineTo(x, y);
            ctx.stroke();
        },
        padEnd() {
            this.drawing = false;
        },
        async sign() {
            if (this.busy) return;
            if (!this.hasInk) {
                this.error = '서명을 입력해 주세요.';
                return;
            }
            this.busy = true;
            this.error = '';
            try {
                await sendJson(this.urls.signature, { body: { signature: this.$refs.pad.toDataURL('image/png') } });
                window.location.reload();
            } catch (e) {
                this.error = e.message;
                this.busy = false;
            }
        },
        drawing: false,
    };
}

function finalCheck(config) {
    return {
        open: config.open,
        items: config.items,
        issues: config.issues,
        canApprove: config.canApprove,
        blocker: config.blocker,
        sources: config.sources,
        urls: config.urls,
        device: 'pc',
        sourceIndex: 0,
        sourceMenu: false,
        issueOpen: false,
        confirmOpen: false,
        form: { title: '', device: 'pc', page: '', body: '' },
        errors: {},
        error: '',
        busy: false,

        mm: null,

        init() {
            this.$nextTick(() => {
                this.mm = playIntro(this.$root);
            });
        },
        destroy() {
            this.mm?.revert();
        },

        get checked() {
            return this.items.filter((item) => item.checked).length;
        },
        get source() {
            return this.sources[this.sourceIndex] ?? null;
        },
        async toggle(item) {
            if (!this.open || this.busy) return;
            const next = !item.checked;
            this.busy = true;
            this.error = '';
            try {
                const data = await sendJson(this.urls.checklist.replace('__ID__', item.id), { method: 'PATCH', body: { checked: next } });
                this.sync(data);
            } catch (e) {
                this.error = e.message;
            } finally {
                this.busy = false;
            }
        },
        openIssue() {
            this.form = { title: '', device: this.device, page: '', body: '' };
            this.errors = {};
            this.error = '';
            this.issueOpen = true;
            this.$nextTick(() => this.$refs.issueTitle?.focus());
        },
        async submitIssue() {
            if (this.busy) return;
            this.busy = true;
            this.errors = {};
            this.error = '';
            try {
                this.sync(await sendJson(this.urls.issues, { body: this.form }));
                this.issueOpen = false;
            } catch (e) {
                this.errors = e.data?.errors ?? {};
                this.error = Object.keys(this.errors).length ? '' : e.message;
            } finally {
                this.busy = false;
            }
        },
        async approve() {
            if (this.busy || !this.canApprove) return;
            this.busy = true;
            this.error = '';
            try {
                await sendJson(this.urls.decision, { body: { action: 'approve' } });
                window.location.reload();
            } catch (e) {
                this.error = e.message;
                this.busy = false;
                this.confirmOpen = false;
            }
        },
        sync(data) {
            if (data.items) this.items = data.items;
            if (data.issues) this.issues = data.issues;
            this.canApprove = data.can_approve;
            this.blocker = data.blocker;
        },
    };
}

function maintenanceForm(config) {
    return {
        tab: 'form',
        files: [],
        dragging: false,
        fileError: '',
        max: config.max ?? 5,
        limit: (config.limitMb ?? 10) * 1024 * 1024,
        typeError: false,
        mm: null,

        init() {
            this.$nextTick(() => {
                this.mm = playIntro(this.$root);
            });
        },
        destroy() {
            this.mm?.revert();
        },

        add(list) {
            this.fileError = '';
            for (const file of list) {
                if (this.files.length >= this.max) {
                    this.fileError = `첨부 파일은 ${this.max}개까지 올릴 수 있습니다.`;
                    break;
                }
                if (!/\.(jpe?g|png|webp|gif|pdf)$/i.test(file.name)) {
                    this.fileError = '이미지(jpg, png, webp, gif)와 pdf 파일만 첨부할 수 있습니다.';
                    continue;
                }
                if (file.size > this.limit) {
                    this.fileError = `${file.name} 은(는) 10MB 를 넘습니다.`;
                    continue;
                }
                this.files.push(file);
            }
            this.syncInput();
        },
        drop(event) {
            this.dragging = false;
            this.add(event.dataTransfer?.files ?? []);
        },
        remove(index) {
            this.files.splice(index, 1);
            this.fileError = '';
            this.syncInput();
        },
        syncInput() {
            const transfer = new DataTransfer();
            this.files.forEach((file) => transfer.items.add(file));
            this.$refs.input.files = transfer.files;
        },
        size(file) {
            return file.size >= 1024 * 1024 ? `${(file.size / 1024 / 1024).toFixed(1)}MB` : `${Math.max(1, Math.round(file.size / 1024))}KB`;
        },
        validate(event) {
            this.typeError = this.$root.querySelectorAll('input[name="types[]"]:checked').length === 0;
            if (this.typeError) event.preventDefault();
        },
    };
}

function round(value) {
    return Math.round(value * 1000) / 1000;
}

export default { reviewWorkspace, finalCheck, maintenanceForm };
