{{--
    D 유지보수 (Figma 333:16184)
    무상 지원 기간 · 요청 유형/주소/내용/첨부 · 오른쪽 Requests 목록. 좁은 화면에서는 탭으로 한 칸씩
--}}
@extends('layouts.review')

@section('title', $project->title.' · 유지보수')

@section('content')
    @php
        $ended = $period['ended'];
        $fmt = fn ($date) => $date?->format('Y.m.d');
        $remain = match (true) {
            $period['ends'] === null => '—',
            $ended => '종료',
            default => 'D-'.$period['days'],
        };
        $selected = old('types', []);
    @endphp
    <div x-data="maintenanceForm({ max: 5, limitMb: 10 })" class="flex min-h-0 flex-1 flex-col">
        <x-customer.review-bar :project="$project->title" :back-url="route('customer.home', ['project' => $project->id])" :step="sprintf('STEP %02d', \App\Enums\ProjectStep::Maintenance->value)" :step-name="\App\Enums\ProjectStep::Maintenance->label()">
            <x-slot:right>
                <div class="flex items-center gap-8 text-[15px] font-medium tracking-[-0.3px] whitespace-nowrap">
                    <button type="button" @click="tab = 'form'" class="transition hover:text-white"
                        :class="tab === 'form' ? 'text-white underline decoration-from-font underline-offset-[5px]' : 'text-muted'" :aria-pressed="tab === 'form'">요청하기</button>
                    <button type="button" @click="tab = 'list'" class="transition hover:text-white"
                        :class="tab === 'list' ? 'text-white underline decoration-from-font underline-offset-[5px]' : 'text-muted'" :aria-pressed="tab === 'list'">요청 내역</button>
                </div>
            </x-slot:right>
        </x-customer.review-bar>

        <div class="flex min-h-0 flex-1 max-lg:flex-col">
            {{-- 요청하기 --}}
            <section class="rv-scroll min-w-0 flex-1 px-4 pt-10 pb-12 sm:px-8 lg:overflow-y-auto lg:px-[120px] lg:pt-16" :class="tab === 'form' ? '' : 'max-lg:hidden'" aria-label="요청하기">
                <div class="flex flex-wrap items-baseline gap-x-4 gap-y-1 pb-7">
                    <h1 class="font-display text-[40px] leading-normal font-semibold tracking-[-1.6px] sm:text-[56px] sm:tracking-[-2.24px]">Maintenance</h1>
                    <p class="font-serif text-2xl text-sub italic">Free support for a month.</p>
                </div>

                <div class="flex flex-wrap items-end gap-x-12 gap-y-5 border-y border-line py-6">
                    <div class="flex flex-col gap-2 whitespace-nowrap">
                        <p class="text-[13px] tracking-[-0.26px] text-muted">무상 지원 기간</p>
                        <p class="font-display text-[28px] leading-normal font-semibold tracking-[-0.56px]">
                            @if ($period['starts'] && $period['ends'])
                                {{ $fmt($period['starts']) }} – {{ $fmt($period['ends']) }}
                            @else
                                오픈 후 협의
                            @endif
                        </p>
                    </div>
                    <div class="flex flex-col gap-2 whitespace-nowrap">
                        <p class="text-[13px] tracking-[-0.26px] text-muted">{{ $period['before'] ? '지원 시작까지' : '남은 기간' }}</p>
                        <p class="font-display text-[28px] leading-normal font-semibold tracking-[-0.56px]">{{ $remain }}</p>
                    </div>
                    <p class="min-w-60 flex-1 text-sm leading-[1.6] tracking-[-0.28px] text-sub">{{ slot('customer.maintenance.desc', '오픈 후 1개월간 작은 범위의 디자인 수정은 무상으로 지원하고, 기능 오류는 무상으로 처리합니다. 범위를 넘는 요청은 견적 안내 후 진행합니다.') }}</p>
                </div>

                @if (session('status'))
                    <p class="mt-7 rounded-[10px] border border-accent/50 bg-accent/10 px-5 py-4 text-sm leading-[1.6] tracking-[-0.28px]" role="status">{{ session('status') }}</p>
                @endif

                @if ($ended)
                    <div class="mt-7 max-w-[760px] rounded-[10px] border border-line-strong px-5 py-5" role="status">
                        <p class="text-base font-medium tracking-[-0.32px]">{{ slot('customer.maintenance.ended.title', '무상 지원 기간이 끝났습니다.') }}</p>
                        <p class="pt-1.5 text-sm leading-[1.6] tracking-[-0.28px] text-sub">{{ slot('customer.maintenance.ended.desc', '추가 수정이나 운영이 필요하면 담당자에게 문의해 주세요. 견적 안내 후 진행됩니다. 지난 요청은 요청 내역에서 볼 수 있습니다.') }}</p>
                    </div>
                @else
                    <form method="POST" action="{{ route('customer.maintenance.store', $project) }}" enctype="multipart/form-data" novalidate data-guard x-ref="form" @submit="validate($event)"
                        class="mt-9 flex w-full max-w-[760px] flex-col gap-7">
                        @csrf
                        @error('period')
                            <p class="text-[13px] tracking-[-0.26px] text-danger" role="alert">{{ $message }}</p>
                        @enderror

                        <fieldset class="flex flex-col gap-3.5" @change="typeError = false">
                            <legend class="mb-3.5 flex items-center gap-1 text-[15px] leading-normal font-medium tracking-[-0.3px]">요청 유형 <span class="text-danger" aria-hidden="true">*</span></legend>
                            <div class="flex flex-wrap gap-x-7 gap-y-3">
                                @foreach ($types as $type)
                                    <x-customer.checkbox name="types[]" :value="$type->value" :checked="in_array($type->value, $selected, true)"
                                        class="text-[15px] leading-normal tracking-[-0.3px] text-sub has-checked:text-white">{{ $type->label() }}</x-customer.checkbox>
                                @endforeach
                            </div>
                            <p x-show="typeError" x-cloak class="text-[13px] tracking-[-0.26px] text-danger" role="alert">요청 유형을 하나 이상 선택해 주세요.</p>
                            @error('types')
                                <p class="text-[13px] tracking-[-0.26px] text-danger" role="alert">{{ $message }}</p>
                            @enderror
                        </fieldset>

                        <x-customer.input name="page_url" label="페이지 주소" :required="true" maxlength="255" placeholder="예: kumu.co.kr/menu" />

                        <div class="flex flex-col gap-2">
                            <label for="field-body" class="flex items-center gap-1 text-[15px] leading-normal font-medium tracking-[-0.3px]">요청 내용 <span class="text-danger" aria-hidden="true">*</span></label>
                            <textarea id="field-body" name="body" rows="1" maxlength="3000" required placeholder="어느 부분을 어떻게 바꾸고 싶은지 적어주세요" class="rv-textarea"
                                @if ($errors->has('body')) aria-invalid="true" @endif>{{ old('body') }}</textarea>
                            @error('body')
                                <p class="text-[13px] tracking-[-0.26px] text-danger" role="alert">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="flex flex-col gap-2.5">
                            <label class="flex min-h-[88px] cursor-pointer items-center justify-center rounded-[10px] border border-dashed px-4 py-4 text-center text-sm tracking-[-0.28px] text-muted transition"
                                :class="dragging ? 'border-accent bg-accent/10 text-white' : 'border-line-strong hover:border-white/40'"
                                @dragover.prevent="dragging = true" @dragleave.prevent="dragging = false" @drop.prevent="drop($event)">
                                <input type="file" name="attachments[]" multiple x-ref="input" accept=".jpg,.jpeg,.png,.webp,.gif,.pdf,image/*,application/pdf" class="sr-only" @change="add($event.target.files)">
                                {{ slot('customer.maintenance.drop', '이미지 · 파일 첨부 (선택) — 끌어다 놓거나 클릭') }}
                            </label>
                            <ul x-show="files.length" x-cloak class="flex flex-col">
                                <template x-for="(file, index) in files" :key="file.name + file.size + index">
                                    <li class="flex items-center gap-3 border-t border-line py-2.5 text-sm tracking-[-0.28px]">
                                        <span class="min-w-0 flex-1 truncate" x-text="file.name"></span>
                                        <span class="font-mono text-xs whitespace-nowrap text-muted" x-text="size(file)"></span>
                                        <button type="button" class="text-[13px] whitespace-nowrap text-sub underline transition hover:text-white" @click="remove(index)">삭제</button>
                                    </li>
                                </template>
                            </ul>
                            <p x-show="fileError" x-cloak x-text="fileError" class="text-[13px] tracking-[-0.26px] text-danger" role="alert"></p>
                            @foreach (collect($errors->get('attachments'))->merge(collect($errors->get('attachments.*'))->flatten())->unique() as $message)
                                <p class="text-[13px] tracking-[-0.26px] text-danger" role="alert">{{ $message }}</p>
                            @endforeach
                        </div>

                        <div class="flex flex-wrap items-center gap-4 pt-2">
                            <x-customer.button type="submit">요청 보내기</x-customer.button>
                            <p class="text-[13px] tracking-[-0.26px] text-muted">{{ slot('customer.maintenance.note', '접수 후 담당자가 처리 일정을 안내합니다.') }}</p>
                        </div>
                    </form>
                @endif
            </section>

            {{-- Requests --}}
            <aside class="rv-scroll shrink-0 border-line bg-black px-4 pt-10 pb-10 max-lg:border-t sm:px-8 lg:h-full lg:w-[560px] lg:overflow-y-auto lg:border-l lg:px-10 lg:pt-16"
                :class="tab === 'list' ? '' : 'max-lg:hidden'" aria-label="Requests">
                <div class="flex items-baseline gap-3 pb-7 whitespace-nowrap">
                    <h2 class="font-display text-[40px] leading-normal font-semibold tracking-[-1.2px]">Requests</h2>
                    <p class="font-display text-lg text-sub">{{ $requests->count() }} requests</p>
                </div>
                <ul>
                    @forelse ($requests as $item)
                        @php($done = $item['status'] === \App\Enums\RequestStatus::Done)
                        <li class="flex items-start gap-4 border-t border-line py-5">
                            <span class="font-mono text-[13px] whitespace-nowrap text-muted">{{ $item['date'] }}</span>
                            <div class="flex min-w-0 flex-1 flex-col gap-1">
                                <p @class(['text-base leading-normal tracking-[-0.32px]', 'text-white' => ! $done, 'text-sub' => $done])>{{ $item['title'] }}</p>
                                <p class="text-[13px] tracking-[-0.26px] text-muted">{{ $item['types'] }}</p>
                            </div>
                            <span @class(['text-[13px] font-medium tracking-[-0.26px] whitespace-nowrap', 'text-white' => ! $done, 'text-muted' => $done])>{{ $item['status']->label() }}</span>
                        </li>
                    @empty
                        <li class="border-t border-line py-5 text-sm leading-normal tracking-[-0.28px] text-muted">아직 보낸 요청이 없습니다.</li>
                    @endforelse
                </ul>
            </aside>
        </div>
    </div>
@endsection
