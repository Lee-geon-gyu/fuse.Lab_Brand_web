// admin/content 기능의 Alpine 컴포넌트 { 이름: factory }
import { sendJson } from '../lib/alpine';
import { markDirty } from '../lib/forms';

const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';

/** 목록의 체크박스 선택 개수·전체 선택 */
function bulkSelect() {
    return {
        count: 0,
        init() {
            // 뒤로 가기 등으로 브라우저가 되살린 체크 상태까지 셈
            this.$nextTick(() => this.sync());
        },
        sync() {
            this.count = this.$root.querySelectorAll('input[name="selected[]"]:checked').length;
        },
        toggleAll(event) {
            this.$root.querySelectorAll('input[name="selected[]"]').forEach((box) => (box.checked = event.target.checked));
            this.sync();
        },
    };
}

/** 포트폴리오 목록: 선택 + ▲▼ 로 행 이동(저장은 '순서 저장'이 order[] 를 보냄) */
function rowList() {
    return {
        ...bulkSelect(),
        move(event, step) {
            const row = event.target.closest('[data-row]');
            const sibling = step < 0 ? row.previousElementSibling : row.nextElementSibling;
            if (!sibling) return;
            step < 0 ? sibling.before(row) : sibling.after(row);
            this.$refs.rows.querySelectorAll('[data-no]').forEach((el, i) => (el.textContent = String(i + 1).padStart(2, '0')));
        },
    };
}

/** 노출 토글: 바꾸는 즉시 저장, 실패하면 되돌림 */
function visibilityToggle(url) {
    return {
        async save(event) {
            const box = event.target;
            const visible = box.checked;
            box.disabled = true;
            try {
                await sendJson(url, { method: 'PATCH', body: { visible } });
            } catch (error) {
                box.checked = !visible;
                alert(error.message);
            } finally {
                box.disabled = false;
            }
        },
    };
}

/** 이미지 한 칸: 선택한 파일 미리보기, 삭제 표시 */
function imageSlot({ url = null, name = '' } = {}) {
    return {
        url,
        name,
        removed: false,
        pick(event) {
            const file = event.target.files[0];
            if (!file) return;
            this.url = URL.createObjectURL(file);
            this.name = file.name;
            this.removed = false;
        },
        remove() {
            this.url = null;
            this.name = '';
            this.removed = true;
            this.$refs.file.value = '';
        },
    };
}

/** 포트폴리오 폼: 소개 글자 수 */
function portfolioForm(initial = 0) {
    return { count: initial };
}

/** 첨부파일 올리기: 끌어다 놓기와 선택한 파일 목록 */
function fileDrop() {
    return {
        over: false,
        files: [],
        refresh() {
            this.files = Array.from(this.$refs.file.files);
        },
        drop(event) {
            this.over = false;
            if (!event.dataTransfer?.files.length) return;
            this.$refs.file.files = event.dataTransfer.files;
            this.refresh();
            markDirty(this.$refs.file.form);
        },
        size(bytes) {
            if (bytes >= 1048576) return (bytes / 1048576).toFixed(1) + 'MB';
            return Math.max(1, Math.round(bytes / 1024)) + 'KB';
        },
    };
}

/** 본문 에디터: contenteditable + execCommand. 숨은 textarea(body)에 HTML 을 옮겨 담아 보냄 (서버가 정화) */
function postEditor() {
    return {
        uploading: false,
        init() {
            this.sync();
        },
        sync() {
            this.$refs.input.value = this.$refs.area.innerHTML;
        },
        cmd(name, value = null, css = false) {
            this.$refs.area.focus();
            document.execCommand('styleWithCSS', false, css);
            document.execCommand(name, false, value);
            this.sync();
        },
        /** 같은 블록을 다시 누르면 문단으로 되돌림 */
        block(tag) {
            const current = String(document.queryCommandValue('formatBlock')).toLowerCase();
            this.cmd('formatBlock', current === tag ? 'p' : tag);
        },
        link() {
            const url = prompt('링크 주소 (비우면 링크 해제)', 'https://');
            if (url === null) return;
            this.cmd(url.trim() === '' || url.trim() === 'https://' ? 'unlink' : 'createLink', url.trim());
        },
        paste(event) {
            event.preventDefault();
            const text = event.clipboardData.getData('text/plain');
            document.execCommand('insertText', false, text);
        },
        async upload(event, url) {
            const file = event.target.files[0];
            event.target.value = '';
            if (!file) return;
            const form = new FormData();
            form.append('image', file);
            this.uploading = true;
            try {
                const res = await fetch(url, {
                    method: 'POST',
                    headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf(), 'X-Requested-With': 'XMLHttpRequest' },
                    body: form,
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok) throw new Error(data.errors?.image?.[0] ?? data.message ?? '이미지를 올리지 못했습니다.');
                this.cmd('insertImage', data.url);
            } catch (error) {
                alert(error.message);
            } finally {
                this.uploading = false;
            }
        },
    };
}

/** 표 게시판 편집기: 열·행 추가/삭제/이동, 저장 직전에 JSON 으로 직렬화 */
function boardTable(initial) {
    let uid = 0;
    return {
        columns: initial.columns.map((c) => ({ ...c })),
        rows: initial.rows.map((r) => ({ id: r.id ?? null, uid: ++uid, cells: { ...r.cells } })),
        init() {
            this.rows.forEach((row) => this.columns.forEach((c) => (row.cells[c.key] ??= '')));
        },
        addColumn() {
            const n = this.columns.reduce((max, c) => Math.max(max, Number(/^c(\d+)$/.exec(c.key)?.[1] ?? 0)), 0) + 1;
            const key = 'c' + n;
            this.columns.push({ key, label: '' });
            this.rows.forEach((row) => (row.cells[key] = ''));
        },
        removeColumn(index) {
            const [col] = this.columns.splice(index, 1);
            this.rows.forEach((row) => delete row.cells[col.key]);
        },
        addRow() {
            this.rows.push({ id: null, uid: ++uid, cells: Object.fromEntries(this.columns.map((c) => [c.key, ''])) });
        },
        removeRow(index) {
            this.rows.splice(index, 1);
        },
        moveRow(index, step) {
            const target = index + step;
            if (target < 0 || target >= this.rows.length) return;
            [this.rows[index], this.rows[target]] = [this.rows[target], this.rows[index]];
        },
        prepare() {
            this.$refs.payload.value = JSON.stringify({
                columns: this.columns,
                rows: this.rows.map((r) => ({ id: r.id, cells: r.cells })),
            });
        },
    };
}

export default { bulkSelect, rowList, visibilityToggle, imageSlot, portfolioForm, fileDrop, postEditor, boardTable };
