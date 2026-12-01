// admin/projects 기능의 Alpine 컴포넌트 { 이름: factory }
export default {
    /** 프로젝트 폼: 입력한 이메일이 기존 고객이면 안내, 새 이메일이면 이름 입력칸을 보임 */
    projectCustomer: ({ customers = [], email = '', name = '' } = {}) => ({
        customers,
        email,
        name,
        get matched() {
            const value = this.email.trim().toLowerCase();
            return this.customers.find((c) => c.email.toLowerCase() === value) ?? null;
        },
        get isNew() {
            return this.email.trim() !== '' && this.matched === null;
        },
    }),

    /** 단계 탭: 현재 단계를 고르면 앞 단계는 완료, 뒤 단계는 예정으로 맞춤 */
    projectSteps: ({ current = 1, statuses = {} } = {}) => ({
        current,
        statuses,
        syncFromCurrent() {
            for (const no of Object.keys(this.statuses)) {
                const n = Number(no);
                if (n < this.current) this.statuses[no] = 'done';
                else if (n === this.current) this.statuses[no] = this.statuses[no] === 'done' ? 'done' : 'current';
                else this.statuses[no] = 'upcoming';
            }
        },
    }),

    /** 산출물 폼: 파일 업로드 ↔ 외부 링크 */
    projectFileForm: () => ({ mode: 'file' }),

    /** 확인 요청 폼: 종류(생성 시)·문서 장/시안 화면/체크리스트 행 편집 */
    reviewForm: ({ kind = 'document', stepKinds = {}, pages = [], checklist = [], editable = true } = {}) => ({
        kind,
        stepKinds,
        pages: pages.map((p, i) => ({ ...p, key: `p${i}` })),
        checklist: checklist.map((c, i) => ({ ...c, key: `c${i}` })),
        editable,
        seq: 1000,

        stepChanged(event) {
            const suggested = this.stepKinds[event.target.value];
            if (this.editable && suggested) this.kind = suggested;
        },
        addPage() {
            this.pages.push({ key: `n${this.seq++}`, id: '', title: '', content: '', image_url: '', preview: '' });
        },
        removePage(index) {
            this.pages.splice(index, 1);
        },
        movePage(index, delta) {
            const target = index + delta;
            if (target < 0 || target >= this.pages.length) return;
            [this.pages[index], this.pages[target]] = [this.pages[target], this.pages[index]];
        },
        pickImage(event, page) {
            const file = event.target.files?.[0];
            if (page.preview) URL.revokeObjectURL(page.preview);
            page.preview = file ? URL.createObjectURL(file) : '';
        },
        addItem() {
            this.checklist.push({ key: `n${this.seq++}`, id: '', label: '' });
        },
        removeItem(index) {
            this.checklist.splice(index, 1);
        },
    }),
};
