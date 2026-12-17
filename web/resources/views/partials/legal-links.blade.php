{{-- Links every visitor needs (GDPR Art. 7(3), 13): policies, cookie choices and privacy requests. --}}
<footer class="legal-links">
    <nav class="legal-links__nav" aria-label="{{ __('Legal') }}">
        <a class="legal-links__link" href="{{ route('gdpr.policy.show', 'terms') }}">{{ __('Terms and Conditions') }}</a>
        <a class="legal-links__link" href="{{ route('gdpr.policy.show', 'privacy') }}">{{ __('Privacy policy') }}</a>
        <a class="legal-links__link" href="{{ route('gdpr.policy.show', 'cookies') }}">{{ __('Cookie policy') }}</a>
        <button class="legal-links__link legal-links__button" type="button" data-gdpr-consent-open>{{ __('Cookie settings') }}</button>
        <a class="legal-links__link" href="{{ route('gdpr.request.create') }}">{{ __('Privacy request') }}</a>
    </nav>
</footer>
