<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\SaasSatisfactionSurvey;
use App\Services\SaasMasterAlertService;
use App\Services\TenantService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SaasSatisfactionSurveyController extends Controller
{
    public function show(string $token): View
    {
        app(TenantService::class)->switchToPublic();

        $survey = SaasSatisfactionSurvey::query()
            ->with('barbershop')
            ->where('token', $token)
            ->firstOrFail();

        return view('public.saas-satisfaction-survey', [
            'survey' => $survey,
            'isExpired' => $survey->isExpired() && ! $survey->isAnswered(),
            'isAnswered' => $survey->isAnswered(),
        ]);
    }

    public function submit(Request $request, string $token): RedirectResponse
    {
        app(TenantService::class)->switchToPublic();

        $survey = SaasSatisfactionSurvey::query()
            ->where('token', $token)
            ->firstOrFail();

        if ($survey->isAnswered()) {
            return redirect()
                ->route('saas.survey.show', ['token' => $survey->token])
                ->with('survey_already_answered', true);
        }

        if ($survey->isExpired()) {
            return redirect()
                ->route('saas.survey.show', ['token' => $survey->token])
                ->with('survey_expired', true);
        }

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:500'],
            'respondent_name' => ['required', 'string', 'max:120'],
            'respondent_role' => ['nullable', 'string', 'max:120'],
            'barbershop_name' => ['nullable', 'string', 'max:150'],
            'city' => ['nullable', 'string', 'max:120'],
            'allow_public_display' => ['nullable', 'boolean'],
            'website_url' => ['nullable', 'string', 'max:0'], // Honeypot
        ], [
            'rating.required' => 'Escolha uma nota de 1 a 5 estrelas.',
            'respondent_name.required' => 'Informe seu nome para registrarmos sua avaliação.',
        ]);

        $survey->update([
            'rating' => (int) $validated['rating'],
            'comment' => filled($validated['comment'] ?? null) ? trim((string) $validated['comment']) : null,
            'respondent_name' => trim((string) $validated['respondent_name']),
            'respondent_role' => filled($validated['respondent_role'] ?? null) ? trim((string) $validated['respondent_role']) : $survey->respondent_role,
            'barbershop_name' => filled($validated['barbershop_name'] ?? null) ? trim((string) $validated['barbershop_name']) : $survey->barbershop_name,
            'city' => filled($validated['city'] ?? null) ? trim((string) $validated['city']) : $survey->city,
            'allow_public_display' => $request->boolean('allow_public_display'),
            'status' => SaasSatisfactionSurvey::STATUS_ANSWERED,
            'answered_at' => now(),
        ]);

        app(SaasMasterAlertService::class)->notifySurveyAnswered($survey->fresh() ?? $survey);

        app(\App\Services\SaasMasterAlertService::class)->notifySurveyAnswered($survey->fresh() ?? $survey);

        return redirect()
            ->route('saas.survey.show', ['token' => $survey->token])
            ->with('survey_submitted', true);
    }
}
