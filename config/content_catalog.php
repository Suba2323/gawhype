<?php

function catalogDefinition(string $section): array
{
    return match ($section) {
        'publications' => [
            'Publications',
            "Browse research, policy, and other published work on women's health.",
            [
                'research-summary' => ['Research Summary', 'rose', '🔍', 'Plain-language summaries of research findings.'],
                'policy-brief' => ['Policy Brief', 'lilac', '📄', 'Evidence and recommendations for policy decisions.'],
                'reports' => ['Reports', 'teal', '📊', 'Detailed findings on issues affecting women.'],
                'articles' => ['Articles', 'sage', '📖', 'Analysis and perspectives on women’s health and wellbeing.'],
                'surveys' => ['Surveys', 'gold', '📋', 'Questionnaires and findings from surveys.'],
            ],
        ],
        'knowledge-collection' => [
            'Knowledge Collection',
            'Explore resources about women’s experiences and contributions across fields.',
            [
                'women-in-society' => ['Women in Society', 'rose', '👥', 'Women’s experiences in communities and public life.'],
                'women-in-health' => ['Women in Health', 'sage', '♡', 'Health, wellbeing, and access to care.'],
                'women-in-medicine' => ['Women in Medicine', 'teal', '🩺', 'Women’s contributions to medical practice and research.'],
                'women-in-education' => ['Women in Education', 'lilac', '🎓', 'Learning, teaching, and access to education.'],
                'women-in-history' => ['Women in History', 'gold', '📜', 'People, events, and movements across generations.'],
                'women-in-science' => ['Women in Science', 'teal', '🔬', 'Discoveries and contributions across scientific fields.'],
                'women-in-leadership' => ['Women in Leadership', 'rose', '⭐', 'Women leading institutions, communities, and movements.'],
            ],
        ],
    };
}

function catalogInput(mixed $value): string
{
    return is_string($value) && preg_match('//u', $value) ? trim($value) : '';
}

function catalogEscape(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
