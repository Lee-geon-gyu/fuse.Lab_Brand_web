{{-- 결제 탭 --}}
@use('App\Enums\PaymentStatus')
@php
    $paid = $payments->where('status', PaymentStatus::Paid)->sum('amount');
    $total = $payments->sum('amount');
@endphp

<div class="flex flex-col gap-10">
    <dl class="grid gap-6 sm:grid-cols-3">
        <div class="pj-panel"><dt class="font-mono text-[11px] text-muted">견적 금액</dt><dd class="mt-2 font-display text-2xl">{{ number_format($project->estimate_amount) }}<span class="ml-1 text-sm text-sub">원</span></dd></div>
        <div class="pj-panel"><dt class="font-mono text-[11px] text-muted">결제 완료</dt><dd class="mt-2 font-display text-2xl text-accent">{{ number_format($paid) }}<span class="ml-1 text-sm text-sub">원</span></dd></div>
        <div class="pj-panel"><dt class="font-mono text-[11px] text-muted">결제 대기</dt><dd class="mt-2 font-display text-2xl">{{ number_format($total - $paid) }}<span class="ml-1 text-sm text-sub">원</span></dd></div>
    </dl>

    <section>
        <h2 class="pj-section-title">Payments<em>Milestones.</em></h2>
        <div class="relative mt-6 overflow-x-auto">
            <table class="pj-table pj-table-stack md:min-w-[820px]">
                <thead>
                    <tr>
                        <th scope="col">항목</th>
                        <th scope="col" class="w-[140px] text-right">금액</th>
                        <th scope="col" class="w-[160px]">결제 시점</th>
                        <th scope="col" class="w-[130px]">상태</th>
                        <th scope="col" class="w-[170px]">결제일</th>
                        <th scope="col" class="w-[110px]"><span class="sr-only">관리</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($payments as $payment)
                        <tr>
                            <td class="max-w-0 truncate" title="{{ $payment->label }}" data-label="항목">{{ $payment->label }}</td>
                            <td class="text-right font-mono text-[13px]" data-label="금액">{{ number_format($payment->amount) }}</td>
                            <td class="max-w-0 truncate text-sub" title="{{ $payment->due_note }}" data-label="결제 시점">{{ $payment->due_note ?: '—' }}</td>
                            <td data-label="상태">
                                <form id="payment-{{ $payment->id }}" method="post" action="{{ route('admin.projects.payments.update', [$project, $payment]) }}">
                                    @csrf
                                    @method('put')
                                </form>
                                <x-admin.select name="status" form="payment-{{ $payment->id }}">
                                    @foreach (PaymentStatus::cases() as $case)
                                        <option value="{{ $case->value }}" @selected($payment->status === $case)>{{ $case->label() }}</option>
                                    @endforeach
                                </x-admin.select>
                            </td>
                            <td data-label="결제일"><input type="date" name="paid_on" form="payment-{{ $payment->id }}" value="{{ $payment->paid_on?->format('Y-m-d') }}" class="pj-input !py-1.5 text-[13px]" aria-label="결제일"></td>
                            <td>
                                <div class="flex items-center justify-end gap-4">
                                    <button type="submit" form="payment-{{ $payment->id }}" class="pj-link">저장</button>
                                    <button type="submit" form="payment-delete-{{ $payment->id }}" class="pj-link-danger" onclick="return confirm('결제 내역을 삭제할까요?')">삭제</button>
                                </div>
                                <form id="payment-delete-{{ $payment->id }}" method="post" action="{{ route('admin.projects.payments.destroy', [$project, $payment]) }}">
                                    @csrf
                                    @method('delete')
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-12 text-center text-sm text-muted">등록된 결제 내역이 없습니다.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <form method="post" action="{{ route('admin.projects.payments.store', $project) }}" class="pj-panel grid items-end gap-6 sm:grid-cols-2 lg:grid-cols-[1.2fr_160px_1fr_140px_auto]">
        @csrf
        <div>
            <label class="pj-label" for="pay-label">항목<span class="pj-req">*</span></label>
            <input id="pay-label" type="text" name="label" value="{{ old('label') }}" required maxlength="255" placeholder="착수금 30%" class="pj-input">
        </div>
        <div>
            <label class="pj-label" for="pay-amount">금액 (원)<span class="pj-req">*</span></label>
            <input id="pay-amount" type="text" inputmode="numeric" name="amount" value="{{ old('amount') }}" required class="pj-input font-mono">
        </div>
        <div>
            <label class="pj-label" for="pay-note">결제 시점 메모</label>
            <input id="pay-note" type="text" name="due_note" value="{{ old('due_note') }}" maxlength="255" placeholder="계약 시" class="pj-input">
        </div>
        <div>
            <span class="pj-label">상태</span>
            <x-admin.select name="status">
                @foreach (PaymentStatus::cases() as $case)
                    <option value="{{ $case->value }}" @selected(old('status') === $case->value)>{{ $case->label() }}</option>
                @endforeach
            </x-admin.select>
        </div>
        <button type="submit" class="pj-btn pj-btn-primary">추가</button>
    </form>
</div>
