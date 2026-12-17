{{--
    Layout of the GDPR package's pages (config gdpr.layout.view): the admin portal layout for /adminportal/gdpr, the
    photographer layout when signed in, the public layout for visitors. Sections "title" and "content" pass through.
--}}
@extends(request()->routeIs('gdpr.admin.*') ? 'layouts.admin' : (auth('web')->check() ? 'layouts.app' : 'layouts.public'))
