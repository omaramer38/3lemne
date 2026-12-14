<?php

namespace App\Http\Middleware;

use App\Models\Plan;
use App\Models\Setting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Handles AI-agent content negotiation (Markdown responses) and Link discovery headers
 * on public marketing pages.
 */
class AgentContentMiddleware
{
    private const PUBLIC_PATHS = [
        '/',
        'about',
        'contact',
        'privacy-policy',
        'terms-of-service',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('GET')) {
            return $next($request);
        }

        $path = $request->path();
        $isPublicMarketing = in_array($path, self::PUBLIC_PATHS, true);

        if ($isPublicMarketing && $this->wantsMarkdown($request)) {
            $markdown = $this->renderMarkdownForPath($path);

            return response($markdown, 200, [
                'Content-Type' => 'text/markdown; charset=UTF-8',
                'Vary' => 'Accept',
                'Link' => $this->buildLinkHeader(),
            ]);
        }

        $response = $next($request);

        if ($isPublicMarketing) {
            $response->headers->set('Link', $this->buildLinkHeader());
            $existingVary = $response->headers->get('Vary');
            $response->headers->set('Vary', $existingVary ? $existingVary . ', Accept' : 'Accept');
        }

        return $response;
    }

    private function wantsMarkdown(Request $request): bool
    {
        $accept = strtolower((string) $request->header('Accept', ''));

        return str_contains($accept, 'text/markdown') || str_contains($accept, 'text/x-markdown');
    }

    private function buildLinkHeader(): string
    {
        return implode(', ', [
            '</llms.txt>; rel="alternate"; type="text/plain"',
            '</sitemap.xml>; rel="sitemap"; type="application/xml"',
            '</.well-known/mcp/server-card.json>; rel="service-meta"; type="application/json"',
        ]);
    }

    private function renderMarkdownForPath(string $path): string
    {
        return match ($path) {
            'about' => $this->aboutMarkdown(),
            'contact' => $this->contactMarkdown(),
            'privacy-policy' => $this->privacyMarkdown(),
            'terms-of-service' => $this->termsMarkdown(),
            default => $this->homeMarkdown(),
        };
    }

    private function homeMarkdown(): string
    {
        $plansSection = '';

        try {
            $plans = Plan::query()->where('status', 'active')->orderBy('price')->get();
            if ($plans->isNotEmpty()) {
                $lines = ["## Subscription Plans\n"];
                foreach ($plans as $plan) {
                    $lines[] = sprintf(
                        "- **%s**: %s EGP (%d days, up to %s students, %s GB storage)",
                        $plan->name,
                        number_format($plan->final_price),
                        $plan->duration_days,
                        number_format($plan->max_students),
                        rtrim(rtrim(number_format($plan->storage_limit_gb, 2), '0'), '.')
                    );
                }
                $plansSection = "\n" . implode("\n", $lines) . "\n";
            }
        } catch (\Throwable) {
            // Skip plans section if database is unavailable.
        }

        return <<<MD
# 3lemne — Online Learning Platform for Teachers

> A smarter way to manage students, content, quizzes, and subscriptions in one clear system (Arabic & English).

## Core Capabilities
- **Manage students professionally**: Keep student records, access, and performance in a clear structure.
- **Deliver content cleanly**: Organize videos, playlists, and downloadable materials.
- **Quizzes & Assignments**: Run timed quizzes, question banks, and graded assignments.
- **Subscription Flow**: Accept payments via Paymob with coupon support and instant activation.
{$plansSection}
## Navigation & Legal
- [About Us](https://3lemne.com/about)
- [Contact Us](https://3lemne.com/contact)
- [Privacy Policy](https://3lemne.com/privacy-policy)
- [Terms of Service](https://3lemne.com/terms-of-service)
- [llms.txt](https://3lemne.com/llms.txt)
MD;
    }

    private function aboutMarkdown(): string
    {
        return <<<MD
# About 3lemne

3lemne is an integrated online learning platform built for teachers in Egypt and the Arab world.

- **Organized Teaching**: Manage subjects, playlists, materials, and student groups from one dashboard.
- **Smart Assessments**: Create question banks, timed quizzes, and assignments with analytics.
- **Seamless Payments**: Flexible subscription plans powered by Paymob.

[Back to Home](https://3lemne.com/)
MD;
    }

    private function contactMarkdown(): string
    {
        $phone = '01067855817';
        $whatsapp = '201067855817';
        $email = 'support@3lemne.com';

        try {
            $phone = Setting::get('support_phone', $phone) ?: $phone;
            $whatsapp = Setting::get('support_whatsapp', $whatsapp) ?: $whatsapp;
            $email = Setting::get('support_email', $email) ?: $email;
        } catch (\Throwable) {
        }

        return <<<MD
# Contact 3lemne

- **Phone**: {$phone}
- **WhatsApp**: https://wa.me/{$whatsapp}
- **Email**: {$email}

[Back to Home](https://3lemne.com/)
MD;
    }

    private function privacyMarkdown(): string
    {
        return <<<MD
# Privacy Policy — 3lemne

1. **Information We Collect**: Account registration details, teacher-uploaded educational content, and student quiz/assignment activity.
2. **How We Use Information**: Strictly to operate platform features, process subscriptions via Paymob, and deliver support. We never sell user data.
3. **Data Security & Contact**: Industry-standard security controls. Contact us via https://3lemne.com/contact for privacy inquiries.
MD;
    }

    private function termsMarkdown(): string
    {
        return <<<MD
# Terms of Service — 3lemne

1. **Accounts & Subscriptions**: Teacher accounts are activated upon selecting and paying for an active subscription plan.
2. **Acceptable Use & Content**: Teachers retain ownership of their materials and are responsible for publishing rights.
3. **Service Updates**: Continued use of 3lemne constitutes acceptance of updated terms.
MD;
    }
}
