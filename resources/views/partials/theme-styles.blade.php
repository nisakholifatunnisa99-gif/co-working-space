@php
    $theme = config('theme', []);

    $sanitizeHex = static function (mixed $value, string $fallback): string {
        if (! is_string($value)) {
            return strtoupper($fallback);
        }
        $clean = strtoupper(trim($value));

        return preg_match('/^#[0-9A-F]{6}$/', $clean) === 1 ? $clean : strtoupper($fallback);
    };

    $hexToRgb = static function (string $hex): string {
        $raw = ltrim($hex, '#');
        if (strlen($raw) !== 6) {
            return '27, 56, 0';
        }

        return hexdec(substr($raw, 0, 2)).', '.hexdec(substr($raw, 2, 2)).', '.hexdec(substr($raw, 4, 2));
    };

    $brand = [
        'primary' => $sanitizeHex($theme['brand']['primary'] ?? null, '#1B3800'),
        'primary_hover' => $sanitizeHex($theme['brand']['primary_hover'] ?? null, '#274F02'),
        'forest' => $sanitizeHex($theme['brand']['forest'] ?? null, '#17361F'),
        'accent' => $sanitizeHex($theme['brand']['accent'] ?? null, '#94DD22'),
        'accent_hover' => $sanitizeHex($theme['brand']['accent_hover'] ?? null, '#83CA10'),
        'accent_soft' => $sanitizeHex($theme['brand']['accent_soft'] ?? null, '#D7F59E'),
        'accent_text' => $sanitizeHex($theme['brand']['accent_text'] ?? null, '#5B8E09'),
        'surface_soft' => $sanitizeHex($theme['brand']['surface_soft'] ?? null, '#F4F6EE'),
        'surface_subtle' => $sanitizeHex($theme['brand']['surface_subtle'] ?? null, '#F8FAF4'),
        'surface_tint' => $sanitizeHex($theme['brand']['surface_tint'] ?? null, '#F7FAF1'),
        'surface_light' => $sanitizeHex($theme['brand']['surface_light'] ?? null, '#E2F4C7'),
        'border' => $sanitizeHex($theme['brand']['border'] ?? null, '#C3E69A'),
    ];

    $header = [
        'public_bg' => $sanitizeHex($theme['header']['public_bg'] ?? null, '#FFFFFF'),
        'public_text' => $sanitizeHex($theme['header']['public_text'] ?? null, '#17361F'),
        'public_link' => $sanitizeHex($theme['header']['public_link'] ?? null, '#334155'),
        'public_link_active' => $sanitizeHex($theme['header']['public_link_active'] ?? null, '#1B3800'),
        'public_underline' => $sanitizeHex($theme['header']['public_underline'] ?? null, '#94DD22'),
        'dashboard_bg' => $sanitizeHex($theme['header']['dashboard_bg'] ?? null, '#F4F6EE'),
        'dashboard_text' => $sanitizeHex($theme['header']['dashboard_text'] ?? null, '#1B3800'),
    ];

    $sidebar = [
        'bg' => $sanitizeHex($theme['sidebar']['bg'] ?? null, '#F4F6EE'),
        'text' => $sanitizeHex($theme['sidebar']['text'] ?? null, '#1B3800'),
        'active_bg' => $sanitizeHex($theme['sidebar']['active_bg'] ?? null, '#1B3800'),
        'active_text' => $sanitizeHex($theme['sidebar']['active_text'] ?? null, '#FFFFFF'),
        'hover_bg' => $sanitizeHex($theme['sidebar']['hover_bg'] ?? null, '#D7F59E'),
    ];

    $footer = [
        'bg' => $sanitizeHex($theme['footer']['bg'] ?? null, '#1A3C0E'),
        'text' => $sanitizeHex($theme['footer']['text'] ?? null, '#FFFFFF'),
        'accent' => $sanitizeHex($theme['footer']['accent'] ?? null, '#94DD22'),
        'icon' => $sanitizeHex($theme['footer']['icon'] ?? null, '#94E214'),
    ];

    $button = [
        'primary_bg' => $sanitizeHex($theme['button']['primary_bg'] ?? null, '#94DD22'),
        'primary_hover' => $sanitizeHex($theme['button']['primary_hover'] ?? null, '#83CA10'),
        'primary_text' => $sanitizeHex($theme['button']['primary_text'] ?? null, '#1B3800'),
        'dark_bg' => $sanitizeHex($theme['button']['dark_bg'] ?? null, '#1B3800'),
        'dark_hover' => $sanitizeHex($theme['button']['dark_hover'] ?? null, '#274F02'),
        'dark_text' => $sanitizeHex($theme['button']['dark_text'] ?? null, '#FFFFFF'),
        'danger_bg' => $sanitizeHex($theme['button']['danger_bg'] ?? null, '#DC2626'),
        'danger_hover' => $sanitizeHex($theme['button']['danger_hover'] ?? null, '#B91C1C'),
    ];

    $text = [
        'heading' => $sanitizeHex($theme['text']['heading'] ?? null, '#1B3800'),
        'body' => $sanitizeHex($theme['text']['body'] ?? null, '#333333'),
        'muted' => $sanitizeHex($theme['text']['muted'] ?? null, '#64748B'),
        'accent' => $sanitizeHex($theme['text']['accent'] ?? null, '#5B8E09'),
    ];

    $card = [
        'bg' => $sanitizeHex($theme['card']['bg'] ?? null, '#FFFFFF'),
        'soft_bg' => $sanitizeHex($theme['card']['soft_bg'] ?? null, '#F4F6EE'),
        'border' => $sanitizeHex($theme['card']['border'] ?? null, '#C3E69A'),
    ];

    $sanitizeFont = static function (mixed $value, string $fallback): string {
        if (! is_string($value)) {
            return $fallback;
        }
        $clean = preg_replace('/[^A-Za-z0-9 \-]/', '', trim($value)) ?? '';

        return $clean !== '' ? $clean : $fallback;
    };

    $fonts = [
        'heading' => $sanitizeFont($theme['fonts']['heading'] ?? null, 'Plus Jakarta Sans'),
        'body' => $sanitizeFont($theme['fonts']['body'] ?? null, 'Inter'),
    ];

    $escapeClassHex = static function (string $hex): string {
        return '\\[\\#'.ltrim($hex, '#').'\\]';
    };

    $emitBrandRemap = static function (array $defaultHexVariants, string $newValue, string $cssVar) use ($escapeClassHex): string {
        $css = '';
        $opacities = [5, 10, 15, 20, 25, 30, 40, 50, 60, 70, 75, 80, 85, 90, 95];

        foreach ($defaultHexVariants as $hex) {
            $esc = $escapeClassHex($hex);

            $css .= ".bg-{$esc} { background-color: var({$cssVar}) !important; }\n";
            $css .= ".text-{$esc} { color: var({$cssVar}) !important; }\n";
            $css .= ".border-{$esc} { border-color: var({$cssVar}) !important; }\n";
            $css .= ".ring-{$esc} { --tw-ring-color: var({$cssVar}) !important; }\n";
            $css .= ".hover\\:bg-{$esc}:hover { background-color: var({$cssVar}) !important; }\n";
            $css .= ".hover\\:text-{$esc}:hover { color: var({$cssVar}) !important; }\n";
            $css .= ".hover\\:border-{$esc}:hover { border-color: var({$cssVar}) !important; }\n";
            $css .= ".focus\\:border-{$esc}:focus { border-color: var({$cssVar}) !important; }\n";
            $css .= ".focus\\:ring-{$esc}:focus { --tw-ring-color: var({$cssVar}) !important; }\n";
            $css .= ".group:hover .group-hover\\:text-{$esc} { color: var({$cssVar}) !important; }\n";
            $css .= ".group:hover .group-hover\\:bg-{$esc} { background-color: var({$cssVar}) !important; }\n";
            $css .= ".group:hover .group-hover\\:border-{$esc} { border-color: var({$cssVar}) !important; }\n";

            foreach ($opacities as $pct) {
                $mix = "color-mix(in srgb, var({$cssVar}) {$pct}%, transparent)";
                $css .= ".bg-{$esc}\\/{$pct} { background-color: {$mix} !important; }\n";
                $css .= ".text-{$esc}\\/{$pct} { color: {$mix} !important; }\n";
                $css .= ".border-{$esc}\\/{$pct} { border-color: {$mix} !important; }\n";
                $css .= ".hover\\:bg-{$esc}\\/{$pct}:hover { background-color: {$mix} !important; }\n";
                $css .= ".focus\\:ring-{$esc}\\/{$pct}:focus { --tw-ring-color: {$mix} !important; }\n";
            }
        }

        return $css;
    };

    $overrideCss = '';

    // 1. Remap Global Brand Palette (hanya jika diubah dari default)
    $brandMap = [
        ['value' => $brand['primary'], 'default' => '#1B3800', 'variants' => ['#1B3800', '#1b3800'], 'var' => '--pg-primary'],
        ['value' => $brand['primary_hover'], 'default' => '#274F02', 'variants' => ['#274f02', '#274F02'], 'var' => '--pg-primary-hover'],
        ['value' => $brand['forest'], 'default' => '#17361F', 'variants' => ['#17361F', '#17361f'], 'var' => '--pg-forest'],
        ['value' => $brand['accent'], 'default' => '#94DD22', 'variants' => ['#94DD22', '#94dd22'], 'var' => '--pg-accent'],
        ['value' => $brand['accent_hover'], 'default' => '#83CA10', 'variants' => ['#83CA10', '#83ca10'], 'var' => '--pg-accent-hover'],
        ['value' => $brand['accent_soft'], 'default' => '#D7F59E', 'variants' => ['#D7F59E', '#d7f59e'], 'var' => '--pg-accent-soft'],
        ['value' => $brand['accent_text'], 'default' => '#5B8E09', 'variants' => ['#5b8e09', '#5B8E09'], 'var' => '--pg-accent-text'],
        ['value' => $brand['surface_soft'], 'default' => '#F4F6EE', 'variants' => ['#F4F6EE', '#f4f6ee'], 'var' => '--pg-surface-soft'],
        ['value' => $brand['surface_subtle'], 'default' => '#F8FAF4', 'variants' => ['#F8FAF4', '#f8faf4'], 'var' => '--pg-surface-subtle'],
        ['value' => $brand['surface_tint'], 'default' => '#F7FAF1', 'variants' => ['#F7FAF1', '#f7faf1'], 'var' => '--pg-surface-tint'],
        ['value' => $brand['surface_light'], 'default' => '#E2F4C7', 'variants' => ['#E2F4C7', '#e2f4c7'], 'var' => '--pg-surface-light'],
        ['value' => $brand['border'], 'default' => '#C3E69A', 'variants' => ['#C3E69A', '#c3e69a'], 'var' => '--pg-border'],
    ];

    foreach ($brandMap as $entry) {
        if ($entry['value'] !== $entry['default']) {
            $overrideCss .= $emitBrandRemap($entry['variants'], $entry['value'], $entry['var']);
        }
    }

    // 2. Override Komponen Spesifik (berjalan independen saat nilai komponen diubah)
    if ($header['public_bg'] !== '#FFFFFF') {
        $overrideCss .= "#main-navbar, #main-navbar .md\\:hidden.bg-white { background-color: var(--pg-header-public-bg) !important; }\n";
    }
    if ($header['public_text'] !== '#17361F') {
        $overrideCss .= "#main-navbar a.group span.font-bold { color: var(--pg-header-public-text) !important; }\n";
    }
    if ($header['public_link'] !== '#334155') {
        $overrideCss .= "#main-navbar nav a { color: var(--pg-header-public-link); }\n";
    }
    if ($header['public_link_active'] !== '#1B3800') {
        $overrideCss .= "#main-navbar nav a.text-\\[\\#1B3800\\], #main-navbar nav a:hover { color: var(--pg-header-public-link-active) !important; }\n";
    }
    if ($header['public_underline'] !== '#94DD22') {
        $overrideCss .= "#main-navbar nav a > span.bg-\\[\\#94DD22\\] { background-color: var(--pg-header-public-underline) !important; }\n";
    }

    if ($header['dashboard_bg'] !== '#F4F6EE') {
        $overrideCss .= "body[data-layout=\"dashboard\"] > div > header { background-color: var(--pg-header-dashboard-bg) !important; }\n";
    }
    if ($header['dashboard_text'] !== '#1B3800') {
        $overrideCss .= "body[data-layout=\"dashboard\"] > div > header .text-\\[\\#1B3800\\] { color: var(--pg-header-dashboard-text) !important; }\n";
    }

    if ($sidebar['bg'] !== '#F4F6EE') {
        $overrideCss .= "body[data-layout=\"dashboard\"] > aside { background-color: var(--pg-sidebar-bg) !important; }\n";
    }
    if ($sidebar['text'] !== '#1B3800') {
        $overrideCss .= "body[data-layout=\"dashboard\"] > aside .text-\\[\\#1B3800\\], body[data-layout=\"dashboard\"] > aside nav a:not(.bg-\\[\\#1B3800\\]) { color: var(--pg-sidebar-text) !important; }\n";
    }
    if ($sidebar['active_bg'] !== '#1B3800') {
        $overrideCss .= "body[data-layout=\"dashboard\"] > aside nav a.bg-\\[\\#1B3800\\] { background-color: var(--pg-sidebar-active-bg) !important; }\n";
    }
    if ($sidebar['active_text'] !== '#FFFFFF') {
        $overrideCss .= "body[data-layout=\"dashboard\"] > aside nav a.bg-\\[\\#1B3800\\] { color: var(--pg-sidebar-active-text) !important; }\n";
    }
    if ($sidebar['hover_bg'] !== '#D7F59E') {
        $overrideCss .= "body[data-layout=\"dashboard\"] > aside nav a:not(.bg-\\[\\#1B3800\\]):hover, body[data-layout=\"dashboard\"] > div > header button:hover { background-color: var(--pg-sidebar-hover-bg) !important; }\n";
    }

    if ($footer['bg'] !== '#1A3C0E') {
        $overrideCss .= "footer.bg-\\[\\#1A3C0E\\] { background-color: var(--pg-footer-bg) !important; }\n";
    }
    if ($footer['text'] !== '#FFFFFF') {
        $overrideCss .= "footer.bg-\\[\\#1A3C0E\\], footer.bg-\\[\\#1A3C0E\\] h3 { color: var(--pg-footer-text) !important; }\n";
    }
    if ($footer['accent'] !== '#94DD22') {
        $overrideCss .= "footer.bg-\\[\\#1A3C0E\\] a:hover { color: var(--pg-footer-accent) !important; }\n";
    }
    if ($footer['icon'] !== '#94E214') {
        $overrideCss .= "footer.bg-\\[\\#1A3C0E\\] iconify-icon { color: var(--pg-footer-icon) !important; }\n";
    }

    if ($button['primary_bg'] !== '#94DD22') {
        $overrideCss .= "button.bg-\\[\\#94DD22\\], a.bg-\\[\\#94DD22\\], .pg-btn-primary { background-color: var(--pg-btn-primary-bg) !important; }\n";
    }
    if ($button['primary_hover'] !== '#83CA10') {
        $overrideCss .= "button.hover\\:bg-\\[\\#83CA10\\]:hover, a.hover\\:bg-\\[\\#83CA10\\]:hover, .pg-btn-primary:hover { background-color: var(--pg-btn-primary-hover) !important; }\n";
    }
    if ($button['primary_text'] !== '#1B3800') {
        $overrideCss .= "button.bg-\\[\\#94DD22\\], a.bg-\\[\\#94DD22\\], .pg-btn-primary { color: var(--pg-btn-primary-text) !important; }\n";
    }
    if ($button['dark_bg'] !== '#1B3800') {
        $overrideCss .= "button.bg-\\[\\#1B3800\\], a.bg-\\[\\#1B3800\\], .pg-btn-dark { background-color: var(--pg-btn-dark-bg) !important; }\n";
    }
    if ($button['dark_hover'] !== '#274F02') {
        $overrideCss .= "button.hover\\:bg-\\[\\#274f02\\]:hover, a.hover\\:bg-\\[\\#274f02\\]:hover, button.hover\\:bg-\\[\\#274F02\\]:hover, a.hover\\:bg-\\[\\#274F02\\]:hover, .pg-btn-dark:hover { background-color: var(--pg-btn-dark-hover) !important; }\n";
    }
    if ($button['dark_text'] !== '#FFFFFF') {
        $overrideCss .= "button.bg-\\[\\#1B3800\\], a.bg-\\[\\#1B3800\\], .pg-btn-dark { color: var(--pg-btn-dark-text) !important; }\n";
    }
    if ($button['danger_bg'] !== '#DC2626') {
        $overrideCss .= "button.bg-red-600, a.bg-red-600 { background-color: var(--pg-btn-danger-bg) !important; border-color: var(--pg-btn-danger-bg) !important; }\n";
    }
    if ($button['danger_hover'] !== '#B91C1C') {
        $overrideCss .= "button.hover\\:bg-red-700:hover, a.hover\\:bg-red-700:hover { background-color: var(--pg-btn-danger-hover) !important; border-color: var(--pg-btn-danger-hover) !important; }\n";
    }

    if ($text['heading'] !== '#1B3800') {
        $overrideCss .= "h1, h2, h3, h4, .text-\\[\\#1B3800\\] { color: var(--pg-text-heading) !important; }\n";
    }
    if ($text['body'] !== '#333333') {
        $overrideCss .= "body, .text-\\[\\#333333\\] { color: var(--pg-text-body) !important; }\n";
    }
    if ($text['muted'] !== '#64748B') {
        $overrideCss .= ".text-slate-500, .text-\\[\\#64748B\\] { color: var(--pg-text-muted) !important; }\n";
    }
    if ($text['accent'] !== '#5B8E09') {
        $overrideCss .= ".text-\\[\\#5b8e09\\], .text-\\[\\#5B8E09\\] { color: var(--pg-text-accent) !important; }\n";
    }

    if ($card['bg'] !== '#FFFFFF') {
        $overrideCss .= "main .bg-white.rounded-2xl, main .bg-white.rounded-3xl, aside.bg-white, section.bg-white { background-color: var(--pg-card-bg) !important; }\n";
    }
    if ($card['soft_bg'] !== '#F4F6EE') {
        $overrideCss .= "main .bg-\\[\\#F4F6EE\\], main .bg-\\[\\#F7FAF1\\], main .bg-\\[\\#F8FAF4\\] { background-color: var(--pg-card-soft-bg) !important; }\n";
    }
    if ($card['border'] !== '#C3E69A') {
        $overrideCss .= "main .border-\\[\\#C3E69A\\] { border-color: var(--pg-card-border) !important; }\n";
    }

    if ($fonts['heading'] !== 'Plus Jakarta Sans') {
        $overrideCss .= ".font-sans, h1, h2, h3, h4 { font-family: var(--pg-font-heading) !important; }\n";
    }
    if ($fonts['body'] !== 'Inter') {
        $overrideCss .= ".font-body, body { font-family: var(--pg-font-body) !important; }\n";
    }

    $customFontFamilies = [];
    if ($fonts['heading'] !== 'Plus Jakarta Sans') {
        $customFontFamilies[] = 'family='.str_replace(' ', '+', $fonts['heading']).':wght@500;600;700;800';
    }
    if ($fonts['body'] !== 'Inter' && $fonts['body'] !== $fonts['heading']) {
        $customFontFamilies[] = 'family='.str_replace(' ', '+', $fonts['body']).':wght@400;500;600;700';
    }
    $customGoogleFontsUrl = count($customFontFamilies) > 0
        ? 'https://fonts.googleapis.com/css2?'.implode('&', $customFontFamilies).'&display=swap'
        : null;
@endphp

@if ($customGoogleFontsUrl)
    <link rel="stylesheet" href="{{ $customGoogleFontsUrl }}">
@endif

<style type="text/tailwindcss">
    @theme {
        --font-sans: "{{ $fonts['heading'] }}", ui-sans-serif, system-ui, sans-serif;
        --font-body: "{{ $fonts['body'] }}", ui-sans-serif, system-ui, sans-serif;
        --color-pangrango-primary: {{ $brand['primary'] }};
        --color-pangrango-dark: {{ $brand['primary'] }};
        --color-pangrango-forest: {{ $brand['forest'] }};
        --color-pangrango-lime: {{ $brand['accent'] }};
        --color-pangrango-lime-hover: {{ $brand['accent_hover'] }};
        --color-pangrango-border: {{ $brand['border'] }};
        --color-pangrango-body: {{ $text['body'] }};
    }
</style>

<style id="pg-theme-config">
    :root {
        --pg-font-heading: "{{ $fonts['heading'] }}", ui-sans-serif, system-ui, sans-serif;
        --pg-font-body: "{{ $fonts['body'] }}", ui-sans-serif, system-ui, sans-serif;
        --pg-primary: {{ $brand['primary'] }};
        --pg-primary-rgb: {{ $hexToRgb($brand['primary']) }};
        --pg-primary-hover: {{ $brand['primary_hover'] }};
        --pg-forest: {{ $brand['forest'] }};
        --pg-accent: {{ $brand['accent'] }};
        --pg-accent-rgb: {{ $hexToRgb($brand['accent']) }};
        --pg-accent-hover: {{ $brand['accent_hover'] }};
        --pg-accent-soft: {{ $brand['accent_soft'] }};
        --pg-accent-text: {{ $brand['accent_text'] }};
        --pg-surface-soft: {{ $brand['surface_soft'] }};
        --pg-surface-subtle: {{ $brand['surface_subtle'] }};
        --pg-surface-tint: {{ $brand['surface_tint'] }};
        --pg-surface-light: {{ $brand['surface_light'] }};
        --pg-border: {{ $brand['border'] }};

        --pg-header-public-bg: {{ $header['public_bg'] }};
        --pg-header-public-text: {{ $header['public_text'] }};
        --pg-header-public-link: {{ $header['public_link'] }};
        --pg-header-public-link-active: {{ $header['public_link_active'] }};
        --pg-header-public-underline: {{ $header['public_underline'] }};
        --pg-header-dashboard-bg: {{ $header['dashboard_bg'] }};
        --pg-header-dashboard-text: {{ $header['dashboard_text'] }};

        --pg-sidebar-bg: {{ $sidebar['bg'] }};
        --pg-sidebar-text: {{ $sidebar['text'] }};
        --pg-sidebar-active-bg: {{ $sidebar['active_bg'] }};
        --pg-sidebar-active-text: {{ $sidebar['active_text'] }};
        --pg-sidebar-hover-bg: {{ $sidebar['hover_bg'] }};

        --pg-footer-bg: {{ $footer['bg'] }};
        --pg-footer-text: {{ $footer['text'] }};
        --pg-footer-accent: {{ $footer['accent'] }};
        --pg-footer-icon: {{ $footer['icon'] }};

        --pg-btn-primary-bg: {{ $button['primary_bg'] }};
        --pg-btn-primary-hover: {{ $button['primary_hover'] }};
        --pg-btn-primary-text: {{ $button['primary_text'] }};
        --pg-btn-dark-bg: {{ $button['dark_bg'] }};
        --pg-btn-dark-hover: {{ $button['dark_hover'] }};
        --pg-btn-dark-text: {{ $button['dark_text'] }};
        --pg-btn-danger-bg: {{ $button['danger_bg'] }};
        --pg-btn-danger-hover: {{ $button['danger_hover'] }};

        --pg-text-heading: {{ $text['heading'] }};
        --pg-text-body: {{ $text['body'] }};
        --pg-text-muted: {{ $text['muted'] }};
        --pg-text-accent: {{ $text['accent'] }};

        --pg-card-bg: {{ $card['bg'] }};
        --pg-card-soft-bg: {{ $card['soft_bg'] }};
        --pg-card-border: {{ $card['border'] }};
    }

{!! $overrideCss !!}</style>
