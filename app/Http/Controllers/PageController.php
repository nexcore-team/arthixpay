<?php

namespace App\Http\Controllers;

use App\Support\Catalog;
use Illuminate\Http\Response;
use Illuminate\View\View;

class PageController extends Controller
{
    public function home(Catalog $catalog): View
    {
        return view('pages.home', [
            'channels' => config('arthixpay.channels'),
            'tools' => config('arthixpay.tools'),
            'useCases' => config('arthixpay.use_cases'),
            'plans' => \App\Support\Plans::all(),
            'faqs' => $catalog->faqs(),
            'anythingLive' => $catalog->anythingLive(),
        ]);
    }


    public function faq(\App\Support\Catalog $catalog): View
    {
        return view('pages.faq', ['faqs' => $catalog->faqs()]);
    }

    public function demo(): View
    {
        return view('pages.demo');
    }

    public function docs(): View
    {
        return view('pages.docs');
    }

    public function contact(): View
    {
        return view('pages.contact', [
            'topics' => config('arthixpay.contact.topics'),
        ]);
    }

    public function terms(): View
    {
        return view('pages.terms');
    }

    public function privacy(): View
    {
        return view('pages.privacy');
    }

    public function refunds(): View
    {
        return view('pages.refunds');
    }

    public function acceptableUse(): View
    {
        return view('pages.acceptable-use');
    }

    public function security(): View
    {
        return view('pages.security');
    }

    public function sitemap(): Response
    {
        return response()
            ->view('sitemap', [
                'pages' => ['home', 'demo', 'docs', 'faq', 'contact', 'terms', 'privacy', 'refunds', 'acceptable-use', 'security'],
            ])
            ->header('Content-Type', 'application/xml');
    }
}
