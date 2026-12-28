{{-- Contact (333:15504): 견적문의 폼 → POST /inquiries (inquiries.store) --}}
@php
    $sent = session('inquiry_sent');
@endphp
<section id="contact" class="contact" aria-labelledby="contact-title">
    <div class="contact__side">
        <header>
            <h2 id="contact-title" class="home-title">{{ slot('home.contact.title', 'Contact') }}</h2>
            <p class="home-sub">{{ slot('home.contact.sub', 'Let’s turn ideas into experiences.') }}</p>
        </header>
        <div class="max-lg:hidden" aria-hidden="true">
            <img src="{{ asset('images/home/contact-dither.svg') }}" alt="" width="191" height="125" loading="lazy">
            <p class="contact__words">
                {{ slot('home.contact.word1', 'DESIGN') }}<br>
                {{ slot('home.contact.word2', 'PUBLISHING') }}<br>
                {{ slot('home.contact.word3', 'DEVELOPMENT') }}
            </p>
        </div>
    </div>

    <form method="POST" action="{{ route('inquiries.store') }}" class="contact__form" x-data="inquiryForm" @submit.prevent="submit($event)" novalidate>
        @csrf
        {{-- 봇이 채우는 숨김 칸 --}}
        <div class="contact__trap" aria-hidden="true">
            <label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
        </div>

        @foreach ([
            ['name', 'Name', true, 'text', 'name', 'your Name'],
            ['email', 'Email', true, 'email', 'email', 'your Email'],
            ['phone', 'Phone', true, 'tel', 'tel', 'your Phone Number'],
            ['budget', 'Budget', false, 'text', 'off', 'your Budget'],
            ['schedule', 'Schedule', false, 'text', 'off', 'your Schedule'],
            ['company', 'Company', false, 'text', 'organization', 'your Company'],
        ] as [$field, $label, $required, $type, $autocomplete, $placeholder])
            <div class="field">
                <label for="inquiry-{{ $field }}" class="field__label">{{ $label }}@if ($required)<abbr title="필수">*</abbr>@endif</label>
                <input id="inquiry-{{ $field }}" type="{{ $type }}" name="{{ $field }}" value="{{ old($field) }}" placeholder="{{ $placeholder }}"
                    autocomplete="{{ $autocomplete }}" @required($required) class="field__control"
                    :aria-invalid="errors.{{ $field }} ? 'true' : 'false'" aria-invalid="{{ $errors->has($field) ? 'true' : 'false' }}"
                    aria-describedby="inquiry-{{ $field }}-error">
                <p id="inquiry-{{ $field }}-error" class="field__error" x-text="errors.{{ $field }}" x-show="errors.{{ $field }}" @unless ($errors->has($field)) style="display: none" @endunless>{{ $errors->first($field) }}</p>
            </div>
        @endforeach

        <div class="field">
            <label for="inquiry-message" class="field__label">Project Details<abbr title="필수">*</abbr></label>
            <textarea id="inquiry-message" name="message" rows="6" placeholder="your message" required class="field__control field__control--area"
                :aria-invalid="errors.message ? 'true' : 'false'" aria-invalid="{{ $errors->has('message') ? 'true' : 'false' }}"
                aria-describedby="inquiry-message-error">{{ old('message') }}</textarea>
            <p id="inquiry-message-error" class="field__error" x-text="errors.message" x-show="errors.message" @unless ($errors->has('message')) style="display: none" @endunless>{{ $errors->first('message') }}</p>
        </div>

        <div class="field">
            <span class="field__label">Privacy<abbr title="필수">*</abbr></span>
            <div>
                <label class="field__check">
                    <input type="checkbox" name="privacy" value="1" @checked(old('privacy')) required
                        :aria-invalid="errors.privacy ? 'true' : 'false'" aria-describedby="inquiry-privacy-error">
                    <span><a href="{{ route('privacy') }}" target="_blank" rel="noopener" @click.prevent="$dispatch('open-terms', 'privacy')"><u>{{ slot('home.contact.privacy.link', '개인정보 수집·이용') }}</u></a>{{ slot('home.contact.privacy.tail', '에 동의합니다.') }}</span>
                </label>
            </div>
            <p id="inquiry-privacy-error" class="field__error" x-text="errors.privacy" x-show="errors.privacy" @unless ($errors->has('privacy')) style="display: none" @endunless>{{ $errors->first('privacy') }}</p>
        </div>

        <div class="field">
            <span class="max-sm:hidden" aria-hidden="true"></span>
            <div class="grid gap-4">
                <p class="contact__notice" role="status" aria-live="polite" :data-tone="tone" x-text="message" x-show="message"
                    data-tone="{{ $sent ? 'ok' : 'error' }}" @unless ($sent || $errors->any()) style="display: none" @endunless>{{ $sent ?? ($errors->any() ? '입력한 내용을 확인해 주세요.' : '') }}</p>
                <button type="submit" class="contact__submit" :disabled="sending">
                    <span x-text="sending ? 'Sending…' : 'Send to request'">{{ slot('home.contact.submit', 'Send to request') }}</span>
                </button>
            </div>
        </div>
    </form>
    <x-customer.terms-modal />
</section>
